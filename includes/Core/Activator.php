<?php
/**
 * Plugin activator.
 *
 * @package SsfAiDraftStudio
 */

namespace SsfAiDraftStudio\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Activator {

	/**
	 * Set default options on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		$defaults = array(
			'provider'               => 'demo',
			'api_key'                => '',
			'model'                  => 'gpt-4o-mini',
			'gemini_model'           => 'gemini-3.5-flash-lite',
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API configuration/integration.
			'endpoint_url'           => 'https://api.openai.com/v1/chat/completions',
			'default_tone'           => 'Professional',
			'default_language'       => 'English',
			'max_tokens'             => 2048,
			'temperature'            => 0.7,
			'enable_frontend'        => 1,
			'frontend_logged_in'     => 0,
			'keep_data_on_uninstall' => 1,
			'accent_color'           => '#6366f1',
		);

		$existing = get_option( SSFAIDS_OPTION_KEY, false );
		if ( false === $existing ) {
			$legacy_settings = get_option( 'ssf_ads_plugin_settings', false );
			if ( false !== $legacy_settings ) {
				add_option( SSFAIDS_OPTION_KEY, wp_parse_args( $legacy_settings, $defaults ), '', false );
				delete_option( 'ssf_ads_plugin_settings' );
			} else {
				add_option( SSFAIDS_OPTION_KEY, $defaults, '', false );
			}
		} else {
			update_option( SSFAIDS_OPTION_KEY, wp_parse_args( $existing, $defaults ) );
		}

		if ( false === get_option( SSFAIDS_HISTORY_OPTION, false ) ) {
			$legacy_history = get_option( 'ssf_ads_generation_history', false );
			if ( false !== $legacy_history ) {
				add_option( SSFAIDS_HISTORY_OPTION, $legacy_history, '', false );
				delete_option( 'ssf_ads_generation_history' );
			} else {
				add_option( SSFAIDS_HISTORY_OPTION, array(), '', false );
			}
		}
	}
}