<?php
/**
 * Admin Studio & Settings Page.
 *
 * @package SsfAiDraftStudio
 */

namespace SsfAiDraftStudio\Admin;

use SsfAiDraftStudio\AI\AiClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SettingsPage {

	/**
	 * Hook suffix for the top-level Studio Workspace screen.
	 *
	 * @var string
	 */
	private $studio_hook = '';

	/**
	 * Hook suffix for the API & UI Settings submenu screen.
	 *
	 * @var string
	 */
	private $settings_hook = '';

	/**
	 * Register admin menus, settings, and AJAX handlers.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_ssfaids_generate_content', array( $this, 'handle_ajax_generate' ) );
		add_action( 'wp_ajax_ssfaids_save_draft_post', array( $this, 'handle_save_draft_post' ) );
		add_action( 'wp_ajax_ssfaids_test_connection', array( $this, 'handle_test_connection' ) );
	}

	/**
	 * Add top-level SSF AI Draft Studio page and Settings submenu.
	 *
	 * @return void
	 */
	public function add_menu_pages() {
		$this->studio_hook = (string) add_menu_page(
			esc_html__( 'SSF AI Draft Studio', 'ssf-ai-draft-studio' ),
			esc_html__( 'SSF AI Draft Studio', 'ssf-ai-draft-studio' ),
			'edit_posts',
			'ssf-ai-draft-studio',
			array( $this, 'render_studio_page' ),
			'dashicons-superhero-alt',
			26
		);

		add_submenu_page(
			'ssf-ai-draft-studio',
			esc_html__( 'Studio Workspace', 'ssf-ai-draft-studio' ),
			esc_html__( 'Studio Workspace', 'ssf-ai-draft-studio' ),
			'edit_posts',
			'ssf-ai-draft-studio',
			array( $this, 'render_studio_page' )
		);

		$this->settings_hook = (string) add_submenu_page(
			'ssf-ai-draft-studio',
			esc_html__( 'API & UI Settings', 'ssf-ai-draft-studio' ),
			esc_html__( 'API & UI Settings', 'ssf-ai-draft-studio' ),
			'manage_options',
			'ssf-ai-draft-studio-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings group and sanitizer.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'ssfaids_settings_group',
			SSFAIDS_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize settings submitted from the settings page.
	 *
	 * @param mixed $input Raw option input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$current = get_option( SSFAIDS_OPTION_KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$allowed_providers = array( 'demo', 'openai', 'gemini' );
		$provider          = isset( $input['provider'] ) ? sanitize_key( wp_unslash( $input['provider'] ) ) : 'demo';
		if ( ! in_array( $provider, $allowed_providers, true ) ) {
			$provider = 'demo';
		}

		$api_key = isset( $input['api_key'] ) ? sanitize_text_field( wp_unslash( $input['api_key'] ) ) : '';
		if ( '' === $api_key && ! empty( $current['api_key'] ) && empty( $input['clear_api_key'] ) ) {
			$api_key = sanitize_text_field( (string) $current['api_key'] );
		}
		if ( ! empty( $input['clear_api_key'] ) ) {
			$api_key = '';
		}

		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API configuration/integration.
		$endpoint = isset( $input['endpoint_url'] ) ? esc_url_raw( wp_unslash( $input['endpoint_url'] ) ) : 'https://api.openai.com/v1/chat/completions';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API configuration/integration.
		if ( '' === $endpoint ) {
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API integration.
			$endpoint = 'https://api.openai.com/v1/chat/completions';
		}

		$model        = isset( $input['model'] ) ? sanitize_text_field( wp_unslash( $input['model'] ) ) : 'gpt-4o-mini';
		$gemini_model = isset( $input['gemini_model'] ) ? sanitize_text_field( wp_unslash( $input['gemini_model'] ) ) : 'gemini-3.5-flash-lite';

		$default_tone     = isset( $input['default_tone'] ) ? sanitize_text_field( wp_unslash( $input['default_tone'] ) ) : 'Professional';
		$default_language = isset( $input['default_language'] ) ? sanitize_text_field( wp_unslash( $input['default_language'] ) ) : 'English';
		$max_tokens       = isset( $input['max_tokens'] ) ? absint( $input['max_tokens'] ) : 2048;
		$max_tokens       = max( 300, min( 16384, $max_tokens ) );

		$temperature = isset( $input['temperature'] ) ? (float) wp_unslash( $input['temperature'] ) : 0.7;
		$temperature = max( 0.0, min( 1.5, round( $temperature, 2 ) ) );

		$enable_frontend        = ! empty( $input['enable_frontend'] ) ? 1 : 0;
		$frontend_logged_in     = ! empty( $input['frontend_logged_in'] ) ? 1 : 0;
		$keep_data_on_uninstall = ! empty( $input['keep_data_on_uninstall'] ) ? 1 : 0;

		$raw_color    = isset( $input['accent_color'] ) ? sanitize_hex_color( wp_unslash( $input['accent_color'] ) ) : '#6366f1';
		$accent_color = $raw_color ? $raw_color : '#6366f1';

		return array(
			'provider'               => $provider,
			'api_key'                => $api_key,
			'endpoint_url'           => $endpoint,
			'model'                  => '' !== $model ? $model : 'gpt-4o-mini',
			'gemini_model'           => '' !== $gemini_model ? $gemini_model : 'gemini-3.5-flash-lite',
			'default_tone'           => '' !== $default_tone ? $default_tone : 'Professional',
			'default_language'       => '' !== $default_language ? $default_language : 'English',
			'max_tokens'             => $max_tokens,
			'temperature'            => $temperature,
			'enable_frontend'        => $enable_frontend,
			'frontend_logged_in'     => $frontend_logged_in,
			'keep_data_on_uninstall' => $keep_data_on_uninstall,
			'accent_color'           => $accent_color,
		);
	}

	/**
	 * Enqueue admin CSS and JS on SSF AI Draft Studio screens.
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		$is_plugin_screen = (
			( '' !== $this->studio_hook && $hook === $this->studio_hook ) ||
			( '' !== $this->settings_hook && $hook === $this->settings_hook ) ||
			false !== strpos( (string) $hook, 'ssf-ai-draft-studio' )
		);

		if ( ! $is_plugin_screen ) {
			return;
		}

		$settings     = get_option( SSFAIDS_OPTION_KEY, array() );
		$raw_color    = ( is_array( $settings ) && ! empty( $settings['accent_color'] ) ) ? sanitize_hex_color( $settings['accent_color'] ) : '#6366f1';
		$accent_color = $raw_color ? $raw_color : '#6366f1';

		wp_enqueue_style(
			'ssfaids-studio-ui',
			SSFAIDS_PLUGIN_URL . 'assets/css/studio-ui.css',
			array(),
			SSFAIDS_VERSION
		);

		wp_add_inline_style(
			'ssfaids-studio-ui',
			':root { --ssfaids-accent: ' . esc_attr( $accent_color ) . '; }'
		);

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
				'nonce'       => wp_create_nonce( 'ssfaids_generate_nonce' ),
				'context'     => 'admin',
				'accentColor' => $accent_color,
				'i18n'        => array(
					'generating'      => esc_html__( 'Crafting your SEO-ready draft...', 'ssf-ai-draft-studio' ),
					'truncatedWarn'   => esc_html__( 'Draft reached the Max Output Tokens limit. Increase Max Output Tokens in API & UI Settings for longer articles.', 'ssf-ai-draft-studio' ),
					'savingDraft'     => esc_html__( 'Saving WordPress draft...', 'ssf-ai-draft-studio' ),
					'draftSaved'      => esc_html__( 'Draft saved:', 'ssf-ai-draft-studio' ),
					'editDraft'       => esc_html__( 'Edit Draft', 'ssf-ai-draft-studio' ),
					'nothingToSave'   => esc_html__( 'Generate or enter content before saving a draft.', 'ssf-ai-draft-studio' ),
					'copied'          => esc_html__( 'HTML copied to clipboard!', 'ssf-ai-draft-studio' ),
					'cleared'         => esc_html__( 'Enter a topic on the left or choose a preset, then click Generate Draft.', 'ssf-ai-draft-studio' ),
					'historyRestored' => esc_html__( 'Restored draft from Recent Generations.', 'ssf-ai-draft-studio' ),
					'testingConn'     => esc_html__( 'Testing API connection...', 'ssf-ai-draft-studio' ),
					'error'           => esc_html__( 'Could not complete request. Please check your inputs.', 'ssf-ai-draft-studio' ),
				),
			)
		);
	}

	/**
	 * Handle AJAX content generation from admin workspace.
	 *
	 * @return void
	 */
	public function handle_ajax_generate() {
		check_ajax_referer( 'ssfaids_generate_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'You do not have permission to generate content.', 'ssf-ai-draft-studio' ) ),
				403
			);
		}

		$topic    = isset( $_POST['topic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['topic'] ) ) : '';
		$mode     = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'blog_post';
		$tone     = isset( $_POST['tone'] ) ? sanitize_text_field( wp_unslash( $_POST['tone'] ) ) : 'Professional';
		$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : 'English';
		$length   = isset( $_POST['length'] ) ? sanitize_key( wp_unslash( $_POST['length'] ) ) : 'medium';

		$client = new AiClient();
		$result = $client->generate(
			array(
				'topic'    => $topic,
				'mode'     => $mode,
				'tone'     => $tone,
				'language' => $language,
				'length'   => $length,
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => esc_html( $result->get_error_message() ) ),
				400
			);
		}

		$this->record_history(
			$topic,
			$result['mode'],
			$result['word_count'],
			$result['provider'] ?? 'demo',
			$result['title'] ?? $topic,
			$result['meta_description'] ?? '',
			$result['content'] ?? ''
		);

		wp_send_json_success( $result );
	}

	/**
	 * Handle AJAX connection test from the Settings screen.
	 *
	 * @return void
	 */
	public function handle_test_connection() {
		check_ajax_referer( 'ssfaids_generate_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Permission denied.', 'ssf-ai-draft-studio' ) ),
				403
			);
		}

		$client = new AiClient();
		$result = $client->test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => esc_html( $result->get_error_message() ) ),
				400
			);
		}

		wp_send_json_success( $result );
	}

	/**
	 * Save generated HTML content directly as a WordPress draft post or page.
	 *
	 * @return void
	 */
	public function handle_save_draft_post() {
		check_ajax_referer( 'ssfaids_generate_nonce', 'nonce' );

		$raw_html = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		if ( '' === trim( wp_strip_all_tags( $raw_html ) ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'There is no generated content to save as a draft.', 'ssf-ai-draft-studio' ) ),
				400
			);
		}

		$allowed_types = array( 'post', 'page' );

		$post_type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : 'post';
		if ( ! in_array( $post_type, $allowed_types, true ) ) {
			$post_type = 'post';
		}

		$post_type_obj = get_post_type_object( $post_type );
		$required_cap  = ( $post_type_obj && isset( $post_type_obj->cap->edit_posts ) ) ? $post_type_obj->cap->edit_posts : 'edit_posts';
		if ( ! current_user_can( $required_cap ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'You do not have permission to create drafts for this post type.', 'ssf-ai-draft-studio' ) ),
				403
			);
		}

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		if ( '' === trim( $title ) ) {
			$first_line = strtok( wp_strip_all_tags( $raw_html ), "\n" );
			$title      = $first_line ? mb_substr( trim( (string) $first_line ), 0, 120 ) : esc_html__( 'AI Studio Draft', 'ssf-ai-draft-studio' );
		}

		$meta_description = isset( $_POST['meta_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['meta_description'] ) ) : '';

		$post_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => $raw_html,
				'post_excerpt' => $meta_description,
				'post_status'  => 'draft',
				'post_type'    => $post_type,
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $post_id ) || 0 === $post_id ) {
			$err_msg = is_wp_error( $post_id ) ? $post_id->get_error_message() : esc_html__( 'Failed to insert WordPress draft.', 'ssf-ai-draft-studio' );
			wp_send_json_error(
				array( 'message' => esc_html( $err_msg ) ),
				500
			);
		}

		update_post_meta( $post_id, '_ssfaids_generated_by_studio', 1 );

		$edit_url = get_edit_post_link( $post_id, 'raw' );

		wp_send_json_success(
			array(
				'post_id'   => absint( $post_id ),
				'post_type' => $post_type,
				'title'     => esc_html( get_the_title( $post_id ) ),
				'edit_url'  => esc_url_raw( (string) $edit_url ),
			)
		);
	}

	/**
	 * Store recent generation entries in options for clickable restoration.
	 *
	 * @param string $topic            Topic summary.
	 * @param string $mode             Generation mode.
	 * @param int    $word_count       Generated word count.
	 * @param string $provider         Provider slug.
	 * @param string $title            Generated SEO title.
	 * @param string $meta_description Generated meta description.
	 * @param string $content          Generated HTML body.
	 * @return void
	 */
	private function record_history( $topic, $mode, $word_count, $provider, $title, $meta_description, $content ) {
		$history = get_option( SSFAIDS_HISTORY_OPTION, array() );
		if ( ! is_array( $history ) ) {
			$history = array();
		}

		array_unshift(
			$history,
			array(
				'topic'            => mb_substr( $topic, 0, 100 ),
				'mode'             => sanitize_key( $mode ),
				'provider'         => sanitize_key( $provider ),
				'word_count'       => absint( $word_count ),
				'title'            => sanitize_text_field( $title ),
				'meta_description' => sanitize_text_field( $meta_description ),
				'content'          => wp_kses_post( $content ),
				'time'             => current_time( 'mysql' ),
			)
		);

		$history = array_slice( $history, 0, 10 );
		update_option( SSFAIDS_HISTORY_OPTION, $history, false );
	}

	/**
	 * Render Admin Studio Workspace template.
	 *
	 * @return void
	 */
	public function render_studio_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$settings = get_option( SSFAIDS_OPTION_KEY, array() );
		$history  = get_option( SSFAIDS_HISTORY_OPTION, array() );
		include SSFAIDS_PLUGIN_DIR . 'templates/admin-studio.php';
	}

	/**
	 * Render API & UI Settings template.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = get_option( SSFAIDS_OPTION_KEY, array() );
		include SSFAIDS_PLUGIN_DIR . 'templates/admin-settings.php';
	}
}