<?php
/**
 * WP_List_Table for product enquiries.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Admin;

use STCWB\Database\Enquiry_Repository;
use WP_List_Table;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists, sorts, searches and bulk-manages enquiries.
 */
class Enquiries_List_Table extends WP_List_Table {

	/**
	 * Repository.
	 *
	 * @var Enquiry_Repository
	 */
	private Enquiry_Repository $repo;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'enquiry',
				'plural'   => 'enquiries',
				'ajax'     => false,
			)
		);
		$this->repo = new Enquiry_Repository();
	}

	/**
	 * Define columns.
	 *
	 * @return array<string,string>
	 */
	public function get_columns(): array {
		return array(
			'cb'            => '<input type="checkbox" />',
			'id'            => __( 'ID', 'stc-woo-builder' ),
			'product_name' => __( 'Product', 'stc-woo-builder' ),
			'sku'           => __( 'SKU', 'stc-woo-builder' ),
			'customer_name' => __( 'Customer', 'stc-woo-builder' ),
			'mobile'        => __( 'Mobile', 'stc-woo-builder' ),
			'status'        => __( 'Status', 'stc-woo-builder' ),
			'created_at'    => __( 'Date', 'stc-woo-builder' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array<string,array{0:string,1:bool}>
	 */
	protected function get_sortable_columns(): array {
		return array(
			'id'            => array( 'id', true ),
			'product_name' => array( 'product_name', false ),
			'customer_name' => array( 'customer_name', false ),
			'created_at'    => array( 'created_at', true ),
			'status'        => array( 'status', false ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array<string,string>
	 */
	protected function get_bulk_actions(): array {
		return array( 'delete' => __( 'Delete', 'stc-woo-builder' ) );
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_cb( $item ): string {
		return sprintf( '<input type="checkbox" name="enquiry[]" value="%d" />', (int) $item->id );
	}

	/**
	 * Product column with row actions.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_product_name( $item ): string {
		$base = menu_page_url( 'stcwb-enquiries', false );

		$view_url = wp_nonce_url(
			add_query_arg(
				array( 'action' => 'view', 'enquiry' => (int) $item->id ),
				$base
			),
			'stcwb_view_' . (int) $item->id
		);

		$delete_url = wp_nonce_url(
			add_query_arg(
				array( 'action' => 'delete', 'enquiry' => (int) $item->id ),
				$base
			),
			'stcwb_delete_' . (int) $item->id
		);

		$actions = array(
			'view'   => sprintf( '<a href="%s">%s</a>', esc_url( $view_url ), esc_html__( 'View', 'stc-woo-builder' ) ),
			'delete' => sprintf(
				'<a href="%s" class="stcwb-delete" onclick="return confirm(\'%s\');">%s</a>',
				esc_url( $delete_url ),
				esc_js( __( 'Delete this enquiry?', 'stc-woo-builder' ) ),
				esc_html__( 'Delete', 'stc-woo-builder' )
			),
		);

		$name = $item->product_name ? $item->product_name : __( '(no product)', 'stc-woo-builder' );
		if ( $item->product_id && $item->product_url ) {
			$name = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $item->product_url ), esc_html( $name ) );
		} else {
			$name = esc_html( $name );
		}

		return '<strong>' . $name . '</strong>' . $this->row_actions( $actions );
	}

	/**
	 * Status column with badge.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_status( $item ): string {
		$labels = array(
			'new'       => __( 'New', 'stc-woo-builder' ),
			'read'      => __( 'Read', 'stc-woo-builder' ),
			'contacted' => __( 'Contacted', 'stc-woo-builder' ),
			'closed'    => __( 'Closed', 'stc-woo-builder' ),
		);
		$status = $item->status ?: 'new';
		$label  = $labels[ $status ] ?? $status;

		return sprintf( '<span class="stcwb-badge stcwb-badge--%s">%s</span>', esc_attr( $status ), esc_html( $label ) );
	}

	/**
	 * Date column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_created_at( $item ): string {
		$ts = strtotime( (string) $item->created_at );
		return $ts ? esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) ) : '&mdash;';
	}

	/**
	 * Default column renderer.
	 *
	 * @param object $item        Row.
	 * @param string $column_name Column key.
	 * @return string
	 */
	protected function column_default( $item, $column_name ): string {
		$value = $item->$column_name ?? '';
		return esc_html( (string) $value );
	}

	/**
	 * Empty state.
	 *
	 * @return void
	 */
	public function no_items(): void {
		esc_html_e( 'No enquiries found.', 'stc-woo-builder' );
	}

	/**
	 * Prepare items: read request, query repository, set pagination.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$per_page = 20;
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array( $columns, $hidden, $sortable );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$search  = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['s'] ) ) : '';
		$status  = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['status'] ) ) : '';
		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['orderby'] ) ) : 'created_at';
		$order   = isset( $_REQUEST['order'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['order'] ) ) : 'desc';
		$paged   = isset( $_REQUEST['paged'] ) ? max( 1, absint( wp_unslash( $_REQUEST['paged'] ) ) ) : 1;
		// phpcs:enable

		$args = array(
			'search'   => $search,
			'status'   => $status,
			'orderby'  => $orderby,
			'order'    => $order,
			'per_page' => $per_page,
			'paged'    => $paged,
		);

		$this->items = $this->repo->query( $args );
		$total       = $this->repo->count( $args );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);
	}

	/**
	 * Render status filter links above the table.
	 *
	 * @return array<string,string>
	 */
	protected function get_views(): array {
		$counts  = $this->repo->status_counts();
		$base    = menu_page_url( 'stcwb-enquiries', false );
		$current = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$statuses = array(
			''          => __( 'All', 'stc-woo-builder' ),
			'new'       => __( 'New', 'stc-woo-builder' ),
			'read'      => __( 'Read', 'stc-woo-builder' ),
			'contacted' => __( 'Contacted', 'stc-woo-builder' ),
			'closed'    => __( 'Closed', 'stc-woo-builder' ),
		);

		$views = array();
		foreach ( $statuses as $key => $label ) {
			$count = '' === $key ? ( $counts['all'] ?? 0 ) : ( $counts[ $key ] ?? 0 );
			$url   = '' === $key ? $base : add_query_arg( 'status', $key, $base );
			$class = $current === $key ? ' class="current"' : '';
			$views[ $key ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( $url ),
				$class,
				esc_html( $label ),
				(int) $count
			);
		}

		return $views;
	}
}
