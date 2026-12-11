<?php
/**
 * Main plugin orchestrator class.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_Plugin {

	/**
	 * Module instances.
	 *
	 * @var array<string, object>
	 */
	public array $modules = array();

	/**
	 * Initialize and register all core modules.
	 *
	 * @return void
	 */
	public function run(): void {
		$this->modules['affiliates'] = new TBCS_Affiliates();
		$this->modules['crm']        = new TBCS_CRM();
		$this->modules['audit']      = new TBCS_Audit();
		$this->modules['rest_api']   = new TBCS_REST_API();
		$this->modules['admin']      = new TBCS_Admin_Menu();

		foreach ( $this->modules as $module ) {
			if ( method_exists( $module, 'register' ) ) {
				$module->register();
			}
		}
	}
}
