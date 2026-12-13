<?php
/**
 * Plugin deactivator.
 *
 * @package SsfAiDraftStudio
 */

namespace SsfAiDraftStudio\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Deactivator {

	/**
	 * Cleanup transient caches on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		delete_transient( 'ssfaids_studio_health_check' );
	}
}