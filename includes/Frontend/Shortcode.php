<?php
/**
 * Frontend [ssf_ai_draft_studio] shortcode & studio UI.
 *
 * @package SsfAiDraftStudio
 */

namespace SsfAiDraftStudio\Frontend;

use SsfAiDraftStudio\AI\AiClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Shortcode {

	/**
	 * Register shortcode and AJAX handlers.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_shortcode( 'ssf_ai_draft_studio', array( $this, 'render_shortcode' ) );
		add_action( 'wp_ajax_ssfaids_frontend_generate', array( $this, 'handle_frontend_generate' ) );
		add_action( 'wp_ajax_nopriv_ssfaids_frontend_generate', array( $this, 'handle_frontend_generate' ) );
	}

	/**
	 * Render the frontend studio UI.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts = array() ) {
		$settings = get_option( SSFAIDS_OPTION_KEY, array() );

		if ( empty( $settings['enable_frontend'] ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'theme' => 'light',
				'mode'  => 'blog_post',
			),
			$atts,
			'ssf_ai_draft_studio'
		);

		$mode = sanitize_key( $atts['mode'] );
		if ( ! in_array( $mode, array( 'blog_post', 'outline' ), true ) ) {
			$mode = 'blog_post';
		}

		wp_enqueue_style(
			'ssfaids-studio-ui',
			SSFAIDS_PLUGIN_URL . 'assets/css/studio-ui.css',
			array(),
			SSFAIDS_VERSION
		);

		$accent_color = '#6366f1';

		wp_enqueue_script(
			'ssfaids-studio-ui',
			SSFAIDS_PLUGIN_URL . 'assets/js/studio-ui.js',
			array(),
			SSFAIDS_VERSION,
			true
		);

		wp_localize_script(
			'ssfaids-studio-ui',
			'ssfaidsStudioData',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'ssfaids_frontend_nonce' ),
				'context'     => 'frontend',
				'accentColor' => $accent_color ? $accent_color : '#6366f1',
				'i18n'        => array(
					'generating'    => esc_html__( 'Crafting your draft...', 'ssf-ai-draft-studio' ),
					'truncatedWarn' => esc_html__( 'Output reached the maximum token limit.', 'ssf-ai-draft-studio' ),
					'copied'        => esc_html__( 'Copied to clipboard!', 'ssf-ai-draft-studio' ),
					'cleared'       => esc_html__( 'Your generated draft will appear here.', 'ssf-ai-draft-studio' ),
					'error'         => esc_html__( 'Could not generate content. Please check your prompt.', 'ssf-ai-draft-studio' ),
				),
			)
		);

		ob_start();
		include SSFAIDS_PLUGIN_DIR . 'templates/frontend-studio.php';
		return (string) ob_get_clean();
	}

	/**
	 * Handle frontend AJAX generation request.
	 *
	 * @return void
	 */
	public function handle_frontend_generate() {
		check_ajax_referer( 'ssfaids_frontend_nonce', 'nonce' );

		$settings = get_option( SSFAIDS_OPTION_KEY, array() );
		if ( empty( $settings['enable_frontend'] ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Frontend generator is currently disabled.', 'ssf-ai-draft-studio' ) ),
				403
			);
		}

		$ip_raw   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$rate_key = 'ssfaids_rate_' . md5( $ip_raw );
		$count    = (int) get_transient( $rate_key );
		if ( $count >= 15 ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Rate limit reached. Please wait a moment and try again.', 'ssf-ai-draft-studio' ) ),
				429
			);
		}
		set_transient( $rate_key, $count + 1, MINUTE_IN_SECONDS );

		$client = new AiClient();
		$result = $client->generate(
			array(
				'topic'    => isset( $_POST['topic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['topic'] ) ) : '',
				'mode'     => isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'blog_post',
				'tone'     => isset( $_POST['tone'] ) ? sanitize_text_field( wp_unslash( $_POST['tone'] ) ) : 'Professional',
				'language' => isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : 'English',
				'length'   => isset( $_POST['length'] ) ? sanitize_key( wp_unslash( $_POST['length'] ) ) : 'medium',
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => esc_html( $result->get_error_message() ) ),
				400
			);
		}

		wp_send_json_success( $result );
	}
}