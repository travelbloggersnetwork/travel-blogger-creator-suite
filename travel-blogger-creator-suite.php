<?php
/**
 * Plugin Name:       TBN Travel Blogger Creator Suite
 * Plugin URI:        https://github.com/travelbloggersnetwork/travel-blogger-creator-suite
 * Description:       Affiliate link manager, sponsor & press trip CRM, and stale post & readability auditor built for travel bloggers.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Brandon Himpfen
 * Author URI:        https://www.travelbloggers.net/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       travel-blogger-creator-suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TBCS_VERSION', '1.0.0' );
define( 'TBCS_DB_VERSION', '1.0.0' );
define( 'TBCS_FILE', __FILE__ );
define( 'TBCS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TBCS_URL', plugin_dir_url( __FILE__ ) );

require_once TBCS_DIR . 'includes/traits/trait-security.php';
require_once TBCS_DIR . 'includes/class-activator.php';
require_once TBCS_DIR . 'includes/modules/class-affiliates.php';
require_once TBCS_DIR . 'includes/modules/class-crm.php';
require_once TBCS_DIR . 'includes/modules/class-audit.php';
require_once TBCS_DIR . 'includes/class-rest-api.php';
require_once TBCS_DIR . 'admin/class-admin-menu.php';
require_once TBCS_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'TBCS_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TBCS_Activator', 'deactivate' ) );

/**
 * Boot the Travel Blogger Creator Suite plugin.
 *
 * @return void
 */
function tbcs_boot_plugin() {
	$plugin = new TBCS_Plugin();
	$plugin->run();

	/**
	 * Fires after Travel Blogger Creator Suite core modules have initialized.
	 * Allows official Pro or third-party add-ons to register extensions cleanly.
	 *
	 * @since 1.0.0
	 * @param TBCS_Plugin $plugin Core plugin instance.
	 */
	do_action( 'tbcs_loaded', $plugin );
}
add_action( 'plugins_loaded', 'tbcs_boot_plugin' );
