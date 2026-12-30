<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its
 * settings and data, unless "Keep data when the plugin is deleted" is ticked
 * in its settings. On multisite every site is cleaned up.
 *
 * This removes the resume entered in the plugin.
 *
 * @package WP_Resume_Builder
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function wp_resume_builder_uninstall_site() {
	global $wpdb;

	if ( 'yes' === get_option( 'wp_resume_builder_keep_data' ) ) {
		return;
	}

	delete_option( 'wp_resume_builder_options' );

	delete_option( 'wp_resume_builder_keep_data' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $wp_resume_builder_site_id ) {
		switch_to_blog( $wp_resume_builder_site_id );
		wp_resume_builder_uninstall_site();
		restore_current_blog();
	}
} else {
	wp_resume_builder_uninstall_site();
}
