<?php
/**
 * Clean up when the plugin is deleted, unless the owner chose to keep the settings.
 *
 * @package Cornerbell
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove this site's Cornerbell data.
 */
function cornerbell_uninstall_site() {
	$settings = get_option( 'cornerbell_settings', array() );
	if ( is_array( $settings ) && isset( $settings['uninstall'] ) && ! $settings['uninstall'] ) {
		return;
	}
	delete_option( 'cornerbell_settings' );
	delete_option( 'cornerbell_clicks' );
	delete_post_meta_by_key( '_cornerbell_order' );
	delete_post_meta_by_key( '_cornerbell_order_label' );
	delete_post_meta_by_key( '_cornerbell_hide' );
	delete_post_meta_by_key( '_cornerbell_wa_number' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $cornerbell_site_id ) {
		switch_to_blog( $cornerbell_site_id );
		cornerbell_uninstall_site();
		restore_current_blog();
	}
} else {
	cornerbell_uninstall_site();
}
