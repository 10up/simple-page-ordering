<?php
/**
 * Tests that reordering leaves stored content alone.
 *
 * @package simple-page-ordering
 * @since   x.x.x
 */

namespace SimplePageOrdering\Tests\Integration;

/**
 * Tests that reordering changes only order and parent.
 *
 * @since x.x.x
 */
class PageOrderingContentTest extends ReorderTestCase {

	/**
	 * Markup that KSES strips for users without `unfiltered_html`.
	 *
	 * @var string
	 */
	const CONTENT = '<p>Intro</p><iframe src="https://example.org/embed"></iframe>';

	/**
	 * Logs in an editor who cannot post unfiltered HTML.
	 *
	 * @since x.x.x
	 */
	public function set_up(): void {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap ) {
				return 'unfiltered_html' === $cap ? array( 'do_not_allow' ) : $caps;
			},
			10,
			2
		);
		kses_init();
	}

	/**
	 * Creates a page with markup that KSES would strip, written straight to the database so KSES does not run.
	 *
	 * @since x.x.x
	 *
	 * @param int $menu_order Menu order.
	 * @return int Page ID.
	 */
	private function create_page_with_markup( int $menu_order ): int {
		global $wpdb;

		$page_id = $this->create_page( $menu_order );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_title'        => 'Title <iframe></iframe> ' . $menu_order,
				'post_content'      => self::CONTENT,
				'post_excerpt'      => self::CONTENT,
				'post_modified'     => '2020-01-01 00:00:00',
				'post_modified_gmt' => '2020-01-01 00:00:00',
			),
			array( 'ID' => $page_id )
		);
		clean_post_cache( $page_id );

		return $page_id;
	}

	/**
	 * Moving a page keeps the stored title, content and excerpt of the moved
	 * page and its siblings, and does not touch the siblings' modified date.
	 *
	 * @since x.x.x
	 */
	public function test_reordering_keeps_stored_content_of_moved_page_and_siblings(): void {
		$first  = $this->create_page_with_markup( 1 );
		$second = $this->create_page_with_markup( 2 );
		$moved  = $this->create_page_with_markup( 3 );

		$response = $this->reorder(
			array(
				'id'     => $moved,
				'previd' => false,
				'nextid' => $first,
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 1, $this->menu_order( $moved ), 'The page was moved.' );

		foreach ( array( $moved, $first, $second ) as $page_id ) {
			$page = get_post( $page_id );

			$this->assertSame( self::CONTENT, $page->post_content, "Content of page {$page_id} is unchanged." );
			$this->assertSame( self::CONTENT, $page->post_excerpt, "Excerpt of page {$page_id} is unchanged." );
			$this->assertStringContainsString( '<iframe></iframe>', $page->post_title, "Title of page {$page_id} is unchanged." );
		}

		foreach ( array( $first, $second ) as $page_id ) {
			$this->assertSame( '2020-01-01 00:00:00', get_post( $page_id )->post_modified, "Sibling {$page_id} is not re-saved." );
		}
	}

	/**
	 * Moving a page does not create a revision of it.
	 *
	 * @since x.x.x
	 */
	public function test_reordering_does_not_create_revisions(): void {
		$first = $this->create_page( 1 );
		$moved = $this->create_page( 2 );

		$this->reorder(
			array(
				'id'     => $moved,
				'previd' => false,
				'nextid' => $first,
			)
		);

		$this->assertSame( 1, $this->menu_order( $moved ), 'The page was moved.' );
		$this->assertCount( 0, wp_get_post_revisions( $moved ) );
	}
}
