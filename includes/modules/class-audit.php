<?php
/**
 * Stale Post Scanner & Editorial Readability Auditor.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_Audit {

	use TBCS_Security_Trait;

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		// Reserved for future scheduled audit filters.
	}

	/**
	 * Scan published posts for stale modification dates, outdated year mentions, and readability metrics.
	 *
	 * @param int $threshold_days Days since last modified to flag as stale.
	 * @return array<int, array<string, mixed>>
	 */
	public function run_post_audit( int $threshold_days = 0 ): array {
		$settings = $this->get_settings();
		if ( $threshold_days <= 0 ) {
			$threshold_days = absint( $settings['stale_threshold_days'] ?? 365 );
		}

		$current_year = (int) gmdate( 'Y' );
		$cutoff_ts    = time() - ( $threshold_days * DAY_IN_SECONDS );

		$query = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$results = array();

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			$modified_ts   = strtotime( $post->post_modified_gmt . ' GMT' ) ?: 0;
			$days_old      = (int) floor( ( time() - $modified_ts ) / DAY_IN_SECONDS );
			$is_stale      = $modified_ts < $cutoff_ts;
			$plain_text    = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			$readability   = $this->analyze_readability( $plain_text, $post->post_content );
			$outdated_yrs  = $this->detect_outdated_years( $post->post_title . ' ' . $plain_text, $current_year );

			$flags = array();
			if ( $is_stale ) {
				$flags[] = sprintf(
					/* translators: %d: number of days since last update */
					__( 'Not updated in %d days', 'travel-blogger-creator-suite' ),
					$days_old
				);
			}
			if ( ! empty( $outdated_yrs ) ) {
				$flags[] = sprintf(
					/* translators: %s: comma-separated outdated years */
					__( 'Mentions past years: %s', 'travel-blogger-creator-suite' ),
					implode( ', ', $outdated_yrs )
				);
			}
			if ( $readability['flesch_score'] < 50 && $readability['word_count'] > 150 ) {
				$flags[] = __( 'Low readability score (< 50)', 'travel-blogger-creator-suite' );
			}
			if ( $readability['missing_alt_count'] > 0 ) {
				$flags[] = sprintf(
					/* translators: %d: count of images missing alt attributes */
					__( '%d image(s) missing alt text', 'travel-blogger-creator-suite' ),
					$readability['missing_alt_count']
				);
			}

			$item = array(
				'id'                => $post->ID,
				'title'             => get_the_title( $post ),
				'edit_url'          => get_edit_post_link( $post->ID, 'raw' ),
				'view_url'          => get_permalink( $post->ID ),
				'modified_date'     => get_the_modified_date( 'Y-m-d', $post ),
				'days_since_update' => $days_old,
				'is_stale'          => $is_stale,
				'outdated_years'    => $outdated_yrs,
				'word_count'        => $readability['word_count'],
				'flesch_score'      => $readability['flesch_score'],
				'avg_sentence_len'  => $readability['avg_sentence_length'],
				'missing_alt_count' => $readability['missing_alt_count'],
				'flags'             => $flags,
			);

			$results[] = apply_filters( 'tbcs_post_audit_item', $item, $post );
		}

		return $results;
	}

	/**
	 * Calculate Flesch Reading Ease and basic structural metrics.
	 *
	 * @param string $plain_text Stripped text.
	 * @param string $raw_html   Raw post HTML.
	 * @return array<string, mixed>
	 */
	public function analyze_readability( string $plain_text, string $raw_html = '' ): array {
		$words      = preg_split( '/\s+/', trim( $plain_text ) ) ?: array();
		$words      = array_filter( $words, static fn( string $w ): bool => '' !== $w );
		$word_count = count( $words );

		$sentences      = preg_split( '/[.!?]+/', trim( $plain_text ) ) ?: array();
		$sentences      = array_filter( $sentences, static fn( string $s ): bool => '' !== trim( $s ) );
		$sentence_count = max( 1, count( $sentences ) );

		$syllables = 0;
		foreach ( $words as $word ) {
			$syllables += $this->count_syllables( $word );
		}

		$avg_sentence_length = $word_count > 0 ? round( $word_count / $sentence_count, 1 ) : 0.0;
		$syllables_per_word  = $word_count > 0 ? ( $syllables / $word_count ) : 0.0;

		$flesch = $word_count > 0
			? round( 206.835 - ( 1.015 * $avg_sentence_length ) - ( 84.6 * $syllables_per_word ), 1 )
			: 100.0;
		$flesch = max( 0.0, min( 100.0, $flesch ) );

		$missing_alt = 0;
		if ( '' !== $raw_html && preg_match_all( '/<img\b[^>]*>/i', $raw_html, $img_matches ) ) {
			foreach ( $img_matches[0] as $img_tag ) {
				if ( ! preg_match( '/\balt=["\'][^"\']+["\']/i', $img_tag ) ) {
					$missing_alt++;
				}
			}
		}

		return array(
			'word_count'          => $word_count,
			'sentence_count'      => $sentence_count,
			'avg_sentence_length' => $avg_sentence_length,
			'flesch_score'        => $flesch,
			'missing_alt_count'   => $missing_alt,
		);
	}

	/**
	 * Estimate English syllables in a word.
	 *
	 * @param string $word Single word.
	 * @return int
	 */
	private function count_syllables( string $word ): int {
		$clean = strtolower( preg_replace( '/[^a-z]/i', '', $word ) ?? '' );
		if ( strlen( $clean ) <= 3 ) {
			return '' === $clean ? 0 : 1;
		}
		$clean = preg_replace( '/(?:[^laeiouy]es|ed|[^laeiouy]e)$/', '', $clean ) ?? $clean;
		$clean = preg_replace( '/^y/', '', $clean ) ?? $clean;
		preg_match_all( '/[aeiouy]{1,2}/', $clean, $matches );
		return max( 1, count( $matches[0] ) );
	}

	/**
	 * Detect references to prior calendar years (e.g., 2020..current_year-1) common in outdated travel guides.
	 *
	 * @param string $text         Post text.
	 * @param int    $current_year Current 4-digit year.
	 * @return array<int, string>
	 */
	private function detect_outdated_years( string $text, int $current_year ): array {
		if ( ! preg_match_all( '/\b(20[1-3][0-9])\b/', $text, $matches ) ) {
			return array();
		}

		$found = array();
		foreach ( array_unique( $matches[1] ) as $yr_str ) {
			$yr = (int) $yr_str;
			if ( $yr >= 2018 && $yr < $current_year ) {
				$found[] = $yr_str;
			}
		}
		sort( $found );
		return $found;
	}
}
