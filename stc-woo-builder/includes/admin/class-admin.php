<?php
/**
 * Admin dashboard: menus, actions, CSV export and settings persistence.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Admin;

use STCWB\Core\Settings;
use STCWB\Database\Enquiry_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the "Ganexa Woo Builder" menu and handles admin-side actions.
 */
class Admin {

	/**
	 * Required capability.
	 */
	private const CAP = 'manage_woocommerce';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_stcwb_export_csv', array( $this, 'export_csv' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * The capability used by the dashboard (falls back to manage_options).
	 *
	 * @return string
	 */
	private function cap(): string {
		return current_user_can( self::CAP ) ? self::CAP : 'manage_options';
	}

	/**
	 * Register admin menu + submenus.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$cap = $this->cap();

		add_menu_page(
			__( 'Ganexa Woo Builder', 'stc-woo-builder' ),
			__( 'Ganexa Woo Builder', 'stc-woo-builder' ),
			$cap,
			'stcwb-enquiries',
			array( $this, 'render_enquiries_page' ),
			'dashicons-store',
			56
		);

		add_submenu_page(
			'stcwb-enquiries',
			__( 'Product Enquiries', 'stc-woo-builder' ),
			__( 'Product Enquiries', 'stc-woo-builder' ),
			$cap,
			'stcwb-enquiries',
			array( $this, 'render_enquiries_page' )
		);

		add_submenu_page(
			'stcwb-enquiries',
			__( 'Settings', 'stc-woo-builder' ),
			__( 'Settings', 'stc-woo-builder' ),
			$cap,
			'stcwb-settings',
			array( $this, 'render_settings_page' )
		);

		add_submenu_page(
			'stcwb-enquiries',
			__( 'Widgets', 'stc-woo-builder' ),
			__( 'Widgets', 'stc-woo-builder' ),
			$cap,
			'stcwb-widgets',
			array( $this, 'render_widgets_page' )
		);

		add_submenu_page(
			'stcwb-enquiries',
			__( 'Templates', 'stc-woo-builder' ),
			__( 'Templates', 'stc-woo-builder' ),
			$cap,
			'stcwb-templates',
			array( $this, 'render_templates_page' )
		);
	}

	/**
	 * Enqueue admin CSS/JS only on plugin pages.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		if ( false === strpos( $hook, 'stcwb-' ) ) {
			return;
		}

		wp_enqueue_style( 'stcwb-admin', STCWB_ASSETS_URL . 'css/admin.css', array(), STCWB_VERSION );
		wp_enqueue_script( 'stcwb-admin', STCWB_ASSETS_URL . 'js/admin.js', array( 'jquery', 'wp-color-picker' ), STCWB_VERSION, true );
		wp_enqueue_style( 'wp-color-picker' );
	}

	/* ---------------------------------------------------------------------
	 * ACTION HANDLERS.
	 * ------------------------------------------------------------------ */

