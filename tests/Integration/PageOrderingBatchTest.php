<?php
/**
 * Tests for which siblings are renumbered and how long lists are batched.
 *
 * @package simple-page-ordering
 * @since   x.x.x
 */

namespace SimplePageOrdering\Tests\Integration;

use SimplePageOrdering\Simple_Page_Ordering;

/**
 * Tests sibling renumbering across statuses and batches.
 *
 * @since x.x.x
 */
class PageOrderingBatchTest extends ReorderTestCase {

	/**
	 * Logs in an editor.
	 *
	 * @since x.x.x
	 */
	public function set_up(): void {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
	}

	/**
	 * Siblings in every status shown in the admin list are renumbered with
	 * the published ones; trashed pages are left alone.
	 *
	 * @since x.x.x
	 */
	public function test_siblings_in_every_listed_status_are_renumbered_but_trash_is_not(): void {
		$published = $this->create_page( 1 );
		$draft     = $this->create_page( 2 );
		$pending   = $this->create_page( 3 );
		$trashed   = $this->create_page( 3, 0, 'Trashed' );
		$private   = $this->create_page( 4 );
		$moved     = $this->create_page( 5 );

		wp_update_post(
			array(
				'ID'          => $draft,
				'post_status' => 'draft',
			)
		);
		wp_update_post(
			array(
				'ID'          => $pending,
				'post_status' => 'pending',
			)
		);
		wp_update_post(
			array(
				'ID'          => $private,
				'post_status' => 'private',
			)
		);
		wp_trash_post( $trashed );

		$this->reorder(
			array(
				'id'     => $moved,
				'previd' => false,
				'nextid' => $published,
			)
		);

		$this->assertSame( 1, $this->menu_order( $moved ) );
		$this->assertSame( 2, $this->menu_order( $published ) );
		$this->assertSame( 3, $this->menu_order( $draft ) );
		$this->assertSame( 4, $this->menu_order( $pending ) );
		$this->assertSame( 5, $this->menu_order( $private ) );
		$this->assertSame( 3, $this->menu_order( $trashed ), 'Trashed pages keep their order.' );
	}

	/**
	 * More siblings than the per-request limit are renumbered in batches: the
	 * response describes the next batch, and running it completes the order.
	 *
	 * The follow-up batch is run through `page_ordering()` with the values from
	 * the first response, as the admin screen does through admin-ajax.
	 *
	 * @since x.x.x
	 */
	public function test_long_sibling_lists_are_renumbered_in_batches(): void {
		add_filter(
			'simple_page_ordering_limit',
			static function () {
				return 5;
			}
		);

		$pages = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$pages[] = $this->create_page( $i );
		}
		$moved = array_pop( $pages );

		$response = $this->reorder(
			array(
				'id'     => $moved,
				'previd' => false,
				'nextid' => $pages[0],
			)
		);

		$next = $response->get_data()['body_response']->next;
		$this->assertIsArray( $next, 'A second batch is needed.' );
		$this->assertSame( 7, $next['start'] );

		$result = Simple_Page_Ordering::page_ordering( $next['id'], $next['previd'], $next['nextid'], $next['start'], $next['excluded'] );
		$this->assertFalse( $result->next, 'The second batch is the last one.' );

		$this->assertSame( 1, $this->menu_order( $moved ) );
		foreach ( $pages as $index => $page_id ) {
			$this->assertSame( $index + 2, $this->menu_order( $page_id ), "Page {$index} is renumbered." );
		}
	}

	/**
	 * A per-request limit below 5 is ignored in favour of the default of 50.
	 *
	 * @since x.x.x
	 */
	public function test_limit_below_five_falls_back_to_default(): void {
		add_filter(
			'simple_page_ordering_limit',
			static function () {
				return 3;
			}
		);

		$pages = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$pages[] = $this->create_page( $i );
		}
		$moved = array_pop( $pages );

		$response = $this->reorder(
			array(
				'id'     => $moved,
				'previd' => false,
				'nextid' => $pages[0],
			)
		);

		$this->assertFalse( $response->get_data()['body_response']->next, 'All siblings fit in one batch.' );
		$this->assertSame( 8, $this->menu_order( $pages[6] ) );
	}
}
