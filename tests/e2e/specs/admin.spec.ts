/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'Admin', () => {
	test( 'can activate plugin if it is deactivated', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'plugins.php' );

		const row = page.locator(
			'#the-list tr[data-slug="simple-page-ordering"]'
		);

		await row.getByRole( 'link', { name: 'Deactivate' } ).click();
		await row.getByRole( 'link', { name: 'Activate' } ).click();

		await expect(
			row.getByRole( 'link', { name: 'Deactivate' } )
		).toBeVisible();
	} );

	test.describe( 'Pages list', () => {
		test.beforeAll( async ( { requestUtils } ) => {
			await requestUtils.deleteAllPages();
			for ( const title of [ 'Page 1', 'Page 2', 'Page 3' ] ) {
				await requestUtils.createPage( { title, status: 'publish' } );
			}
		} );

		test.afterAll( async ( { requestUtils } ) => {
			await requestUtils.deleteAllPages();
		} );

		test( 'shows "Sort by Order" on the Pages list', async ( {
			admin,
			page,
		} ) => {
			await admin.visitAdminPage( 'edit.php', 'post_type=page' );

			await expect( page.locator( '.subsubsub .byorder' ) ).toHaveText(
				'Sort by Order'
			);
		} );

		test( 'pagination is visible when clicking "Sort by Order"', async ( {
			admin,
			page,
		} ) => {
			const setPerPage = async ( perPage: string ) => {
				await admin.visitAdminPage( 'edit.php', 'post_type=page' );
				await page.locator( '#show-settings-link' ).click();
				await page.locator( '#edit_page_per_page' ).fill( perPage );
				await page.locator( '#screen-options-apply' ).click();
			};

			await setPerPage( '2' );

			try {
				await page.locator( '.subsubsub .byorder' ).click();
				await expect(
					page.locator( '.tablenav.top .pagination-links' )
				).toBeVisible();
			} finally {
				// Restore the default number of items per page.
				await setPerPage( '20' );
			}
		} );
	} );
} );
