<?php
/**
 * Enquiry data access layer (repository / model).
 *
 * All queries use $wpdb->prepare with placeholders to prevent SQL injection.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CRUD operations for product enquiries.
 */
class Enquiry_Repository {

	/**
	 * Allowed statuses.
	 *
	 * @var string[]
	 */
	private const STATUSES = array( 'new', 'read', 'contacted', 'closed' );

	/**
	 * Insert a new enquiry.
	 *
	 * @param array<string,mixed> $data Raw (already sanitized) enquiry data.
	 * @return int|false Insert ID on success, false on failure.
	 */
	public function create( array $data ) {
		global $wpdb;

		$row = array(
			'product_id'    => isset( $data['product_id'] ) ? absint( $data['product_id'] ) : 0,
			'product_name'  => isset( $data['product_name'] ) ? sanitize_text_field( (string) $data['product_name'] ) : '',
			'sku'           => isset( $data['sku'] ) ? sanitize_text_field( (string) $data['sku'] ) : '',
			'product_url'   => isset( $data['product_url'] ) ? esc_url_raw( (string) $data['product_url'] ) : '',
			'customer_name' => isset( $data['customer_name'] ) ? sanitize_text_field( (string) $data['customer_name'] ) : '',
			'mobile'        => isset( $data['mobile'] ) ? sanitize_text_field( (string) $data['mobile'] ) : '',
			'email'         => isset( $data['email'] ) ? sanitize_email( (string) $data['email'] ) : '',
			'message'       => isset( $data['message'] ) ? sanitize_textarea_field( (string) $data['message'] ) : '',
			'status'        => 'new',
			'ip_address'    => isset( $data['ip_address'] ) ? sanitize_text_field( (string) $data['ip_address'] ) : '',
			'created_at'    => current_time( 'mysql' ),
		);

		$formats = array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$inserted = $wpdb->insert( Schema::enquiries_table(), $row, $formats );

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Fetch a single enquiry by ID.
	 *
	 * @param int $id Enquiry ID.
	 * @return object|null
	 */
	public function find( int $id ): ?object {
		global $wpdb;
		$table = Schema::enquiries_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id )
		);

		return $row ?: null;
	}

	/**
	 * Query enquiries with search, status filter, ordering and pagination.
	 *
	 * @param array<string,mixed> $args Query args.
	 * @return object[]
	 */
	public function query( array $args = array() ): array {
		global $wpdb;
		$table = Schema::enquiries_table();

		$defaults = array(
			'search'   => '',
			'status'   => '',
			'orderby'  => 'created_at',
			'order'    => 'DESC',
			'per_page' => 20,
			'paged'    => 1,
		);
		$args = wp_parse_args( $args, $defaults );

		[ $where, $params ] = $this->build_where( $args );

		// Whitelist orderby / order to avoid injection.
		$allowed_orderby = array( 'id', 'product_name', 'sku', 'customer_name', 'created_at', 'status' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order           = strtoupper( (string) $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		$per_page = max( 1, (int) $args['per_page'] );
		$paged    = max( 1, (int) $args['paged'] );
		$offset   = ( $paged - 1 ) * $per_page;

		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = "SELECT * FROM {$table} {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		// phpcs:enable

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		$results = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Count enquiries matching the args (for pagination).
	 *
	 * @param array<string,mixed> $args Query args.
	 * @return int
	 */
	public function count( array $args = array() ): int {
		global $wpdb;
		$table = Schema::enquiries_table();

		[ $where, $params ] = $this->build_where( $args );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = "SELECT COUNT(*) FROM {$table} {$where}";
		// phpcs:enable

		if ( $params ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Update an enquiry's status.
	 *
	 * @param int    $id     Enquiry ID.
	 * @param string $status New status.
	 * @return bool
	 */
	public function update_status( int $id, string $status ): bool {
		global $wpdb;

		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$updated = $wpdb->update(
			Schema::enquiries_table(),
			array( 'status' => $status ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Delete an enquiry.
	 *
	 * @param int $id Enquiry ID.
	 * @return bool
	 */
	public function delete( int $id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$deleted = $wpdb->delete( Schema::enquiries_table(), array( 'id' => $id ), array( '%d' ) );

		return (bool) $deleted;
	}

	/**
	 * Bulk delete enquiries.
	 *
	 * @param int[] $ids Enquiry IDs.
	 * @return int Number of rows deleted.
	 */
	public function delete_many( array $ids ): int {
		global $wpdb;
		$table = Schema::enquiries_table();

		$ids = array_filter( array_map( 'absint', $ids ) );
		if ( empty( $ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = "DELETE FROM {$table} WHERE id IN ({$placeholders})";
		// phpcs:enable

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->query( $wpdb->prepare( $sql, $ids ) );
	}

	/**
	 * Fetch all enquiries (for CSV export) matching args, no pagination.
	 *
	 * @param array<string,mixed> $args Query args.
	 * @return object[]
	 */
	public function all_for_export( array $args = array() ): array {
		global $wpdb;
		$table = Schema::enquiries_table();

		[ $where, $params ] = $this->build_where( $args );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = "SELECT * FROM {$table} {$where} ORDER BY created_at DESC";
		// phpcs:enable

		if ( $params ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			$results = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			$results = $wpdb->get_results( $sql );
		}

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Count enquiries grouped by status (dashboard widget).
	 *
	 * @return array<string,int>
	 */
	public function status_counts(): array {
		global $wpdb;
		$table = Schema::enquiries_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM {$table} GROUP BY status", ARRAY_A );

		$counts = array_fill_keys( self::STATUSES, 0 );
		foreach ( (array) $rows as $row ) {
			$counts[ $row['status'] ] = (int) $row['total'];
		}
		$counts['all'] = array_sum( $counts );

		return $counts;
	}

	/**
	 * Build a WHERE clause + bound params from query args.
	 *
	 * @param array<string,mixed> $args Query args.
	 * @return array{0:string,1:array<int,mixed>} [where, params]
	 */
	private function build_where( array $args ): array {
		$clauses = array();
		$params  = array();

		if ( ! empty( $args['search'] ) ) {
			$like      = '%' . $GLOBALS['wpdb']->esc_like( (string) $args['search'] ) . '%';
			$clauses[] = '( product_name LIKE %s OR sku LIKE %s OR customer_name LIKE %s OR mobile LIKE %s OR email LIKE %s )';
			array_push( $params, $like, $like, $like, $like, $like );
		}

		if ( ! empty( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ) {
			$clauses[] = 'status = %s';
			$params[]  = $args['status'];
		}

		$where = $clauses ? 'WHERE ' . implode( ' AND ', $clauses ) : '';

		return array( $where, $params );
	}
}
