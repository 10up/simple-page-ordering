import '../../css/scss/simple-page-ordering.scss';

import { decodeEntities } from '@wordpress/html-entities';

const sortablePostTable = jQuery( '.wp-list-table tbody' );
function updateSimpleOrderingCallback( response ) {
	if ( response === 'children' ) {
		window.location.reload();
		return;
	}

	const changes = jQuery.parseJSON( response );

	const { new_pos: newPos } = changes;

	for ( const key in newPos ) {
		if ( key === 'next' ) {
			continue;
		}

		const inlineKey = document.getElementById( `inline_${ key }` );

		if ( inlineKey !== null && newPos.hasOwnProperty( key ) ) {
			const domMenuOrder = inlineKey.querySelector( '.menu_order' );

			if ( undefined !== newPos[ key ].menu_order ) {
				if ( domMenuOrder !== null ) {
					domMenuOrder.textContent = newPos[ key ].menu_order;
				}

				const domPostParent = inlineKey.querySelector( '.post_parent' );
				if ( domPostParent !== null ) {
					domPostParent.textContent = newPos[ key ].post_parent;
				}

				let postTitle = null;
				const domPostTitle = inlineKey.querySelector( '.post_title' );
				if ( domPostTitle !== null ) {
					postTitle = domPostTitle.innerHTML;

					// Convert emoji img tags back to Unicode emoji characters
					// See: https://github.com/10up/simple-page-ordering/issues/205
					postTitle = postTitle.replace(
						/<img[^>]*class="emoji"[^>]*alt="([^"]*)"[^>]*>/g,
						'$1'
					);
				}

				// WordPress 7.1+ renders the depth dashes as aria-hidden spans before the
				// title link; older versions put them inside the link.
				const padsOutsideLink =
					document.querySelector(
						'.wp-list-table .row-title[aria-describedby], .wp-list-table th.column-primary[scope="row"]'
					) !== null;

				let dashes = 0;
				while ( ! padsOutsideLink && dashes < newPos[ key ].depth ) {
					postTitle = `&mdash; ${ postTitle }`;
					dashes++;
				}
				const domRowTitle =
					inlineKey.parentNode.querySelector( '.row-title' );
				if ( domRowTitle !== null && postTitle !== null ) {
					domRowTitle.innerHTML = decodeEntities( postTitle );

					if ( padsOutsideLink ) {
						// Remove the current dashes, then add one per level of the new depth.
						let previous = domRowTitle.previousSibling;
						while (
							previous !== null &&
							( previous.nodeType === Node.TEXT_NODE ||
								( previous.nodeName === 'SPAN' &&
									previous.getAttribute( 'aria-hidden' ) ===
										'true' ) )
						) {
							const remove = previous;
							previous = previous.previousSibling;
							remove.remove();
						}

						for (
							let depth = 0;
							depth < newPos[ key ].depth;
							depth++
						) {
							const pad = document.createElement( 'span' );
							pad.setAttribute( 'aria-hidden', 'true' );
							pad.textContent = '—';
							domRowTitle.before( pad, ' ' );
						}
					}
				}
			} else if ( domMenuOrder !== null ) {
				domMenuOrder.textContent = newPos[ key ];
			}
		}
	}

	if ( changes.next ) {
		jQuery.post(
			window.ajaxurl,
			{
				action: 'simple_page_ordering',
				id: changes.next.id,
				previd: changes.next.previd,
				nextid: changes.next.nextid,
				start: changes.next.start,
				_wpnonce: window.simple_page_ordering_localized_data._wpnonce,
				excluded: JSON.stringify( changes.next.excluded ),
			},
			updateSimpleOrderingCallback
		);
	} else {
		jQuery( '.spo-updating-row' )
			.removeClass( 'spo-updating-row' )
			.find( '.check-column' )
			.removeClass( 'spinner is-active' );
		sortablePostTable.removeClass( 'spo-updating' ).sortable( 'enable' );
	}
}

sortablePostTable.sortable( {
	items: '> tr',
	cursor: 'move',
	axis: 'y',
	containment: 'table.widefat',
	cancel: 'input, textarea, button, select, option, .inline-edit-row',
	distance: 2,
	opacity: 0.8,
	tolerance: 'pointer',
	create() {
		jQuery( document ).keydown( function ( e ) {
			const key = e.key || e.keyCode;
			if ( key === 'Escape' || key === 'Esc' || key === 27 ) {
				sortablePostTable.sortable( 'option', 'preventUpdate', true );
				sortablePostTable.sortable( 'cancel' );
			}
		} );
	},
	start( e, ui ) {
		if ( typeof inlineEditPost !== 'undefined' ) {
			inlineEditPost.revert();
		}
		ui.placeholder.height( ui.item.height() );
		ui.placeholder.empty();
	},
	helper( e, ui ) {
		const children = ui.children();
		for ( let i = 0; i < children.length; i++ ) {
			const selector = jQuery( children[ i ] );
			selector.width( selector.width() );
		}
		return ui;
	},
	stop( e, ui ) {
		if ( sortablePostTable.sortable( 'option', 'preventUpdate' ) ) {
			sortablePostTable.sortable( 'option', 'preventUpdate', false );
		}

		// remove fixed widths
		ui.item.children().css( 'width', '' );
	},
	update( e, ui ) {
		if ( sortablePostTable.sortable( 'option', 'preventUpdate' ) ) {
			sortablePostTable.sortable( 'option', 'preventUpdate', false );
			return;
		}

		sortablePostTable.sortable( 'disable' ).addClass( 'spo-updating' );
		ui.item.addClass( 'spo-updating-row' );
		ui.item.find( '.check-column' ).addClass( 'spinner is-active' );

		const postid = ui.item[ 0 ].id.substr( 5 ); // post id

		let prevpostid = false;
		const prevpost = ui.item.prev();
		if ( prevpost.length > 0 ) {
			prevpostid = prevpost.attr( 'id' ).substr( 5 );
		}

		let nextpostid = false;
		const nextpost = ui.item.next();
		if ( nextpost.length > 0 ) {
			nextpostid = nextpost.attr( 'id' ).substr( 5 );
		}

		// go do the sorting stuff via ajax
		jQuery.post(
			window.ajaxurl,
			{
				action: 'simple_page_ordering',
				id: postid,
				previd: prevpostid,
				nextid: nextpostid,
				_wpnonce: window.simple_page_ordering_localized_data._wpnonce,
			},
			updateSimpleOrderingCallback
		);

		// fix cell colors
		const tableRows = document.querySelectorAll( 'tr.iedit' );
		let tableRowCount = tableRows.length;
		while ( tableRowCount-- ) {
			if ( tableRowCount % 2 === 0 ) {
				jQuery( tableRows[ tableRowCount ] ).addClass( 'alternate' );
			} else {
				jQuery( tableRows[ tableRowCount ] ).removeClass( 'alternate' );
			}
		}
	},
} );

jQuery( function () {
	// set up click handler for order reset link
	jQuery( '#simple-page-ordering-reset' ).on( 'click', function ( e ) {
		e.preventDefault();
		const postType = jQuery( this ).data( 'posttype' );
		if (
			// eslint-disable-next-line no-alert
			window.confirm(
				window.simple_page_ordering_localized_data.confirmation_msg
			)
		) {
			jQuery.post(
				window.ajaxurl,
				{
					action: 'reset_simple_page_ordering',
					post_type: postType,
					_wpnonce:
						window.simple_page_ordering_localized_data._wpnonce,
				},
				function () {
					window.location.reload();
				}
			);
		}
	} );
} );
