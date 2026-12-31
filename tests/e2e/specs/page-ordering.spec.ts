/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { dragRow, readRowTitle } from '../utils/helpers';

const EMOJI_TITLE = 'Hey there! 👋';

test.describe( 'Page order change', () => {
	test.beforeEach( async ( { admin, requestUtils } ) => {
		await requestUtils.deleteAllPages();

		await requestUtils.createPage( {
			title: 'Page 1',
			status: 'publish',
			menu_order: 10,
		} );
		await requestUtils.createPage( {
			title: 'Page 2',
			status: 'publish',
			menu_order: 20,
		} );
		const parent = await requestUtils.createPage( {
			title: 'Page 3',
			status: 'publish',
			menu_order: 30,
		} );
		await requestUtils.createPage( {
			title: EMOJI_TITLE,
			status: 'publish',
			menu_order: 15,
		} );
		for ( const [ index, menuOrder ] of [ 10, 20, 30 ].entries() ) {
			await requestUtils.createPage( {
				title: `Child Page ${ index + 1 }`,
				status: 'publish',
				parent: parent.id,
				menu_order: menuOrder,
			} );
		}

		await admin.visitAdminPage( 'edit.php', 'post_type=page' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPages();
	} );

	test( 'can change parent pages order', async ( { page } ) => {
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

	test( 'can change child pages order', async ( { page } ) => {
		const firstChild = page.locator( '.wp-list-table .level-0 + .level-1' );
		const secondChild = page.locator(
			'.wp-list-table .level-0 + .level-1 + .level-1'
		);
		const firstTitle = await readRowTitle( firstChild );
		const secondTitle = await readRowTitle( secondChild );

		await dragRow( page, firstChild, secondChild );

		await expect
			.poll( () => readRowTitle( firstChild ) )
			.toBe( secondTitle );
		await expect
			.poll( () => readRowTitle( secondChild ) )
			.toBe( firstTitle );

		// The new order is saved.
		await page.reload();
		await expect
			.poll( () => readRowTitle( firstChild ) )
			.toBe( secondTitle );
		await expect
			.poll( () => readRowTitle( secondChild ) )
			.toBe( firstTitle );
	} );

	test( 'can preserve emojis in page titles during reordering', async ( {
		page,
	} ) => {
		const rows = page.locator( '.wp-list-table tbody tr' );
		const readTitles = async () =>
			Promise.all( ( await rows.all() ).map( readRowTitle ) );

		const before = await readTitles();
		const emojiIndex = before.findIndex( ( title ) =>
			title.includes( EMOJI_TITLE )
		);
		expect( emojiIndex, 'emoji page title' ).toBeGreaterThan( -1 );
		const initialTitle = before[ emojiIndex ];

		// Drag onto a different row.
		const target = 0 === emojiIndex ? rows.nth( 1 ) : rows.nth( 0 );
		await dragRow( page, rows.nth( emojiIndex ), target );

		await expect
			.poll( readTitles, { message: 'row titles after reorder' } )
			.toContain( initialTitle );
	} );
} );
