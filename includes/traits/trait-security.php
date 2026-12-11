<?php
/**
 * Security helper trait for capability and nonce verification.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait TBCS_Security_Trait {

	/**
	 * Verify that the current user holds the required capability.
	 *
	 * @param string $capability WordPress capability. Default 'edit_posts'.
	 * @return bool
	 */
	protected function user_can( string $capability = 'edit_posts' ): bool {
		return current_user_can( $capability );
	}

	/**
	 * Return standardized plugin settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_settings(): array {
		$defaults = array(
			'redirect_prefix'      => 'go',
			'auto_disclosure'      => 1,
			'disclosure_position'  => 'top',
			'disclosure_text'      => __( 'Disclosure: This post may contain affiliate links. If you book or purchase through these links, I may earn a commission at no extra cost to you.', 'travel-blogger-creator-suite' ),
			'stale_threshold_days' => 365,
		);

		$saved = get_option( 'tbcs_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}
}
