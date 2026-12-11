<?php
/**
 * Database table creation and lifecycle management.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_Activator {

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_contacts = $wpdb->prefix . 'tbcs_contacts';
		$sql_contacts   = "CREATE TABLE {$table_contacts} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			organization varchar(191) NOT NULL,
			contact_name varchar(191) DEFAULT '' NOT NULL,
			contact_email varchar(191) DEFAULT '' NOT NULL,
			contact_type varchar(50) DEFAULT 'brand' NOT NULL,
			notes text NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			KEY contact_type (contact_type)
		) {$charset_collate};";

		$table_campaigns = $wpdb->prefix . 'tbcs_campaigns';
		$sql_campaigns   = "CREATE TABLE {$table_campaigns} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			contact_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			title varchar(191) NOT NULL,
			campaign_type varchar(50) DEFAULT 'sponsored_post' NOT NULL,
			status varchar(50) DEFAULT 'pitched' NOT NULL,
			compensation decimal(10,2) DEFAULT 0.00 NOT NULL,
			currency varchar(10) DEFAULT 'USD' NOT NULL,
			trip_start date DEFAULT NULL,
			trip_end date DEFAULT NULL,
			due_date date DEFAULT NULL,
			linked_post_id bigint(20) unsigned DEFAULT 0 NOT NULL,
			disclosure_text text NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			KEY contact_id (contact_id),
			KEY status (status),
			KEY linked_post_id (linked_post_id)
		) {$charset_collate};";

		$table_deliverables = $wpdb->prefix . 'tbcs_deliverables';
		$sql_deliverables   = "CREATE TABLE {$table_deliverables} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) unsigned NOT NULL,
			task_title varchar(191) NOT NULL,
			platform varchar(50) DEFAULT 'blog' NOT NULL,
			is_completed tinyint(1) DEFAULT 0 NOT NULL,
			due_date date DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY campaign_id (campaign_id)
		) {$charset_collate};";

		$table_links = $wpdb->prefix . 'tbcs_affiliate_links';
		$sql_links   = "CREATE TABLE {$table_links} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(191) NOT NULL,
			destination_url text NOT NULL,
			partner_name varchar(191) DEFAULT '' NOT NULL,
			category varchar(100) DEFAULT 'general' NOT NULL,
			redirect_type smallint(3) DEFAULT 302 NOT NULL,
			rel_attributes varchar(100) DEFAULT 'nofollow sponsored' NOT NULL,
			click_count bigint(20) unsigned DEFAULT 0 NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY partner_name (partner_name)
		) {$charset_collate};";

		dbDelta( $sql_contacts );
		dbDelta( $sql_campaigns );
		dbDelta( $sql_deliverables );
		dbDelta( $sql_links );

		update_option( 'tbcs_db_version', TBCS_DB_VERSION );

		if ( false === get_option( 'tbcs_settings' ) ) {
			update_option(
				'tbcs_settings',
				array(
					'redirect_prefix'      => 'go',
					'auto_disclosure'      => 1,
					'disclosure_position'  => 'top',
					'disclosure_text'      => __( 'Disclosure: This post may contain affiliate links. If you book or purchase through these links, I may earn a commission at no extra cost to you.', 'travel-blogger-creator-suite' ),
					'stale_threshold_days' => 365,
				)
			);
		}

		flush_rewrite_rules();
	}

	/**
	 * Run on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
