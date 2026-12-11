<?php
/**
 * WordPress Admin Dashboard and Gutenberg Block Editor Sidebar registration.
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_Admin_Menu {

	use TBCS_Security_Trait;

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Register top-level wp-admin menu item.
	 *
	 * @return void
	 */
	public function add_menu_pages(): void {
		add_menu_page(
			__( 'Creator Suite', 'travel-blogger-creator-suite' ),
			__( 'Creator Suite', 'travel-blogger-creator-suite' ),
			'edit_posts',
			'tbcs-dashboard',
			array( $this, 'render_admin_app' ),
			'dashicons-airplane',
			30
		);
	}

	/**
	 * Render root container for the wp-admin React UI.
	 *
	 * @return void
	 */
	public function render_admin_app(): void {
		echo '<div class="wrap"><div id="tbcs-admin-root"></div></div>';
	}

	/**
	 * Enqueue local scripts and styles strictly on our plugin admin page using WordPress core packages.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'toplevel_page_tbcs-dashboard' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style(
			'tbcs-admin-style',
			TBCS_URL . 'admin/assets/css/admin.css',
			array( 'wp-components' ),
			TBCS_VERSION
		);

		wp_enqueue_script(
			'tbcs-admin-app',
			TBCS_URL . 'admin/assets/js/admin.js',
			array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
			TBCS_VERSION,
			true
		);

		$crm      = new TBCS_CRM();
		$settings = $this->get_settings();

		wp_localize_script(
			'tbcs-admin-app',
			'tbcsData',
			array(
				'homeUrl'   => home_url( '/' ),
				'adminUrl'  => admin_url(),
				'canManage' => current_user_can( 'manage_options' ),
				'settings'  => $settings,
				'posts'     => $this->get_recent_posts_list(),
				'campaigns' => $crm->get_campaigns(),
			)
		);
	}

	/**
	 * Enqueue local Gutenberg Document Sidebar script for real-time readability & sponsor linking.
	 *
	 * @return void
	 */
	public function enqueue_editor_assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_script(
			'tbcs-editor-sidebar',
			TBCS_URL . 'editor/assets/js/sidebar.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n' ),
			TBCS_VERSION,
			true
		);

		$crm = new TBCS_CRM();

		wp_localize_script(
			'tbcs-editor-sidebar',
			'tbcsEditorData',
			array(
				'campaigns' => $crm->get_campaigns(),
			)
		);
	}

	/**
	 * Lightweight list of published/draft posts for campaign linking dropdowns.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_recent_posts_list(): array {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'draft', 'future' ),
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$list = array();
		foreach ( $posts as $p ) {
			$list[] = array(
				'id'    => $p->ID,
				'title' => $p->post_title ?: __( '(Untitled)', 'travel-blogger-creator-suite' ),
			);
		}
		return $list;
	}
}
