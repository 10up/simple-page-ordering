<?php
/**
 * Tests for the page ordering REST route.
 *
 * @package simple-page-ordering
 */

namespace SimplePageOrdering\Tests\Integration;

/**
 * Tests the `simple-page-ordering/v1/page_ordering` REST route.
 */
class RestPageOrderingTest extends ReorderTestCase {

	/**
	 * Removes the post type registered by a test.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		unregister_post_type( 'spo_hidden' );

		parent::tear_down();
	}

	/**
	 * Moving the last page to the top renumbers every sibling in order.
	 */
	public function test_editor_moving_page_to_top_renumbers_siblings(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$first  = self::factory()->post->create(
			array(
				'post_type'  => 'page',
				'menu_order' => 1,
			)
		);
		$second = self::factory()->post->create(
			array(
				'post_type'  => 'page',
				'menu_order' => 2,
			)
		);
		$third  = self::factory()->post->create(
			array(
				'post_type'  => 'page',
				'menu_order' => 3,
			)
		);

		$response = $this->reorder(
			array(
				'id'     => $third,
				'previd' => false,
				'nextid' => $first,
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 1, get_post( $third )->menu_order );
		$this->assertSame( 2, get_post( $first )->menu_order );
		$this->assertSame( 3, get_post( $second )->menu_order );
	}

	/**
	 * A user who can edit the post but not other users' posts of that type
	 * cannot reorder, because reordering rewrites every sibling's order.
	 */
	public function test_user_without_edit_others_cap_cannot_reorder(): void {
		add_post_type_support( 'post', 'page-attributes' );

		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$other  = self::factory()->post->create(
			array(
				'post_author' => self::factory()->user->create( array( 'role' => 'editor' ) ),
				'menu_order'  => 1,
			)
		);
		$own    = self::factory()->post->create(
			array(
				'post_author' => $author,
				'menu_order'  => 2,
			)
		);

		wp_set_current_user( $author );

		$response = $this->reorder(
			array(
				'id'     => $own,
				'previd' => false,
				'nextid' => $other,
			)
		);

		remove_post_type_support( 'post', 'page-attributes' );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 1, get_post( $other )->menu_order );
		$this->assertSame( 2, get_post( $own )->menu_order );
	}

	/**
	 * A post type that is neither hierarchical nor supports page attributes
	 * cannot be reordered.
	 *
	 * @since x.x.x
	 */
	public function test_non_sortable_post_type_cannot_be_reordered(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$first  = self::factory()->post->create( array( 'menu_order' => 1 ) );
		$second = self::factory()->post->create( array( 'menu_order' => 2 ) );

		$response = $this->reorder(
			array(
				'id'     => $second,
				'previd' => false,
				'nextid' => $first,
			)
		);

		$this->assertTrue( $response->is_error() );
		$this->assertSame( 'not_enabled', $response->as_error()->get_error_code() );
		$this->assertSame( 1, $this->menu_order( $first ) );
		$this->assertSame( 2, $this->menu_order( $second ) );
	}

