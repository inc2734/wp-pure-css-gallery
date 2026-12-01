<?php
class Sample_Test extends WP_UnitTestCase {

	/**
	 * @test
	 */
	public function sample() {
		$bootstrap = new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();

		$this->assertTrue( is_a( $bootstrap, 'Inc2734\WP_Pure_CSS_Gallery\Bootstrap' ) );
	}

	public function test_gallery_without_images_is_empty() {
		$bootstrap = new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();

		$this->assertSame( '', $bootstrap->_post_gallery( '', [ 'ids' => '999999999' ] ) );
	}

	public function test_gallery_preserves_image_order_columns_and_lightbox_navigation() {
		$bootstrap = new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();
		$first     = $this->create_image( 'first.jpg' );
		$second    = $this->create_image( 'second.jpg' );
		$output    = $bootstrap->_post_gallery(
			'',
			[
				'ids'     => $second . ',' . $first,
				'link'    => 'file',
				'columns' => 2,
			]
		);

		$this->assertStringContainsString( 'wp-pure-css-gallery--2-columns', $output );
		$this->assertSame( 2, substr_count( $output, 'class="wp-pure-css-gallery__item"' ) );
		$targets = $this->get_lightbox_ids( $output );
		$this->assertCount( 2, $targets );
		$this->assertStringEndsWith( '-' . $second, $targets[0] );
		$this->assertStringEndsWith( '-' . $first, $targets[1] );
		$this->assertStringContainsString( 'class="wp-pure-css-gallery-lightbox__next-btn" href="#' . $targets[1] . '"', $output );
		$this->assertStringContainsString( 'class="wp-pure-css-gallery-lightbox__prev-btn" href="#' . $targets[0] . '"', $output );
		$this->assertSame( 2, substr_count( $output, 'class="wp-pure-css-gallery-lightbox__close-btn" href="#_"' ) );
		$this->assertStringContainsString( 'width: 640px;', $output );
		$this->assertStringContainsString( 'height: 480px;', $output );
	}

	public function test_gallery_without_links_has_no_lightbox() {
		$bootstrap = new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();
		$image     = $this->create_image( 'unlinked.jpg' );
		$output    = $bootstrap->_post_gallery( '', [ 'ids' => $image, 'link' => 'none' ] );

		$this->assertStringContainsString( '<div class="wp-pure-css-gallery__thumbnail"', $output );
		$this->assertStringNotContainsString( '<a ', $output );
		$this->assertStringNotContainsString( 'wp-pure-css-gallery-lightbox', $output );
	}

	public function test_gallery_defaults_to_attachment_links() {
		$bootstrap = new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();
		$image     = $this->create_image( 'attachment.jpg' );
		$output    = $bootstrap->_post_gallery( '', [ 'ids' => $image ] );

		$this->assertStringContainsString( 'href="' . esc_url( get_attachment_link( $image ) ) . '"', $output );
		$this->assertStringNotContainsString( 'wp-pure-css-gallery-lightbox', $output );
	}

	public function test_gallery_shortcode_uses_the_registered_filter() {
		new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();
		$image  = $this->create_image( 'shortcode.jpg' );
		$output = do_shortcode( '[gallery ids="' . $image . '" link="file" columns="4"]' );

		$this->assertStringContainsString( 'wp-pure-css-gallery--4-columns', $output );
		$targets = $this->get_lightbox_ids( $output );
		$this->assertCount( 1, $targets );
		$this->assertStringEndsWith( '-' . $image, $targets[0] );
		$this->assertStringContainsString( 'class="wp-pure-css-gallery__thumbnail" href="#' . $targets[0] . '"', $output );
	}

	public function test_galleries_with_a_shared_image_keep_their_own_lightbox_targets() {
		new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();
		$first  = $this->create_image( 'first.jpg' );
		$shared = $this->create_image( 'shared.jpg' );
		$last   = $this->create_image( 'last.jpg' );

		$first_gallery  = do_shortcode( '[gallery ids="' . $first . ',' . $shared . '" link="file"]' );
		$second_gallery = do_shortcode( '[gallery ids="' . $shared . ',' . $last . '" link="file"]' );
		$first_targets  = $this->get_lightbox_ids( $first_gallery );
		$second_targets = $this->get_lightbox_ids( $second_gallery );

		$this->assertCount( 2, $first_targets );
		$this->assertCount( 2, $second_targets );
		$this->assertStringEndsWith( '-' . $shared, $first_targets[1] );
		$this->assertStringEndsWith( '-' . $shared, $second_targets[0] );
		$this->assertCount( 4, array_unique( array_merge( $first_targets, $second_targets ) ) );

		foreach ( [ [ $first_gallery, $first_targets ], [ $second_gallery, $second_targets ] ] as $gallery ) {
			list( $html, $targets ) = $gallery;
			foreach ( $targets as $target ) {
				$this->assertStringContainsString( 'class="wp-pure-css-gallery__thumbnail" href="#' . $target . '"', $html );
			}
			$this->assertStringContainsString( 'class="wp-pure-css-gallery-lightbox__next-btn" href="#' . $targets[1] . '"', $html );
			$this->assertStringContainsString( 'class="wp-pure-css-gallery-lightbox__prev-btn" href="#' . $targets[0] . '"', $html );
		}
	}

	/**
	 * @dataProvider feed_link_modes
	 */
	public function test_gallery_feed_preserves_core_output( $link ) {
		$this->go_to( '/?feed=rss2' );
		$this->assertTrue( is_feed() );

		$first     = $this->create_image( 'feed-first.jpg' );
		$second    = $this->create_image( 'feed-second.jpg' );
		$shortcode = '[gallery ids="' . $second . ',' . $first . '" size="medium" link="' . $link . '"]';
		$expected  = do_shortcode( $shortcode );

		new Inc2734\WP_Pure_CSS_Gallery\Bootstrap();

		$this->assertStringContainsString( 'size-medium', $expected );
		$this->assertSame( $expected, do_shortcode( $shortcode ) );
	}

	public static function feed_link_modes() {
		return [
			'media file' => [ 'file' ],
			'no link'    => [ 'none' ],
		];
	}

	private function get_lightbox_ids( $html ) {
		preg_match_all( '/class="wp-pure-css-gallery-lightbox" id="([^"]+)"/', $html, $matches );
		return $matches[1];
	}

	private function create_image( $filename ) {
		$image = self::factory()->attachment->create_object(
			$filename,
			0,
			[ 'post_mime_type' => 'image/jpeg' ]
		);
		wp_update_attachment_metadata(
			$image,
			[
				'width'  => 640,
				'height' => 480,
				'file'   => $filename,
			]
		);

		return $image;
	}
}
