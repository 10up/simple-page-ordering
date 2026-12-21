/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { dragRow, readRowTitle } from '../utils/helpers';

test.describe( 'Post order change', () => {
	test.beforeEach( async ( { admin, requestUtils } ) => {
		await requestUtils.deleteAllPosts();

		// Posts are sortable through the enable-ordering-for-posts test plugin.
		for ( const title of [ 'Post 1', 'Post 2', 'Post 3' ] ) {
			await requestUtils.createPost( { title, status: 'publish' } );
		}

		await admin.visitAdminPage(
			'edit.php',
			'orderby=menu_order+title&order=asc'
		);
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
	} );

	test( 'can change posts order', async ( { page } ) => {
		const rows = page.locator( '.wp-list-table tbody tr' );
		const firstTitle = await readRowTitle( rows.nth( 0 ) );
		const secondTitle = await readRowTitle( rows.nth( 1 ) );

		await dragRow( page, rows.nth( 0 ), rows.nth( 1 ) );

		await expect
			.poll( () => readRowTitle( rows.nth( 0 ) ) )
			.toBe( secondTitle );
		await expect
			.poll( () => readRowTitle( rows.nth( 1 ) ) )
			.toBe( firstTitle );

		// The new order is saved.
		await page.reload();
		await expect
			.poll( () => readRowTitle( rows.nth( 0 ) ) )
			.toBe( secondTitle );
		await expect
			.poll( () => readRowTitle( rows.nth( 1 ) ) )
			.toBe( firstTitle );
	} );
} );
