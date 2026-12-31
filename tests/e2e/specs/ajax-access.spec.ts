/**
 * External dependencies
 */
import { randomInt } from 'node:crypto';
import type { Page } from '@playwright/test';

/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/**
 * Reads a post's menu order through REST.
 *
 * @param requestUtils Request utils.
 * @param restBase     REST base of the post type.
 * @param id           Post ID.
 * @return Menu order.
 */
async function menuOrder(
	requestUtils: RequestUtils,
	restBase: string,
	id: number
): Promise< number > {
	const post = await requestUtils.rest( {
		path: `/wp/v2/${ restBase }/${ id }`,
		params: { context: 'edit' },
	} );

	return post.menu_order;
}

/**
 * Sends an admin-ajax request from the page's logged-in session.
 *
 * @param page Current page.
 * @param form Form fields.
 * @return Response body.
 */
async function postAjax(
	page: Page,
	form: Record< string, string | number >
): Promise< string > {
	const response = await page.request.post( '/wp-admin/admin-ajax.php', {
		form,
	} );

	return response.text();
}

test.describe( 'Ordering requests', () => {
	let pages: number[];

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPages();

		pages = [];
		for ( const menuOrderValue of [ 1, 2 ] ) {
			const created = await requestUtils.createPage( {
				title: `Page ${ menuOrderValue }`,
				status: 'publish',
				menu_order: menuOrderValue,
			} );
			pages.push( created.id );
		}
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPages();
		await requestUtils.deleteAllUsers();
	} );

	test.describe( 'as a user who may only sort another post type', () => {
		let items: number[];

		test.beforeEach( async ( { page, requestUtils } ) => {
			items = [];
			for ( const menuOrderValue of [ 1, 2 ] ) {
				const created = await requestUtils.rest( {
					method: 'POST',
					path: '/wp/v2/spo_e2e_item',
					data: {
						title: `Item ${ menuOrderValue }`,
						status: 'publish',
						menu_order: menuOrderValue,
					},
				} );
				items.push( created.id );
			}

			const username = `author${ randomInt( 1_000_000 ) }`;
			const password = `pass-${ randomInt( 1_000_000_000 ) }`;
			await requestUtils.createUser( {
				username,
				email: `${ username }@example.com`,
				password,
				roles: [ 'author' ],
			} );

			await page.context().clearCookies();
			await page.goto( '/wp-login.php' );
			await page
				.getByLabel( 'Username or Email Address' )
				.fill( username );
			await page
				.getByLabel( 'Password', { exact: true } )
				.fill( password );
			await page.getByRole( 'button', { name: 'Log In' } ).click();
			await expect( page ).toHaveURL( /wp-admin/ );

			// The author may sort this post type, so its list screen gives them a nonce.
			await page.goto( '/wp-admin/edit.php?post_type=spo_e2e_item' );
		} );

		test.afterEach( async ( { requestUtils } ) => {
			for ( const id of items ) {
				await requestUtils.rest( {
					method: 'DELETE',
					path: `/wp/v2/spo_e2e_item/${ id }`,
					params: { force: true },
				} );
			}
		} );

		test( 'cannot reorder pages', async ( { page, requestUtils } ) => {
			const nonce = await page.evaluate(
				() =>
					( window as any ).simple_page_ordering_localized_data
						._wpnonce
			);

			// The same nonce reorders the post type the author may sort.
			const allowed = await postAjax( page, {
				action: 'simple_page_ordering',
				id: items[ 1 ],
				previd: '',
				nextid: items[ 0 ],
				_wpnonce: nonce,
			} );
			expect( JSON.parse( allowed ) ).toHaveProperty( 'new_pos' );
			expect(
				await menuOrder( requestUtils, 'spo_e2e_item', items[ 1 ] )
			).toBe( 1 );

			const refused = await postAjax( page, {
				action: 'simple_page_ordering',
				id: pages[ 1 ],
				previd: '',
				nextid: pages[ 0 ],
				_wpnonce: nonce,
			} );

			expect( refused ).toBe( '' );
			expect( await menuOrder( requestUtils, 'pages', pages[ 0 ] ) ).toBe(
				1
			);
			expect( await menuOrder( requestUtils, 'pages', pages[ 1 ] ) ).toBe(
				2
			);
		} );

		test( 'cannot reset the page order', async ( {
			page,
			requestUtils,
		} ) => {
			const nonce = await page.evaluate(
				() =>
					( window as any ).simple_page_ordering_localized_data
						._wpnonce
			);

			await postAjax( page, {
				action: 'reset_simple_page_ordering',
				post_type: 'page',
				_wpnonce: nonce,
			} );

			expect( await menuOrder( requestUtils, 'pages', pages[ 0 ] ) ).toBe(
				1
			);
			expect( await menuOrder( requestUtils, 'pages', pages[ 1 ] ) ).toBe(
				2
			);
		} );
	} );

	test( 'requests without a valid nonce change nothing', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		await admin.visitAdminPage( 'edit.php', 'post_type=page' );

		const reorder = await postAjax( page, {
			action: 'simple_page_ordering',
			id: pages[ 1 ],
			previd: '',
			nextid: pages[ 0 ],
			_wpnonce: 'not-a-nonce',
		} );
		await postAjax( page, {
			action: 'reset_simple_page_ordering',
			post_type: 'page',
			_wpnonce: 'not-a-nonce',
		} );

		expect( reorder ).toBe( '' );
		expect( await menuOrder( requestUtils, 'pages', pages[ 0 ] ) ).toBe(
			1
		);
		expect( await menuOrder( requestUtils, 'pages', pages[ 1 ] ) ).toBe(
			2
		);
	} );
} );
