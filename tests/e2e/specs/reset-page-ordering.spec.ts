/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { dragRow } from '../utils/helpers';

test.describe( 'Reset page order', () => {
	let post: { id: number };

	test.beforeEach( async ( { admin, requestUtils } ) => {
		await requestUtils.deleteAllPages();

		// Title order matches menu order, so a reset (all menu orders 0,
		// sorted by title) restores the seeded order.
		for ( const [ index, title ] of [
			'Page 1',
			'Page 2',
			'Page 3',
		].entries() ) {
			await requestUtils.createPage( {
				title,
				status: 'publish',
				menu_order: index + 1,
			} );
		}

		// Give a post a menu order. Posts are sortable through the
		// enable-ordering-for-posts test plugin; the posts REST route does
		// not accept a menu order, so order them through the plugin's route.
		await requestUtils.deleteAllPosts();
		const firstPost = await requestUtils.createPost( {
			title: 'Post A',
			status: 'publish',
		} );
		const secondPost = await requestUtils.createPost( {
			title: 'Post B',
			status: 'publish',
		} );
		await requestUtils.rest( {
			method: 'POST',
			path: '/simple-page-ordering/v1/page_ordering',
			data: { id: secondPost.id, previd: false, nextid: firstPost.id },
		} );
		post = firstPost;

		await admin.visitAdminPage( 'edit.php', 'post_type=page' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPages();
		await requestUtils.deleteAllPosts();
	} );

	test( 'can reset pages order', async ( { admin, page } ) => {
		const firstTitle = page
			.locator( '.wp-list-table tbody tr' )
			.nth( 0 )
			.locator( '.row-title' );
		const secondTitle = page
			.locator( '.wp-list-table tbody tr' )
			.nth( 1 )
			.locator( '.row-title' );

		// Swap the first two pages.
		await dragRow(
			page,
			page.locator( '.wp-list-table tbody tr' ).nth( 0 ),
			page.locator( '.wp-list-table tbody tr' ).nth( 1 )
		);
		await expect( firstTitle ).toHaveText( 'Page 2' );
		await expect( secondTitle ).toHaveText( 'Page 1' );

		// Reset the order from the help tab and confirm the prompt.
		page.once( 'dialog', ( dialog ) => dialog.accept() );
		await page.locator( '#contextual-help-link' ).click();
		await page.locator( '#tab-link-simple_page_ordering_help_tab' ).click();

		const reset = page.waitForResponse(
			( response ) =>
				response.url().includes( '/wp-admin/admin-ajax.php' ) &&
				new URLSearchParams(
					response.request().postData() ?? ''
				).get( 'action' ) === 'reset_simple_page_ordering'
		);
		const reloaded = page.waitForEvent( 'load' );
		await page.locator( '#simple-page-ordering-reset' ).click();
		await reset;
		await reloaded;

		await expect( firstTitle ).toHaveText( 'Page 1' );
		await expect( secondTitle ).toHaveText( 'Page 2' );

		// Only the page order was reset: the post keeps its menu order.
		await admin.visitAdminPage( 'edit.php' );
		await expect(
			page.locator( `#inline_${ post.id } .menu_order` )
		).toHaveText( '2' );
	} );
} );
