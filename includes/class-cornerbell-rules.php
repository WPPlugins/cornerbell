<?php
/**
 * Display rules: which pages, which visitors.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides on the server whether the floating buttons belong on the current page.
 * Devices, delays and office hours are handled in the browser so page caches stay correct.
 */
class Cornerbell_Rules {

	/**
	 * Whether the current request matches one rule list.
	 *
	 * @param array $r Rule list (ids, types, terms, urls, special).
	 * @return bool
	 */
	public static function matches( $r ) {
		$id = self::current_id();
		if ( $id && in_array( $id, array_map( 'intval', (array) $r['ids'] ), true ) ) {
			return true;
		}
		if ( ! empty( $r['types'] ) && is_singular( (array) $r['types'] ) ) {
			return true;
		}
		if ( ! empty( $r['terms'] ) && self::term_match( array_map( 'intval', (array) $r['terms'] ) ) ) {
			return true;
		}
		if ( '' !== (string) $r['urls'] && self::url_match( (string) $r['urls'] ) ) {
			return true;
		}
		foreach ( (array) $r['special'] as $key ) {
			if ( self::special( $key ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a rule list has anything in it.
	 *
	 * @param array $r Rule list.
	 * @return bool
	 */
	public static function filled( $r ) {
		return ! empty( $r['ids'] ) || ! empty( $r['types'] ) || ! empty( $r['terms'] ) || '' !== (string) $r['urls'] || ! empty( $r['special'] );
	}

	/**
	 * Page rules and visitor rules together.
	 *
	 * @return bool
	 */
	public static function allowed() {
		$s     = Cornerbell_Options::get();
		$rules = $s['rules'];
		if ( empty( $rules['devices'] ) ) {
			return false;
		}
		if ( 'guests' === $rules['users'] && is_user_logged_in() ) {
			return false;
		}
		if ( 'members' === $rules['users'] ) {
			if ( ! is_user_logged_in() ) {
				return false;
			}
			if ( ! empty( $rules['roles'] ) ) {
				$user = wp_get_current_user();
				if ( ! array_intersect( (array) $user->roles, (array) $rules['roles'] ) ) {
					return false;
				}
			}
		}
		if ( self::filled( $rules['only'] ) && ! self::matches( $rules['only'] ) ) {
			return false;
		}
		if ( self::filled( $rules['never'] ) && self::matches( $rules['never'] ) ) {
			return false;
		}
		return true;
	}

	/**
	 * The ID of the page being viewed (the shop page counts too).
	 *
	 * @return int
	 */
	public static function current_id() {
		if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) ) {
			return (int) wc_get_page_id( 'shop' );
		}
		if ( is_singular() || is_front_page() || ( is_home() && ! is_front_page() ) ) {
			return (int) get_queried_object_id();
		}
		return 0;
	}

	/**
	 * Whether the page is one of the terms, or a post in one of them.
	 *
	 * @param int[] $terms Term IDs.
	 * @return bool
	 */
	private static function term_match( $terms ) {
		if ( is_category() || is_tag() || is_tax() ) {
			$obj = get_queried_object();
			if ( $obj && isset( $obj->term_id ) ) {
				if ( in_array( (int) $obj->term_id, $terms, true ) ) {
					return true;
				}
				// A sub-category counts as its parent.
				foreach ( get_ancestors( (int) $obj->term_id, $obj->taxonomy, 'taxonomy' ) as $parent ) {
					if ( in_array( (int) $parent, $terms, true ) ) {
						return true;
					}
				}
			}
			return false;
		}
		if ( ! is_singular() ) {
			return false;
		}
		$post_id = (int) get_queried_object_id();
		foreach ( $terms as $term_id ) {
			$term = get_term( $term_id );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			if ( has_term( $term_id, $term->taxonomy, $post_id ) ) {
				return true;
			}
			// Posts in a sub-category count too.
			$children = get_term_children( $term_id, $term->taxonomy );
			if ( is_array( $children ) && $children && has_term( $children, $term->taxonomy, $post_id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the page address contains one of the lines.
	 *
	 * @param string $lines One piece of address per line.
	 * @return bool
	 */
	public static function url_match( $lines ) {
		$here = Cornerbell_Links::current_url();
		$path = (string) wp_parse_url( $here, PHP_URL_PATH );
		foreach ( preg_split( '/\r\n|\r|\n/', $lines ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( false !== stripos( $here, $line ) || false !== stripos( $path, $line ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Special pages.
	 *
	 * @param string $key Which.
	 * @return bool
	 */
	private static function special( $key ) {
		$woo = function_exists( 'is_woocommerce' );
		switch ( $key ) {
			case 'front':
				return is_front_page();
			case 'blog':
				return is_home() || is_singular( 'post' );
			case 'archive':
				return is_archive();
			case 'search':
				return is_search();
			case '404':
				return is_404();
			case 'shop':
				return $woo && ( is_shop() || is_product_taxonomy() );
			case 'product':
				return $woo && is_product();
			case 'cart':
				return $woo && is_cart();
			case 'checkout':
				return $woo && is_checkout();
			case 'account':
				return $woo && is_account_page();
		}
		return false;
	}
}
