<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package SsfAiDraftStudio
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$ssfaids_settings = get_option( 'ssfaids_plugin_settings', array() );
$ssfaids_keep     = is_array( $ssfaids_settings ) && ! empty( $ssfaids_settings['keep_data_on_uninstall'] );

delete_transient( 'ssfaids_studio_health_check' );
delete_transient( 'ssf_ads_studio_health_check' );

if ( ! $ssfaids_keep ) {
	delete_option( 'ssfaids_plugin_settings' );
	delete_option( 'ssfaids_generation_history' );
	delete_option( 'ssf_ads_plugin_settings' );
	delete_option( 'ssf_ads_generation_history' );
}