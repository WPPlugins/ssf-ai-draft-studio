<?php
/**
 * Plugin Name:       SSF AI Draft Studio
 * Description:       Generate articles and outlines with OpenAI, Google Gemini, or Studio Preview Mode, edit inline, and save WordPress drafts.
 * Version:           1.2.4
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            SmartSoftFirm
 * Author URI:        https://profiles.wordpress.org/smartsoftfirm/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ssf-ai-draft-studio
 * Domain Path:       /languages
 *
 * @package SsfAiDraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSFAIDS_VERSION', '1.2.4' );
define( 'SSFAIDS_PLUGIN_FILE', __FILE__ );
define( 'SSFAIDS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SSFAIDS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SSFAIDS_OPTION_KEY', 'ssfaids_plugin_settings' );
define( 'SSFAIDS_HISTORY_OPTION', 'ssfaids_generation_history' );

require_once SSFAIDS_PLUGIN_DIR . 'includes/Core/Activator.php';
require_once SSFAIDS_PLUGIN_DIR . 'includes/Core/Deactivator.php';
require_once SSFAIDS_PLUGIN_DIR . 'includes/AI/AiClient.php';
require_once SSFAIDS_PLUGIN_DIR . 'includes/Admin/SettingsPage.php';
require_once SSFAIDS_PLUGIN_DIR . 'includes/Frontend/Shortcode.php';
require_once SSFAIDS_PLUGIN_DIR . 'includes/Core/Plugin.php';

register_activation_hook( __FILE__, array( 'SsfAiDraftStudio\Core\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SsfAiDraftStudio\Core\Deactivator', 'deactivate' ) );

/**
 * Initialize SSF AI Draft Studio.
 *
 * @return void
 */
function ssfaids_run_plugin() {
	$plugin = new SsfAiDraftStudio\Core\Plugin();
	$plugin->run();
}
add_action( 'plugins_loaded', 'ssfaids_run_plugin' );