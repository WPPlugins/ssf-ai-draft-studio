<?php
/**
 * Main plugin orchestrator.
 *
 * @package SsfAiDraftStudio
 */

namespace SsfAiDraftStudio\Core;

use SsfAiDraftStudio\Admin\SettingsPage;
use SsfAiDraftStudio\Frontend\Shortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {

	/**
	 * Boot all plugin modules.
	 *
	 * @return void
	 */
	public function run() {
		add_filter( 'plugin_action_links_' . plugin_basename( SSFAIDS_PLUGIN_FILE ), array( $this, 'add_plugin_action_links' ) );

		$admin = new SettingsPage();
		$admin->register_hooks();

		$frontend = new Shortcode();
		$frontend->register_hooks();
	}

	/**
	 * Add quick action links on the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_plugin_action_links( array $links ) {
		$studio_link   = '<a href="' . esc_url( admin_url( 'admin.php?page=ssf-ai-draft-studio' ) ) . '">' . esc_html__( 'Open Studio', 'ssf-ai-draft-studio' ) . '</a>';
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=ssf-ai-draft-studio-settings' ) ) . '">' . esc_html__( 'Settings', 'ssf-ai-draft-studio' ) . '</a>';

		array_unshift( $links, $studio_link, $settings_link );
		return $links;
	}
}