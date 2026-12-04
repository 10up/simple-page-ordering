<?php
/**
 * Tests for the "Move out from under" and "Move under" row actions.
 *
 * @package simple-page-ordering
 * @since   x.x.x
 */

namespace SimplePageOrdering\Tests\Integration;

use RuntimeException;
use SimplePageOrdering\Simple_Page_Ordering;
use WPDieException;

/**
 * Tests the row action handlers that change a page's parent.
 *
 * @since x.x.x
 */
class RowActionsTest extends ReorderTestCase {

	/**
	 * Logs in an editor and stops redirects before the handlers exit.
	 *
	 * @since x.x.x
	 */
	public function set_up(): void {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		add_filter(
			'wp_redirect',
			static function () {
				throw new RuntimeException( 'redirected' );
			}
		);
	}

	/**
	 * Clears the request nonce.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		unset( $_REQUEST['spo_nonce'] );

		parent::tear_down();
	}

	/**
	 * Runs a row action handler with a valid nonce for the post.
	 *
	 * @since x.x.x
	 *
	 * @param string $handler Handler method name.
	 * @param int    $post_id Post ID.
	 * @param string $nonce   Nonce to send. Defaults to a valid one.
	 */
	private function run_handler( string $handler, int $post_id, ?string $nonce = null ): void {
		$_REQUEST['spo_nonce'] = $nonce ?? wp_create_nonce( "simple-page-ordering-nonce-move-{$post_id}" );

		try {
			Simple_Page_Ordering::$handler( $post_id );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'redirected', $e->getMessage() );
			return;
		}

		$this->fail( 'The handler did not redirect.' );
	}

	/**
	 * "Move out from under" makes a grandchild a child of its grandparent.
	 *
	 * @since x.x.x
	 */
	public function test_move_out_from_under_parent_moves_page_to_grandparent(): void {
		$top        = $this->create_page( 1 );
		$child      = $this->create_page( 1, $top );
		$grandchild = $this->create_page( 1, $child );

		$this->run_handler( 'handle_move_under_grandparent', $grandchild );

		$this->assertSame( $top, $this->parent( $grandchild ) );
	}

	/**
	 * "Move out from under" makes a child without a grandparent a top-level page.
	 *
	 * @since x.x.x
	 */
	public function test_move_out_from_under_parent_makes_child_top_level(): void {
		$top   = $this->create_page( 1 );
		$child = $this->create_page( 1, $top );

		$this->run_handler( 'handle_move_under_grandparent', $child );

		$this->assertSame( 0, $this->parent( $child ) );
	}

	/**
	 * "Move under" makes a page a child of the sibling just above it.
	 *
	 * @since x.x.x
	 */
	public function test_move_under_sibling_nests_page_under_previous_sibling(): void {
		$first  = $this->create_page( 1 );
		$second = $this->create_page( 2 );
		$third  = $this->create_page( 3 );

		$this->run_handler( 'handle_move_under_sibling', $third );

		$this->assertSame( $second, $this->parent( $third ) );
		$this->assertSame( 0, $this->parent( $first ) );
	}

	/**
	 * "Move under" leaves the first page alone: there is no sibling above it.
	 *
	 * @since x.x.x
	 */
	public function test_move_under_sibling_leaves_first_page_alone(): void {
		$first = $this->create_page( 1 );
		$this->create_page( 2 );

		$this->run_handler( 'handle_move_under_sibling', $first );

		$this->assertSame( 0, $this->parent( $first ) );
	}

	/**
	 * Both row actions refuse a request without a valid nonce for the page.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_handlers
	 *
	 * @param string $handler Handler method name.
	 */
	public function test_row_actions_require_valid_nonce( string $handler ): void {
		$top    = $this->create_page( 1 );
		$second = $this->create_page( 2 );
		$this->create_page( 1, $second );
		$moved = $this->create_page( 2, $second );

		$caught = false;
		try {
			$this->run_handler( $handler, $moved, wp_create_nonce( "simple-page-ordering-nonce-move-{$top}" ) );
		} catch ( WPDieException $e ) {
			$caught = true;
		}

		$this->assertTrue( $caught, 'The request is refused.' );
		$this->assertSame( $second, $this->parent( $moved ) );
	}

	/**
	 * Both row actions refuse a user who cannot edit the page.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_handlers
	 *
	 * @param string $handler Handler method name.
	 */
	public function test_row_actions_require_permission_to_edit_page( string $handler ): void {
		$parent = $this->create_page( 1 );
		$this->create_page( 1, $parent );
		$moved = $this->create_page( 2, $parent );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		$caught = false;
		try {
			$this->run_handler( $handler, $moved );
		} catch ( WPDieException $e ) {
			$caught = true;
		}

		$this->assertTrue( $caught, 'The request is refused.' );
		$this->assertSame( $parent, $this->parent( $moved ) );
	}

	/**
	 * Row action handlers.
	 *
	 * @since x.x.x
	 *
	 * @return array[]
	 */
	public static function data_handlers(): array {
		return array(
			'move out from under parent' => array( 'handle_move_under_grandparent' ),
			'move under sibling'         => array( 'handle_move_under_sibling' ),
		);
	}

	/**
	 * The `simple_page_ordering_allow_row_actions` filter removes both row actions.
	 *
	 * @since x.x.x
	 */
	public function test_allow_row_actions_filter_removes_move_actions(): void {
		$parent = $this->create_page( 1 );
		$this->create_page( 1, $parent );
		$child = $this->create_page( 2, $parent );

		add_filter( 'simple_page_ordering_allow_row_actions', '__return_false' );

		$actions = Simple_Page_Ordering::page_row_actions( array( 'edit' => 'Edit' ), get_post( $child ) );

		$this->assertSame( array( 'edit' => 'Edit' ), $actions );
	}
}
