<?php
/**
 * Base class for tests that reorder posts through the REST route.
 *
 * @package simple-page-ordering
 * @since   x.x.x
 */

namespace SimplePageOrdering\Tests\Integration;

use WP_REST_Request;
use WP_REST_Server;
use WP_UnitTestCase;

/**
 * Sets up a fresh REST server and sends reorder requests.
 *
 * @since x.x.x
 */
abstract class ReorderTestCase extends WP_UnitTestCase {

	/**
	 * Resets the REST server so routes registered on `rest_api_init` are fresh.
	 *
	 * @since x.x.x
	 */
	public function set_up(): void {
		parent::set_up();

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Clears the REST server set up for the test.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;

		parent::tear_down();
	}

	/**
	 * Sends a reorder request to the REST route.
	 *
	 * @since x.x.x
	 *
	 * @param array $params Request body parameters.
	 * @return \WP_REST_Response Response.
	 */
	protected function reorder( array $params ) {
		$request = new WP_REST_Request( 'POST', '/simple-page-ordering/v1/page_ordering' );
		$request->set_body_params( $params );

		return rest_do_request( $request );
	}

	/**
	 * Creates a published page.
	 *
	 * @since x.x.x
	 *
	 * @param int    $menu_order Menu order.
	 * @param int    $parent_id  Parent page ID.
	 * @param string $title      Page title.
	 * @return int Page ID.
	 */
	protected function create_page( int $menu_order, int $parent_id = 0, string $title = '' ): int {
		return self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => $title ? $title : 'Page ' . $menu_order,
				'menu_order'  => $menu_order,
				'post_parent' => $parent_id,
			)
		);
	}

	/**
	 * Reads a post's menu order fresh from the database.
	 *
	 * @since x.x.x
	 *
	 * @param int $post_id Post ID.
	 * @return int Menu order.
	 */
	protected function menu_order( int $post_id ): int {
		clean_post_cache( $post_id );

		return (int) get_post( $post_id )->menu_order;
	}

	/**
	 * Reads a post's parent fresh from the database.
	 *
	 * @since x.x.x
	 *
	 * @param int $post_id Post ID.
	 * @return int Parent ID.
	 */
	protected function parent( int $post_id ): int {
		clean_post_cache( $post_id );

		return (int) get_post( $post_id )->post_parent;
	}
}
