<?php
/**
 * Authenticated WordPress REST API Endpoints (/wp-json/tbcs/v1).
 *
 * @package TravelBloggerCreatorSuite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBCS_REST_API {

	use TBCS_Security_Trait;

	/**
	 * Register REST routes on rest_api_init.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Define all plugin REST endpoints with strict permission callbacks.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		$namespace = 'tbcs/v1';

		// Settings
		register_rest_route(
			$namespace,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_settings' ),
					'permission_callback' => array( $this, 'check_manage_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_save_settings' ),
					'permission_callback' => array( $this, 'check_manage_permission' ),
				),
			)
		);

		// Affiliate Links
		register_rest_route(
			$namespace,
			'/links',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_links' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_save_link' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/links/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'rest_save_link' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'rest_delete_link' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
			)
		);

		// CRM Contacts
		register_rest_route(
			$namespace,
			'/contacts',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_contacts' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_save_contact' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/contacts/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'rest_delete_contact' ),
				'permission_callback' => array( $this, 'check_edit_permission' ),
			)
		);

		// CRM Campaigns & Press Trips
		register_rest_route(
			$namespace,
			'/campaigns',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_campaigns' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_save_campaign' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/campaigns/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'rest_save_campaign' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'rest_delete_campaign' ),
					'permission_callback' => array( $this, 'check_edit_permission' ),
				),
			)
		);

		// Deliverables
		register_rest_route(
			$namespace,
			'/deliverables',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_save_deliverable' ),
				'permission_callback' => array( $this, 'check_edit_permission' ),
			)
		);

		register_rest_route(
			$namespace,
			'/deliverables/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'rest_save_deliverable' ),
				'permission_callback' => array( $this, 'check_edit_permission' ),
			)
		);

		// Post Health Audit
		register_rest_route(
			$namespace,
			'/audit',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_get_audit' ),
				'permission_callback' => array( $this, 'check_edit_permission' ),
			)
		);
	}

	/**
	 * Permission callback for editors/authors.
	 *
	 * @return bool
	 */
	public function check_edit_permission(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Permission callback for admins.
	 *
	 * @return bool
	 */
	public function check_manage_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /settings
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_settings(): WP_REST_Response {
		return rest_ensure_response( $this->get_settings() );
	}

	/**
	 * POST /settings
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_save_settings( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params() ?: $request->get_params();
		$prefix = sanitize_title( (string) ( $params['redirect_prefix'] ?? 'go' ) );
		if ( '' === $prefix ) {
			$prefix = 'go';
		}

		$updated = array(
			'redirect_prefix'      => $prefix,
			'auto_disclosure'      => ! empty( $params['auto_disclosure'] ) ? 1 : 0,
			'disclosure_position'  => in_array( $params['disclosure_position'] ?? 'top', array( 'top', 'bottom' ), true ) ? $params['disclosure_position'] : 'top',
			'disclosure_text'      => wp_kses_post( (string) ( $params['disclosure_text'] ?? '' ) ),
			'stale_threshold_days' => max( 30, absint( $params['stale_threshold_days'] ?? 365 ) ),
		);

		update_option( 'tbcs_settings', $updated );
		return rest_ensure_response( $updated );
	}

	/**
	 * GET /links
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_links(): WP_REST_Response {
		$aff = new TBCS_Affiliates();
		return rest_ensure_response( $aff->get_links() );
	}

	/**
	 * POST/PUT /links
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_save_link( WP_REST_Request $request ) {
		$aff    = new TBCS_Affiliates();
		$id     = absint( $request->get_param( 'id' ) );
		$params = $request->get_json_params() ?: $request->get_params();
		$result = $aff->save_link( $params, $id );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $aff->get_links() );
	}

	/**
	 * DELETE /links/{id}
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_delete_link( WP_REST_Request $request ): WP_REST_Response {
		$aff = new TBCS_Affiliates();
		$aff->delete_link( absint( $request->get_param( 'id' ) ) );
		return rest_ensure_response( $aff->get_links() );
	}

	/**
	 * GET /contacts
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_contacts(): WP_REST_Response {
		$crm = new TBCS_CRM();
		return rest_ensure_response( $crm->get_contacts() );
	}

	/**
	 * POST /contacts
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_save_contact( WP_REST_Request $request ) {
		$crm    = new TBCS_CRM();
		$params = $request->get_json_params() ?: $request->get_params();
		$result = $crm->save_contact( $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $crm->get_contacts() );
	}

	/**
	 * DELETE /contacts/{id}
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_delete_contact( WP_REST_Request $request ): WP_REST_Response {
		$crm = new TBCS_CRM();
		$crm->delete_contact( absint( $request->get_param( 'id' ) ) );
		return rest_ensure_response( $crm->get_contacts() );
	}

	/**
	 * GET /campaigns
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_campaigns(): WP_REST_Response {
		$crm = new TBCS_CRM();
		return rest_ensure_response( $crm->get_campaigns() );
	}

	/**
	 * POST/PUT /campaigns
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_save_campaign( WP_REST_Request $request ) {
		$crm    = new TBCS_CRM();
		$id     = absint( $request->get_param( 'id' ) );
		$params = $request->get_json_params() ?: $request->get_params();
		$result = $crm->save_campaign( $params, $id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $crm->get_campaigns() );
	}

	/**
	 * DELETE /campaigns/{id}
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_delete_campaign( WP_REST_Request $request ): WP_REST_Response {
		$crm = new TBCS_CRM();
		$crm->delete_campaign( absint( $request->get_param( 'id' ) ) );
		return rest_ensure_response( $crm->get_campaigns() );
	}

	/**
	 * POST/PUT /deliverables
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_save_deliverable( WP_REST_Request $request ) {
		$crm    = new TBCS_CRM();
		$id     = absint( $request->get_param( 'id' ) );
		$params = $request->get_json_params() ?: $request->get_params();
		$result = $crm->save_deliverable( $params, $id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $crm->get_campaigns() );
	}

	/**
	 * GET /audit
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_get_audit( WP_REST_Request $request ): WP_REST_Response {
		$audit     = new TBCS_Audit();
		$threshold = absint( $request->get_param( 'threshold' ) );
		return rest_ensure_response( $audit->run_post_audit( $threshold ) );
	}
}
