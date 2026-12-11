<?php
/**
 * Sponsor, Paid Media & Press Trip CRM Module.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_CRM {

	use TBCS_Security_Trait;

	/**
	 * Register post meta for Gutenberg sidebar linking.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_meta' ) );
	}

	/**
	 * Expose campaign linking meta to REST / Gutenberg.
	 *
	 * @return void
	 */
	public function register_post_meta(): void {
		register_post_meta(
			'post',
			'_tbcs_campaign_id',
			array(
				'show_in_rest'  => true,
				'single'        => true,
				'type'          => 'integer',
				'default'       => 0,
				'auth_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'post',
			'_tbcs_custom_disclosure',
			array(
				'show_in_rest'  => true,
				'single'        => true,
				'type'          => 'string',
				'default'       => '',
				'auth_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Retrieve all contacts.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_contacts(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_contacts';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY organization ASC', $table ),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Save a sponsor/DMO contact.
	 *
	 * @param array<string, mixed> $data Input data.
	 * @param int                  $id   Optional ID.
	 * @return int|WP_Error
	 */
	public function save_contact( array $data, int $id = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_contacts';

		$organization  = sanitize_text_field( (string) ( $data['organization'] ?? '' ) );
		$contact_name  = sanitize_text_field( (string) ( $data['contact_name'] ?? '' ) );
		$contact_email = sanitize_email( (string) ( $data['contact_email'] ?? '' ) );
		$contact_type  = sanitize_key( (string) ( $data['contact_type'] ?? 'brand' ) );
		$notes         = sanitize_textarea_field( (string) ( $data['notes'] ?? '' ) );

		if ( '' === $organization ) {
			return new WP_Error( 'tbcs_missing_org', __( 'Organization or brand name is required.', 'travel-blogger-creator-suite' ) );
		}

		$payload = array(
			'organization'  => $organization,
			'contact_name'  => $contact_name,
			'contact_email' => $contact_email,
			'contact_type'  => $contact_type,
			'notes'         => $notes,
		);

		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $table, $payload, array( 'id' => $id ), array( '%s', '%s', '%s', '%s', '%s' ), array( '%d' ) );
			return $id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( $table, $payload, array( '%s', '%s', '%s', '%s', '%s' ) );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete a contact.
	 *
	 * @param int $id Contact ID.
	 * @return bool
	 */
	public function delete_contact( int $id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_contacts';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Get all campaigns joined with contact info and deliverables.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_campaigns(): array {
		global $wpdb;
		$t_camp = $wpdb->prefix . 'tbcs_campaigns';
		$t_cont = $wpdb->prefix . 'tbcs_contacts';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT c.*, ct.organization AS contact_organization FROM %i c LEFT JOIN %i ct ON c.contact_id = ct.id ORDER BY c.id DESC',
				$t_camp,
				$t_cont
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		foreach ( $rows as &$row ) {
			$row['deliverables']     = $this->get_deliverables( (int) $row['id'] );
			$row['linked_post_title'] = (int) $row['linked_post_id'] > 0 ? get_the_title( (int) $row['linked_post_id'] ) : '';
		}

		return $rows;
	}

	/**
	 * Retrieve single campaign by ID.
	 *
	 * @param int $id Campaign ID.
	 * @return array<string, mixed>|null
	 */
	public function get_campaign( int $id ): ?array {
		global $wpdb;
		$t_camp = $wpdb->prefix . 'tbcs_campaigns';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d LIMIT 1', $t_camp, $id ),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Save campaign or press trip.
	 *
	 * @param array<string, mixed> $data Input data.
	 * @param int                  $id   Optional campaign ID.
	 * @return int|WP_Error
	 */
	public function save_campaign( array $data, int $id = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_campaigns';

		$title           = sanitize_text_field( (string) ( $data['title'] ?? '' ) );
		$contact_id      = absint( $data['contact_id'] ?? 0 );
		$campaign_type   = sanitize_key( (string) ( $data['campaign_type'] ?? 'sponsored_post' ) );
		$status          = sanitize_key( (string) ( $data['status'] ?? 'pitched' ) );
		$compensation    = (float) ( $data['compensation'] ?? 0 );
		$currency        = strtoupper( sanitize_text_field( (string) ( $data['currency'] ?? 'USD' ) ) );
		$trip_start      = ! empty( $data['trip_start'] ) ? sanitize_text_field( (string) $data['trip_start'] ) : null;
		$trip_end        = ! empty( $data['trip_end'] ) ? sanitize_text_field( (string) $data['trip_end'] ) : null;
		$due_date        = ! empty( $data['due_date'] ) ? sanitize_text_field( (string) $data['due_date'] ) : null;
		$linked_post_id  = absint( $data['linked_post_id'] ?? 0 );
		$disclosure_text = wp_kses_post( (string) ( $data['disclosure_text'] ?? '' ) );

		if ( '' === $title ) {
			return new WP_Error( 'tbcs_missing_title', __( 'Campaign or press trip title is required.', 'travel-blogger-creator-suite' ) );
		}

		$payload = array(
			'contact_id'      => $contact_id,
			'title'           => $title,
			'campaign_type'   => $campaign_type,
			'status'          => $status,
			'compensation'    => $compensation,
			'currency'        => substr( $currency, 0, 10 ),
			'trip_start'      => $trip_start,
			'trip_end'        => $trip_end,
			'due_date'        => $due_date,
			'linked_post_id'  => $linked_post_id,
			'disclosure_text' => $disclosure_text,
		);

		$formats = array( '%d', '%s', '%s', '%s', '%f', '%s', '%s', '%s', '%s', '%d', '%s' );

		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $table, $payload, array( 'id' => $id ), $formats, array( '%d' ) );
			$campaign_id = $id;
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert( $table, $payload, $formats );
			$campaign_id = (int) $wpdb->insert_id;
		}

		if ( $linked_post_id > 0 && $campaign_id > 0 ) {
			update_post_meta( $linked_post_id, '_tbcs_campaign_id', $campaign_id );
		}

		do_action( 'tbcs_campaign_saved', $campaign_id, $payload );

		return $campaign_id;
	}

	/**
	 * Delete a campaign and its deliverables.
	 *
	 * @param int $id Campaign ID.
	 * @return bool
	 */
	public function delete_campaign( int $id ): bool {
		global $wpdb;
		$t_camp = $wpdb->prefix . 'tbcs_campaigns';
		$t_del  = $wpdb->prefix . 'tbcs_deliverables';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $t_del, array( 'campaign_id' => $id ), array( '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->delete( $t_camp, array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Get deliverables for a campaign.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_deliverables( int $campaign_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_deliverables';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE campaign_id = %d ORDER BY id ASC', $table, $campaign_id ),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Add or toggle a deliverable item.
	 *
	 * @param array<string, mixed> $data Deliverable input.
	 * @param int                  $id   Optional deliverable ID.
	 * @return int|WP_Error
	 */
	public function save_deliverable( array $data, int $id = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'tbcs_deliverables';

		if ( $id > 0 && isset( $data['is_completed'] ) && ! isset( $data['task_title'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array( 'is_completed' => ! empty( $data['is_completed'] ) ? 1 : 0 ),
				array( 'id' => $id ),
				array( '%d' ),
				array( '%d' )
			);
			return $id;
		}

		$campaign_id  = absint( $data['campaign_id'] ?? 0 );
		$task_title   = sanitize_text_field( (string) ( $data['task_title'] ?? '' ) );
		$platform     = sanitize_key( (string) ( $data['platform'] ?? 'blog' ) );
		$is_completed = ! empty( $data['is_completed'] ) ? 1 : 0;
		$due_date     = ! empty( $data['due_date'] ) ? sanitize_text_field( (string) $data['due_date'] ) : null;

		if ( $campaign_id <= 0 || '' === $task_title ) {
			return new WP_Error( 'tbcs_invalid_deliverable', __( 'Campaign ID and task title are required.', 'travel-blogger-creator-suite' ) );
		}

		$payload = array(
			'campaign_id'  => $campaign_id,
			'task_title'   => $task_title,
			'platform'     => $platform,
			'is_completed' => $is_completed,
			'due_date'     => $due_date,
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( $table, $payload, array( '%d', '%s', '%s', '%d', '%s' ) );
		return (int) $wpdb->insert_id;
	}
}
