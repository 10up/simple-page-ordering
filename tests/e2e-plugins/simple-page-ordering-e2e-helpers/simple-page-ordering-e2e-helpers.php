<?php
/**
 * Plugin Name:       Simple Page Ordering E2E Helpers
 * Description:       Test-only support plugin for the E2E suite. Loaded only by .wp-env.test.json.
 * Version:           1.0.0
 * Requires PHP:      7.4
 * Author:            10up
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package simple-page-ordering
 * @since   x.x.x
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers a hierarchical post type whose "edit others" capability is
 * `edit_posts`, so authors may reorder it. Specs use it to give an author
 * an ordering nonce from a list screen they are allowed to sort.
 *
 * @since x.x.x
 */
function simple_page_ordering_e2e_register_post_type() {
	register_post_type(
		'spo_e2e_item',
		array(
			'label'        => 'SPO E2E Items',
			'public'       => true,
			'show_ui'      => true,
			'show_in_rest' => true,
			'hierarchical' => true,
			'supports'     => array( 'title', 'editor', 'page-attributes' ),
			'map_meta_cap' => true,
			'capabilities' => array(
				'edit_others_posts' => 'edit_posts',
			),
		)
	);
}
add_action( 'init', 'simple_page_ordering_e2e_register_post_type' );
