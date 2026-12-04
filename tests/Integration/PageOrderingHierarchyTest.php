<?php
/**
 * Tests for parent changes made by reordering.
 *
 * @package simple-page-ordering
 * @since   x.x.x
 */

namespace SimplePageOrdering\Tests\Integration;

/**
 * Tests how the drop position decides the moved page's parent.
 *
 * @since x.x.x
 */
class PageOrderingHierarchyTest extends ReorderTestCase {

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
	 * A page dropped between a page and that page's first child becomes a
	 * child of that page.
	 *
	 * @since x.x.x
	 */
	public function test_page_dropped_above_first_child_nests_under_its_parent(): void {
		$parent = $this->create_page( 1 );
		$child  = $this->create_page( 1, $parent );
		$moved  = $this->create_page( 2 );

		$this->reorder(
			array(
				'id'     => $moved,
				'previd' => $parent,
				'nextid' => $child,
			)
		);

		$this->assertSame( $parent, $this->parent( $moved ) );
		$this->assertSame( 1, $this->menu_order( $moved ) );
		$this->assertSame( 2, $this->menu_order( $child ) );
	}

	/**
	 * A page dropped after the last child at the end of the list joins that
	 * child's parent.
	 *
	 * @since x.x.x
	 */
	public function test_page_dropped_after_last_child_joins_its_parent(): void {
		$moved  = $this->create_page( 1 );
		$parent = $this->create_page( 2 );
		$child  = $this->create_page( 1, $parent );

		$this->reorder(
			array(
				'id'     => $moved,
				'previd' => $child,
				'nextid' => false,
			)
		);

		$this->assertSame( $parent, $this->parent( $moved ) );
		$this->assertSame( 2, $this->menu_order( $moved ) );
	}

	/**
	 * A child page dropped between two top-level pages becomes a top-level page.
	 *
	 * @since x.x.x
	 */
	public function test_child_dropped_between_top_level_pages_becomes_top_level(): void {
		$first  = $this->create_page( 1 );
		$second = $this->create_page( 2 );
		$moved  = $this->create_page( 1, $second );

		$this->reorder(
			array(
				'id'     => $moved,
				'previd' => $first,
				'nextid' => $second,
			)
		);

		$this->assertSame( 0, $this->parent( $moved ) );
		$this->assertSame( 2, $this->menu_order( $moved ) );
		$this->assertSame( 3, $this->menu_order( $second ) );
	}

	/**
	 * Dropping a page between its own child and grandchild must not create a
	 * parent loop: the page stays out of its own descendants and every page
	 * is still listed.
	 *
	 * @since x.x.x
	 */
	public function test_dropping_page_inside_its_own_descendants_does_not_create_a_loop(): void {
		$top        = $this->create_page( 1 );
		$child      = $this->create_page( 1, $top );
		$grandchild = $this->create_page( 1, $child );

		$this->reorder(
			array(
				'id'     => $top,
				'previd' => $child,
				'nextid' => $grandchild,
			)
		);

		$this->assertSame( 0, $this->parent( $top ), 'The page cannot become a child of its own descendant.' );
		$this->assertSame( $top, $this->parent( $child ) );
		$this->assertSame( $child, $this->parent( $grandchild ) );

		$listed = array_map( 'intval', wp_list_pluck( get_pages( array( 'post_type' => 'page' ) ), 'ID' ) );
		$this->assertEqualsCanonicalizing( array( $top, $child, $grandchild ), $listed );
	}

	/**
	 * When core breaks an existing parent loop while saving the moved page,
	 * the pages it re-saves keep their own title and content.
	 *
	 * @since x.x.x
	 */
	public function test_pages_resaved_to_break_a_loop_keep_their_own_content(): void {
		global $wpdb;

		$first  = $this->create_page( 1, 0, 'First' );
		$second = $this->create_page( 1, $first, 'Second' );
		$moved  = $this->create_page( 2, 0, 'Moved' );

		// Corrupt data: the first and second pages are each other's parent.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $wpdb->posts, array( 'post_parent' => $second ), array( 'ID' => $first ) );
		clean_post_cache( $first );

		$this->reorder(
			array(
				'id'     => $moved,
				'previd' => $first,
				'nextid' => $second,
			)
		);

		$this->assertSame( $first, $this->parent( $moved ), 'The page was moved.' );
		$this->assertSame( 0, $this->parent( $first ), 'Core broke the loop.' );
		$this->assertSame( 'First', get_post( $first )->post_title );
		$this->assertSame( 'Second', get_post( $second )->post_title );
		$this->assertSame( 'Moved', get_post( $moved )->post_title );
	}

	/**
	 * Moving a page that has children tells the screen to reload, because the
	 * children's rows move with it.
	 *
	 * @since x.x.x
	 */
	public function test_moving_page_with_children_asks_for_reload(): void {
		$first  = $this->create_page( 1 );
		$moved  = $this->create_page( 2 );
		$single = $this->create_page( 3 );
		$this->create_page( 1, $moved );

		$with_children    = $this->reorder(
			array(
				'id'     => $moved,
				'previd' => false,
				'nextid' => $first,
			)
		);
		$without_children = $this->reorder(
			array(
				'id'     => $single,
				'previd' => false,
				'nextid' => $moved,
			)
		);

		$this->assertSame( 'children', $with_children->get_data()['body_response'] );
		$this->assertIsObject( $without_children->get_data()['body_response'] );
	}
}
