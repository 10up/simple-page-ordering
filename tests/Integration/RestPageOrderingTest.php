<?php
/**
 * Tests for the page ordering REST route.
 *
 * @package simple-page-ordering
 */

namespace SimplePageOrdering\Tests\Integration;

use WP_REST_Request;
use WP_REST_Server;
use WP_UnitTestCase;

/**
 * Tests the `simple-page-ordering/v1/page_ordering` REST route.
 */
class RestPageOrderingTest extends WP_UnitTestCase {

	/**
	 * Resets the REST server so routes registered on `rest_api_init` are fresh.
	 */
	public function set_up(): void {
		parent::set_up();

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Clears the REST server set up for the test.
	 */
	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;

		parent::tear_down();
	}

	/**
	 * Sends a reorder request to the REST route.
	 *
	 * @param array $params Request body parameters.
	 * @return \WP_REST_Response Response.
	 */
	private function reorder( array $params ) {
		$request = new WP_REST_Request( 'POST', '/simple-page-ordering/v1/page_ordering' );
		$request->set_body_params( $params );

		return rest_do_request( $request );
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
}
