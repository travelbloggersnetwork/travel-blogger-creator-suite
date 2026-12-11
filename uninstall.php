<?php
/**
 * Uninstall Travel Blogger Creator Suite.
 *
 * Drops custom database tables and removes plugin options when uninstalled via wp-admin.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$tbcs_tables = array(
	$wpdb->prefix . 'tbcs_contacts',
	$wpdb->prefix . 'tbcs_campaigns',
	$wpdb->prefix . 'tbcs_deliverables',
	$wpdb->prefix . 'tbcs_affiliate_links',
);

foreach ( $tbcs_tables as $tbcs_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$tbcs_table}" );
}

delete_option( 'tbcs_db_version' );
delete_option( 'tbcs_settings' );
delete_post_meta_by_key( '_tbcs_campaign_id' );
delete_post_meta_by_key( '_tbcs_custom_disclosure' );