	/**
	 * Handle single + bulk row actions (view marks read, delete, bulk delete).
	 *
	 * @return void
	 */
	public function handle_actions(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page = isset( $_REQUEST['page'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['page'] ) ) : '';
		if ( 'stcwb-enquiries' !== $page ) {
			return;
		}
		// phpcs:enable

		if ( ! current_user_can( $this->cap() ) ) {
			return;
		}

		$repo = new Enquiry_Repository();

		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['action'] ) ) : '';
		$action2 = isset( $_REQUEST['action2'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['action2'] ) ) : '';
		if ( '-1' === $action || '' === $action ) {
			$action = $action2;
		}

		$id = isset( $_REQUEST['enquiry'] ) && ! is_array( $_REQUEST['enquiry'] )
			? absint( wp_unslash( $_REQUEST['enquiry'] ) )
			: 0;

		// Single delete.
		if ( 'delete' === $action && $id ) {
			check_admin_referer( 'stcwb_delete_' . $id );
			$repo->delete( $id );
			$this->redirect_with_notice( 'deleted' );
		}

		// View → mark as read.
		if ( 'view' === $action && $id ) {
			check_admin_referer( 'stcwb_view_' . $id );
			$repo->update_status( $id, 'read' );
			// No redirect; the page render shows the detail view.
			return;
		}

		// Bulk delete.
		if ( 'delete' === $action && isset( $_REQUEST['enquiry'] ) && is_array( $_REQUEST['enquiry'] ) ) {
			check_admin_referer( 'bulk-enquiries' );
			$ids = array_map( 'absint', (array) wp_unslash( $_REQUEST['enquiry'] ) );
			$repo->delete_many( $ids );
			$this->redirect_with_notice( 'deleted' );
		}

		// Status change from the detail view.
		if ( 'set_status' === $action && $id ) {
			check_admin_referer( 'stcwb_status_' . $id );
			$new = isset( $_REQUEST['new_status'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['new_status'] ) ) : 'new';
			$repo->update_status( $id, $new );
			$this->redirect_with_notice( 'updated', array( 'action' => 'view', 'enquiry' => $id ) );
		}
	}

	/**
	 * Redirect back to the enquiries page with a notice flag.
	 *
	 * @param string               $notice Notice key.
	 * @param array<string,mixed>  $extra  Extra query args.
	 * @return void
	 */
	private function redirect_with_notice( string $notice, array $extra = array() ): void {
		$url = add_query_arg(
			array_merge( array( 'page' => 'stcwb-enquiries', 'stcwb_notice' => $notice ), $extra ),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * SETTINGS.
	 * ------------------------------------------------------------------ */

	/**
	 * Register the settings option with a sanitizing callback.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'stcwb_settings_group',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize the settings payload.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = array();

		$text_keys = array(
			'popup_title', 'button_text', 'submit_text',
			'name_label', 'mobile_label', 'email_label', 'message_label',
			'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_from_name',
		);
		foreach ( $text_keys as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
		}

		$clean['success_message']   = isset( $input['success_message'] ) ? sanitize_textarea_field( (string) $input['success_message'] ) : '';
		$clean['form_consent_text'] = isset( $input['form_consent_text'] ) ? sanitize_textarea_field( (string) $input['form_consent_text'] ) : '';

		$email_keys = array( 'enquiry_email', 'smtp_from_email' );
		foreach ( $email_keys as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_email( (string) $input[ $key ] ) : '';
		}

		$color_keys = array( 'primary_color', 'secondary_color', 'accent_color' );
		foreach ( $color_keys as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_hex_color( (string) $input[ $key ] ) : '';
		}

		$switch_keys = array(
			'smtp_enabled', 'replace_add_to_cart', 'enable_recaptcha',
			'form_show_product', 'form_show_email', 'form_require_email',
			'form_show_message', 'form_require_message', 'form_show_consent',
		);
		foreach ( $switch_keys as $key ) {
			$clean[ $key ] = ( isset( $input[ $key ] ) && 'yes' === $input[ $key ] ) ? 'yes' : 'no';
		}

		// Keep SMTP password as-is (only overwrite if a new value is provided).
		$existing = Settings::all();
		if ( ! empty( $input['smtp_pass'] ) ) {
			$clean['smtp_pass'] = (string) $input['smtp_pass'];
		} else {
			$clean['smtp_pass'] = $existing['smtp_pass'] ?? '';
		}

		return $clean;
	}

	/* ---------------------------------------------------------------------
	 * CSV EXPORT.
	 * ------------------------------------------------------------------ */

	/**
	 * Stream a CSV of enquiries (respecting current search/status filters).
	 *
	 * @return void
	 */
	public function export_csv(): void {
		if ( ! current_user_can( $this->cap() ) ) {
			wp_die( esc_html__( 'You do not have permission to export.', 'stc-woo-builder' ) );
		}
		check_admin_referer( 'stcwb_export_csv' );

		$args = array(
			'search' => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '',
			'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : '',
		);

		$rows = ( new Enquiry_Repository() )->all_for_export( $args );

		$filename = 'enquiries-' . gmdate( 'Y-m-d-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );

		$out = fopen( 'php://output', 'w' );

		fputcsv(
			$out,
			array( 'ID', 'Product ID', 'Product', 'SKU', 'URL', 'Customer', 'Mobile', 'Email', 'Message', 'Status', 'Date' )
		);

		foreach ( $rows as $row ) {
			fputcsv(
				$out,
				array(
					$row->id,
					$row->product_id,
					$row->product_name,
					$row->sku,
					$row->product_url,
					$row->customer_name,
					$row->mobile,
					$row->email,
					$row->message,
					$row->status,
					$row->created_at,
				)
			);
		}

		fclose( $out );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * PAGE RENDERERS (delegated to view files).
	 * ------------------------------------------------------------------ */

	/**
	 * Render the enquiries page (list or detail view).
	 *
	 * @return void
	 */
	public function render_enquiries_page(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['action'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_REQUEST['enquiry'] ) && ! is_array( $_REQUEST['enquiry'] ) ? absint( wp_unslash( $_REQUEST['enquiry'] ) ) : 0;

		if ( 'view' === $action && $id ) {
			$enquiry = ( new Enquiry_Repository() )->find( $id );
			require STCWB_INCLUDES_DIR . 'admin/views/view-enquiry.php';
			return;
		}

		require STCWB_INCLUDES_DIR . 'admin/views/enquiries.php';
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		require STCWB_INCLUDES_DIR . 'admin/views/settings.php';
	}

	/**
	 * Render widgets info page.
	 *
	 * @return void
	 */
	public function render_widgets_page(): void {
		require STCWB_INCLUDES_DIR . 'admin/views/widgets.php';
	}

	/**
	 * Render templates page.
	 *
	 * @return void
	 */
	public function render_templates_page(): void {
		require STCWB_INCLUDES_DIR . 'admin/views/templates.php';
	}
}
