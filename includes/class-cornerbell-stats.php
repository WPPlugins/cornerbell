<?php
/**
 * Optional click counts, kept on the site (numbers only: date, button type, count).
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Counts clicks per day and button type when the owner turns it on. Nothing about the visitor is stored.
 */
class Cornerbell_Stats {

	const OPTION = 'cornerbell_clicks';

	const KEEP_DAYS = 90;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * POST /cornerbell/v1/click?ch=whatsapp
	 */
	public static function routes() {
		register_rest_route(
			'cornerbell/v1',
			'/click',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'click' ),
				// Anyone who sees a button may count a click; only a known button type is stored, as a number.
				'permission_callback' => '__return_true',
				'args'                => array(
					'ch' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array_merge( Cornerbell_Options::CHANNEL_TYPES, array( 'order', 'cart' ) ),
					),
				),
			)
		);
	}

	/**
	 * Count one click.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function click( $request ) {
		$s = Cornerbell_Options::get();
		if ( empty( $s['counts'] ) ) {
			return new WP_REST_Response( array( 'counted' => false ), 200 );
		}
		$ch = (string) $request->get_param( 'ch' );
		// Clicks can arrive together. Each one reads the counts, adds one and saves, so without a lock two
		// clicks at the same moment would both save "old + 1" and one would be lost.
		$locked = self::lock();
		self::add( $ch );
		if ( $locked ) {
			self::unlock();
		}
		return new WP_REST_Response( array( 'counted' => true ), 200 );
	}

	/**
	 * Add one click for a button type to today's counts and drop days older than 90 days.
	 *
	 * @param string $ch Button type.
	 */
	private static function add( $ch ) {
		// Read the saved counts, not a copy this request (or an object cache) may already hold.
		wp_cache_delete( self::OPTION, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$today = wp_date( 'Y-m-d' );
		$data  = self::all();
		if ( ! isset( $data[ $today ] ) || ! is_array( $data[ $today ] ) ) {
			$data[ $today ] = array();
		}
		$data[ $today ][ $ch ] = ( isset( $data[ $today ][ $ch ] ) ? (int) $data[ $today ][ $ch ] : 0 ) + 1;
		// Keep 90 days.
		ksort( $data );
		$cut = wp_date( 'Y-m-d', time() - self::KEEP_DAYS * DAY_IN_SECONDS );
		foreach ( array_keys( $data ) as $day ) {
			if ( $day < $cut ) {
				unset( $data[ $day ] );
			}
		}
		update_option( self::OPTION, $data, false );
	}

	/**
	 * Name of the database lock for this site.
	 *
	 * @return string
	 */
	private static function lock_name() {
		global $wpdb;
		return 'cornerbell_' . md5( DB_NAME . '|' . $wpdb->prefix );
	}

	/**
	 * Wait up to two seconds for the click lock (a named database lock, held for a few milliseconds).
	 * Databases without named locks answer with an error: the click is then counted without one.
	 *
	 * @return bool True when the lock is held.
	 */
	private static function lock() {
		global $wpdb;
		$hide = $wpdb->suppress_errors( true );
		$got  = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', self::lock_name(), 2 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->suppress_errors( $hide );
		return null !== $got && 1 === (int) $got;
	}

	/**
	 * Let go of the click lock.
	 */
	private static function unlock() {
		global $wpdb;
		$hide = $wpdb->suppress_errors( true );
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->suppress_errors( $hide );
	}

	/**
	 * All stored counts.
	 *
	 * @return array date => type => count.
	 */
	public static function all() {
		$data = get_option( self::OPTION, array() );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Totals per type for the last days.
	 *
	 * @param int $days Days back, today included.
	 * @return array type => count.
	 */
	public static function totals( $days ) {
		$cut = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$out = array();
		foreach ( self::all() as $day => $row ) {
			if ( $day < $cut || ! is_array( $row ) ) {
				continue;
			}
			foreach ( $row as $type => $n ) {
				$out[ $type ] = ( isset( $out[ $type ] ) ? $out[ $type ] : 0 ) + (int) $n;
			}
		}
		arsort( $out );
		return $out;
	}

	/**
	 * Clicks per day for the last days (all types).
	 *
	 * @param int $days Days.
	 * @return array date => count.
	 */
	public static function daily( $days ) {
		$all = self::all();
		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$day         = wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$out[ $day ] = isset( $all[ $day ] ) && is_array( $all[ $day ] ) ? array_sum( array_map( 'intval', $all[ $day ] ) ) : 0;
		}
		return $out;
	}
}
