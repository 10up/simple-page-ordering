/**
 * Helpers shared by the E2E specs.
 */

/**
 * External dependencies
 */
import type { Locator, Page, Response } from '@playwright/test';

/**
 * Waits for the admin-ajax request that saves a drag and drop reorder.
 *
 * @param page Current page.
 * @return The ordering response.
 */
export function waitForOrderingResponse( page: Page ): Promise< Response > {
	return page.waitForResponse(
		( response ) =>
			response.url().includes( '/wp-admin/admin-ajax.php' ) &&
			new URLSearchParams( response.request().postData() ?? '' ).get(
				'action'
			) === 'simple_page_ordering'
	);
}

/**
 * Reads a row's title the way a user sees it. WordPress replaces emoji with
 * images when the browser lacks the latest emoji set, at any point after the
 * page loads; the character then lives in the image alt text.
 *
 * @param row List table row.
 * @return Title text including emoji alt text.
 */
export function readRowTitle( row: Locator ): Promise< string > {
	return row.locator( '.row-title' ).evaluate( ( link ) => {
		const altText = Array.from( link.querySelectorAll( 'img' ) )
			.map( ( img ) => img.getAttribute( 'alt' ) || '' )
			.join( '' );

		return `${ link.textContent || '' }${ altText }`.trim();
	} );
}

/**
 * Drags a list table row onto another row with the mouse, the way a user
 * does with jQuery UI Sortable, and waits for the reorder to be saved.
 *
 * Dropping onto a row below the source places the source after it; dropping
 * onto a row above places it before it.
 *
 * @param page   Current page.
 * @param source Row to drag.
 * @param target Row to drop onto.
 */
export async function dragRow(
	page: Page,
	source: Locator,
	target: Locator
): Promise< void > {
	// Keep the rows away from the viewport edges, where jQuery UI Sortable
	// scrolls the page mid-drag and the row lands further than intended.
	await source.evaluate( ( row ) =>
		row.scrollIntoView( { block: 'center' } )
	);

	const sourceBox = await source.boundingBox();
	const targetBox = await target.boundingBox();

	if ( ! sourceBox || ! targetBox ) {
		throw new Error( 'Rows to drag must be visible.' );
	}

	const x = sourceBox.x + 10;
	const movingDown = targetBox.y > sourceBox.y;
	const targetY =
		targetBox.y + targetBox.height * ( movingDown ? 0.75 : 0.25 );

	const saved = waitForOrderingResponse( page );

	await page.mouse.move( x, sourceBox.y + sourceBox.height / 2 );
	await page.mouse.down();
	await page.mouse.move( x, targetY, { steps: 20 } );
	await page.mouse.up();

	await saved;
}