	/**
	 * A post type that is not shown in REST cannot be reordered through REST.
	 *
	 * @since x.x.x
	 */
	public function test_post_type_hidden_from_rest_cannot_be_reordered(): void {
		register_post_type(
			'spo_hidden',
			array(
				'public'       => true,
				'hierarchical' => true,
				'show_in_rest' => false,
			)
		);
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$first  = self::factory()->post->create(
			array(
				'post_type'  => 'spo_hidden',
				'menu_order' => 1,
			)
		);
		$second = self::factory()->post->create(
			array(
				'post_type'  => 'spo_hidden',
				'menu_order' => 2,
			)
		);

		$response = $this->reorder(
			array(
				'id'     => $second,
				'previd' => false,
				'nextid' => $first,
			)
		);

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 1, $this->menu_order( $first ) );
		$this->assertSame( 2, $this->menu_order( $second ) );
	}

	/**
	 * The `simple_page_ordering_is_sortable` filter decides which post types
	 * can be reordered.
	 *
	 * @since x.x.x
	 */
	public function test_is_sortable_filter_decides_whether_post_type_can_be_reordered(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		add_filter(
			'simple_page_ordering_is_sortable',
			static function ( $sortable, $post_type ) {
				return 'post' === $post_type;
			},
			10,
			2
		);

		$first_post  = self::factory()->post->create( array( 'menu_order' => 1 ) );
		$second_post = self::factory()->post->create( array( 'menu_order' => 2 ) );
		$first_page  = $this->create_page( 1 );
		$second_page = $this->create_page( 2 );

		$post_response = $this->reorder(
			array(
				'id'     => $second_post,
				'previd' => false,
				'nextid' => $first_post,
			)
		);
		$page_response = $this->reorder(
			array(
				'id'     => $second_page,
				'previd' => false,
				'nextid' => $first_page,
			)
		);

		$this->assertSame( 200, $post_response->get_status(), 'The filter makes posts sortable.' );
		$this->assertSame( 1, $this->menu_order( $second_post ) );
		$this->assertSame( 2, $this->menu_order( $first_post ) );

		$this->assertSame( 'not_enabled', $page_response->as_error()->get_error_code(), 'The filter makes pages unsortable.' );
		$this->assertSame( 1, $this->menu_order( $first_page ) );
		$this->assertSame( 2, $this->menu_order( $second_page ) );
	}

	/**
	 * The `simple_page_ordering_edit_rights` filter overrides the edit-others
	 * capability check, in both directions.
	 *
	 * @since x.x.x
	 */
	public function test_edit_rights_filter_overrides_edit_others_check(): void {
		add_post_type_support( 'post', 'page-attributes' );

		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$first  = self::factory()->post->create(
			array(
				'post_author' => $author,
				'menu_order'  => 1,
			)
		);
		$second = self::factory()->post->create(
			array(
				'post_author' => $author,
				'menu_order'  => 2,
			)
		);
		$page_1 = $this->create_page( 1 );
		$page_2 = $this->create_page( 2 );

		// Grant to the author, deny to the editor.
		add_filter(
			'simple_page_ordering_edit_rights',
			static function () use ( $author ) {
				return get_current_user_id() === $author;
			}
		);

		wp_set_current_user( $author );
		$granted = $this->reorder(
			array(
				'id'     => $second,
				'previd' => false,
				'nextid' => $first,
			)
		);

		wp_set_current_user( $editor );
		$denied = $this->reorder(
			array(
				'id'     => $page_2,
				'previd' => false,
				'nextid' => $page_1,
			)
		);

		remove_post_type_support( 'post', 'page-attributes' );

		$this->assertSame( 200, $granted->get_status(), 'The filter grants reordering.' );
		$this->assertSame( 1, $this->menu_order( $second ) );
		$this->assertSame( 2, $this->menu_order( $first ) );

		$this->assertSame( 403, $denied->get_status(), 'The filter denies reordering.' );
		$this->assertSame( 1, $this->menu_order( $page_1 ) );
		$this->assertSame( 2, $this->menu_order( $page_2 ) );
	}

	/**
	 * A request without a previous or next item is refused and changes nothing.
	 *
	 * @since x.x.x
	 */
	public function test_request_without_previous_or_next_item_is_refused(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$first  = $this->create_page( 1 );
		$second = $this->create_page( 2 );

		$response = $this->reorder(
			array(
				'id'     => $second,
				'previd' => false,
				'nextid' => false,
			)
		);

		$this->assertTrue( $response->is_error(), 'The request is refused.' );
		$this->assertSame( 'invalid', $response->as_error()->get_error_code() );
		$this->assertSame( 1, $this->menu_order( $first ) );
		$this->assertSame( 2, $this->menu_order( $second ) );
	}
}
