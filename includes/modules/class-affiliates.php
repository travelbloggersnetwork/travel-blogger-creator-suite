<?php
/**
 * Affiliate Link Manager, Redirect Handler & Disclosure Injector.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_Affiliates {

	use TBCS_Security_Trait;

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'handle_redirect' ), 1 );
		add_filter( 'the_content', array( $this, 'inject_disclosures_and_rel' ), 20 );
		add_shortcode( 'tbcs_link', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Intercept cloaked /go/{slug} URLs and redirect safely.
	 *
	 * @return void
	 */
	public function handle_redirect(): void {
		if ( is_admin() ) {
			return;
		}

		$settings = $this->get_settings();
		$prefix   = sanitize_title( (string) $settings['redirect_prefix'] );
		if ( '' === $prefix ) {
			$prefix = 'go';
		}

		$request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$request_path = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );
		$home_path    = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );

		if ( '' !== $home_path && 0 === strpos( $request_path, $home_path ) ) {
			$request_path = trim( substr( $request_path, strlen( $home_path ) ), '/' );
		}

		$expected_start = $prefix . '/';
		if ( 0 !== strpos( $request_path, $expected_start ) ) {
			return;
		}

		$slug = sanitize_title( substr( $request_path, strlen( $expected_start ) ) );
		if ( '' === $slug ) {
			return;
		}

		$link = $this->get_link_by_slug( $slug );
		if ( ! $link || empty( $link['destination_url'] ) ) {
			return;
		}

		$this->increment_click_count( (int) $link['id'] );

		$destination = esc_url_raw( (string) $link['destination_url'] );
		$destination = apply_filters( 'tbcs_affiliate_redirect_url', $destination, $link );
		$status_code = in_array( (int) $link['redirect_type'], array( 301, 302, 307 ), true ) ? (int) $link['redirect_type'] : 302;

		do_action( 'tbcs_affiliate_link_clicked', $link );

		nocache_headers();
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Intentional external affiliate redirect validated via esc_url_raw.
		wp_redirect( $destination, $status_code );
		exit;
	}

	/**
	 * Enforce rel="nofollow sponsored" on cloaked links and prepend/append FTC/sponsor disclosures.
	 *
	 * @param string $content Post HTML content.
	 * @return string
	 */
	public function inject_disclosures_and_rel( string $content ): string {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id  = get_the_ID();
		$settings = $this->get_settings();
		$prefix   = sanitize_title( (string) $settings['redirect_prefix'] );
		if ( '' === $prefix ) {
			$prefix = 'go';
		}

		$has_affiliate_link = false;
		$pattern            = '#/' . preg_quote( $prefix, '#' ) . '/[a-z0-9\-]+#i';

		if ( preg_match( $pattern, $content ) ) {
			$has_affiliate_link = true;
			$content            = preg_replace_callback(
				'/<a\s+([^>]*href=["\'][^"\']*\/' . preg_quote( $prefix, '/' ) . '\/[^"\']+["\'][^>]*)>/i',
				static function ( array $matches ): string {
					$attrs = $matches[1];
					if ( preg_match( '/\brel=["\']([^"\']*)["\']/i', $attrs, $rel_match ) ) {
						$existing = preg_split( '/\s+/', trim( $rel_match[1] ) );
						$merged   = array_unique( array_filter( array_merge( $existing ?: array(), array( 'nofollow', 'sponsored' ) ) ) );
						$attrs    = preg_replace( '/\brel=["\'][^"\']*["\']/i', 'rel="' . esc_attr( implode( ' ', $merged ) ) . '"', $attrs );
					} else {
						$attrs .= ' rel="nofollow sponsored"';
					}
					return '<a ' . $attrs . '>';
				},
				$content
			) ?? $content;
		}

		$disclosures = array();

		// Check linked sponsor / press trip campaign disclosure.
		$campaign_id = (int) get_post_meta( $post_id, '_tbcs_campaign_id', true );
		if ( $campaign_id > 0 ) {
			$crm      = new TBCS_CRM();
			$campaign = $crm->get_campaign( $campaign_id );
			if ( $campaign && ! empty( $campaign['disclosure_text'] ) ) {
				$disclosures[] = wp_kses_post( $campaign['disclosure_text'] );
			}
		}

		// Check post-level custom disclosure override.
		$custom_disclosure = (string) get_post_meta( $post_id, '_tbcs_custom_disclosure', true );
		if ( '' !== trim( $custom_disclosure ) ) {
			$disclosures[] = wp_kses_post( $custom_disclosure );
		} elseif ( $has_affiliate_link && ! empty( $settings['auto_disclosure'] ) && ! empty( $settings['disclosure_text'] ) ) {
			$disclosures[] = wp_kses_post( (string) $settings['disclosure_text'] );
		}

		if ( empty( $disclosures ) ) {
			return $content;
		}

		$disclosure_html = '<aside class="tbcs-disclosure-box" style="padding:12px 16px;margin:16px 0;border-left:3px solid #2271b1;background:#f6f7f7;font-size:0.9em;line-height:1.5;">'
			. implode( '<br>', $disclosures )
			. '</aside>';

		$disclosure_html = apply_filters( 'tbcs_disclosure_html', $disclosure_html, $post_id, $disclosures );

		if ( 'bottom' === ( $settings['disclosure_position'] ?? 'top' ) ) {
			return $content . $disclosure_html;
		}

		return $disclosure_html . $content;
	}

	/**
	 * Render [tbcs_link slug="booking" text="Book Now"] shortcode.
	 *
	 * @param array<string, string> $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'slug'   => '',
				'text'   => '',
				'target' => '_blank',
				'class'  => 'tbcs-affiliate-link',
			),
			$atts,
			'tbcs_link'
		);

		$slug = sanitize_title( $atts['slug'] );
		if ( '' === $slug ) {
			return '';
		}

		$link = $this->get_link_by_slug( $slug );
		if ( ! $link ) {
			return '';
		}

		$settings = $this->get_settings();
		$prefix   = sanitize_title( (string) $settings['redirect_prefix'] ) ?: 'go';
		$url      = home_url( '/' . $prefix . '/' . $slug . '/' );
		$label    = '' !== $atts['text'] ? $atts['text'] : ( $link['partner_name'] ?: $slug );
		$rel      = ! empty( $link['rel_attributes'] ) ? $link['rel_attributes'] : 'nofollow sponsored';
		$target   = in_array( $atts['target'], array( '_blank', '_self' ), true ) ? $atts['target'] : '_blank';

		return sprintf(
			'<a href="%1$s" rel="%2$s" target="%3$s" class="%4$s">%5$s</a>',
			esc_url( $url ),
			esc_attr( $rel ),
			esc_attr( $target ),
			esc_attr( $atts['class'] ),
			esc_html( $label )
		);
	}

	/**
	 * Get all affiliate links.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_links(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_affiliate_links';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC', $table ),
			ARRAY_A
		);
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Get single link by slug.
	 *
	 * @param string $slug Link slug.
	 * @return array<string, mixed>|null
	 */
	public function get_link_by_slug( string $slug ): ?array {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_affiliate_links';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE slug = %s LIMIT 1', $table, $slug ),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Create or update an affiliate link.
	 *
	 * @param array<string, mixed> $data Sanitized input data.
	 * @param int                  $id   Optional link ID for updates.
	 * @return int|WP_Error
	 */
	public function save_link( array $data, int $id = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_affiliate_links';

		$slug            = sanitize_title( (string) ( $data['slug'] ?? '' ) );
		$destination_url = esc_url_raw( (string) ( $data['destination_url'] ?? '' ) );
		$partner_name    = sanitize_text_field( (string) ( $data['partner_name'] ?? '' ) );
		$category        = sanitize_text_field( (string) ( $data['category'] ?? 'general' ) );
		$redirect_type   = in_array( (int) ( $data['redirect_type'] ?? 302 ), array( 301, 302, 307 ), true ) ? (int) $data['redirect_type'] : 302;
		$rel_attributes  = sanitize_text_field( (string) ( $data['rel_attributes'] ?? 'nofollow sponsored' ) );

		if ( '' === $slug || '' === $destination_url ) {
			return new WP_Error( 'tbcs_invalid_link', __( 'Slug and destination URL are required.', 'travel-blogger-creator-suite' ) );
		}

		$payload = array(
			'slug'            => $slug,
			'destination_url' => $destination_url,
			'partner_name'    => $partner_name,
			'category'        => $category,
			'redirect_type'   => $redirect_type,
			'rel_attributes'  => $rel_attributes,
		);

		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$table,
				$payload,
				array( 'id' => $id ),
				array( '%s', '%s', '%s', '%s', '%d', '%s' ),
				array( '%d' )
			);
			return false === $updated ? new WP_Error( 'tbcs_db_error', __( 'Could not update affiliate link.', 'travel-blogger-creator-suite' ) ) : $id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			$payload,
			array( '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'tbcs_db_error', __( 'Could not save affiliate link (ensure slug is unique).', 'travel-blogger-creator-suite' ) );
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete an affiliate link.
	 *
	 * @param int $id Link ID.
	 * @return bool
	 */
	public function delete_link( int $id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_affiliate_links';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Increment local click counter.
	 *
	 * @param int $id Link ID.
	 * @return void
	 */
	private function increment_click_count( int $id ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_affiliate_links';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare( 'UPDATE %i SET click_count = click_count + 1 WHERE id = %d', $table, $id )
		);
	}
}
