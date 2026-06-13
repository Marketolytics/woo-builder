<?php
/**
 * Database schema installer / migrator.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and migrates the plugin's custom tables.
 */
class Schema {

	/**
	 * Schema version (bump to trigger dbDelta migrations).
	 */
	public const DB_VERSION = '1.0.0';

	/**
	 * Option key storing the installed schema version.
	 */
	private const DB_VERSION_OPTION = 'stcwb_db_version';

	/**
	 * Get the enquiries table name (with prefix).
	 *
	 * @return string
	 */
	public static function enquiries_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'stc_enquiries';
	}

	/**
	 * Install or upgrade tables using dbDelta.
	 *
	 * @return void
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table           = self::enquiries_table();
		$charset_collate = $wpdb->get_charset_collate();

		// Note: dbDelta is picky about formatting — two spaces after PRIMARY KEY,
		// lowercase types, and one definition per line.
		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			product_name VARCHAR(255) NOT NULL DEFAULT '',
			sku VARCHAR(100) NOT NULL DEFAULT '',
			product_url VARCHAR(255) NOT NULL DEFAULT '',
			customer_name VARCHAR(190) NOT NULL DEFAULT '',
			mobile VARCHAR(40) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			message TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			ip_address VARCHAR(45) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Drop the plugin tables (used by uninstall).
	 *
	 * @return void
	 */
	public static function drop(): void {
		global $wpdb;
		$table = self::enquiries_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
		delete_option( self::DB_VERSION_OPTION );
	}
}
