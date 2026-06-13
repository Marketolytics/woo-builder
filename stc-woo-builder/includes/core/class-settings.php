<?php
/**
 * Settings accessor.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around the stcwb_settings option.
 */
class Settings {

	/**
	 * Option key.
	 */
	public const OPTION = 'stcwb_settings';

	/**
	 * Cached settings.
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $cache = null;

	/**
	 * Get all settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			self::$cache = (array) get_option( self::OPTION, array() );
		}
		return self::$cache;
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get( string $key, $default = '' ) {
		$all = self::all();
		return array_key_exists( $key, $all ) && '' !== $all[ $key ] ? $all[ $key ] : $default;
	}

	/**
	 * Persist settings.
	 *
	 * @param array<string,mixed> $data Settings to save.
	 * @return void
	 */
	public static function save( array $data ): void {
		update_option( self::OPTION, $data, false );
		self::$cache = $data;
	}
}
