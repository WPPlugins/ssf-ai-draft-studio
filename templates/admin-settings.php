<?php
/**
 * Admin API & UI Settings view (Free Core).
 *
 * @package SsfAiDraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ssfaids_provider         = isset( $settings['provider'] ) ? $settings['provider'] : 'demo';
$ssfaids_has_key          = ! empty( $settings['api_key'] );
$ssfaids_model            = isset( $settings['model'] ) ? $settings['model'] : 'gpt-4o-mini';
$ssfaids_gemini_model     = isset( $settings['gemini_model'] ) ? $settings['gemini_model'] : 'gemini-3.5-flash-lite';
$ssfaids_default_tone     = isset( $settings['default_tone'] ) ? $settings['default_tone'] : 'Professional';
$ssfaids_default_language = isset( $settings['default_language'] ) ? $settings['default_language'] : 'English';
$ssfaids_max_tokens       = isset( $settings['max_tokens'] ) ? absint( $settings['max_tokens'] ) : 2048;
$ssfaids_temperature      = isset( $settings['temperature'] ) ? (float) $settings['temperature'] : 0.7;
$ssfaids_enable_frontend  = ! empty( $settings['enable_frontend'] );
?>
<div class="wrap ssf-ads-studio-shell ssfaids-studio-shell ssf-ads-theme--light ssfaids-theme--light">
	<div class="ssf-ads-topbar">
		<div class="ssf-ads-brand">
			<span class="ssf-ads-badge"><?php esc_html_e( 'Configuration', 'ssf-ai-draft-studio' ); ?></span>
			<h1><?php esc_html_e( 'SSF AI Draft Studio Settings', 'ssf-ai-draft-studio' ); ?></h1>
			<p><?php esc_html_e( 'Connect OpenAI or Google Gemini, adjust model defaults, and manage the frontend shortcode.', 'ssf-ai-draft-studio' ); ?></p>
		</div>
		<div class="ssf-ads-topbar-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ssf-ai-draft-studio' ) ); ?>" class="ssf-ads-btn ssf-ads-btn--secondary">
				<?php esc_html_e( 'Back to Studio', 'ssf-ai-draft-studio' ); ?>
			</a>
		</div>
	</div>

	<form method="post" action="options.php" class="ssf-ads-card ssf-ads-settings-form">
		<?php settings_fields( 'ssfaids_settings_group' ); ?>

		<div class="ssf-ads-field">
			<label for="ssfaids-provider" class="ssf-ads-label"><?php esc_html_e( 'AI Provider', 'ssf-ai-draft-studio' ); ?></label>
			<select id="ssfaids-provider" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[provider]" class="ssf-ads-select">
				<option value="demo" <?php selected( $ssfaids_provider, 'demo' ); ?>><?php esc_html_e( 'Studio Preview Mode (No API Key Required)', 'ssf-ai-draft-studio' ); ?></option>
				<option value="openai" <?php selected( $ssfaids_provider, 'openai' ); ?>><?php esc_html_e( 'OpenAI (Chat Completions API)', 'ssf-ai-draft-studio' ); ?></option>
				<option value="gemini" <?php selected( $ssfaids_provider, 'gemini' ); ?>><?php esc_html_e( 'Google Gemini (Generative Language API)', 'ssf-ai-draft-studio' ); ?></option>
			</select>
		</div>

		<div class="ssf-ads-field">
			<label for="ssfaids-api-key" class="ssf-ads-label"><?php esc_html_e( 'API Key (OpenAI or Google Gemini)', 'ssf-ai-draft-studio' ); ?></label>
			<input type="password" id="ssfaids-api-key" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[api_key]" class="ssf-ads-input" value="" placeholder="<?php echo esc_attr( $ssfaids_has_key ? __( 'Saved (leave blank to keep existing key)', 'ssf-ai-draft-studio' ) : __( 'Paste OpenAI or Gemini API key...', 'ssf-ai-draft-studio' ) ); ?>" autocomplete="off" />
			<?php if ( $ssfaids_has_key ) : ?>
				<label class="ssf-ads-checkbox-inline">
					<input type="checkbox" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[clear_api_key]" value="1" />
					<?php esc_html_e( 'Remove saved API key', 'ssf-ai-draft-studio' ); ?>
				</label>
			<?php endif; ?>
		</div>

		<div class="ssf-ads-row-2">
			<div class="ssf-ads-field">
				<label for="ssfaids-model" class="ssf-ads-label"><?php esc_html_e( 'OpenAI Model', 'ssf-ai-draft-studio' ); ?></label>
				<input type="text" id="ssfaids-model" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[model]" class="ssf-ads-input" value="<?php echo esc_attr( $ssfaids_model ); ?>" />
			</div>
			<div class="ssf-ads-field">
				<label for="ssfaids-gemini-model" class="ssf-ads-label"><?php esc_html_e( 'Google Gemini Model', 'ssf-ai-draft-studio' ); ?></label>
				<input type="text" id="ssfaids-gemini-model" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[gemini_model]" class="ssf-ads-input" value="<?php echo esc_attr( $ssfaids_gemini_model ); ?>" />
			</div>
		</div>

		<div class="ssf-ads-row-2">
			<div class="ssf-ads-field">
				<label for="ssfaids-def-tone" class="ssf-ads-label"><?php esc_html_e( 'Default Tone', 'ssf-ai-draft-studio' ); ?></label>
				<input type="text" id="ssfaids-def-tone" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[default_tone]" class="ssf-ads-input" value="<?php echo esc_attr( $ssfaids_default_tone ); ?>" />
			</div>
			<div class="ssf-ads-field">
				<label for="ssfaids-def-lang" class="ssf-ads-label"><?php esc_html_e( 'Default Language', 'ssf-ai-draft-studio' ); ?></label>
				<input type="text" id="ssfaids-def-lang" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[default_language]" class="ssf-ads-input" value="<?php echo esc_attr( $ssfaids_default_language ); ?>" />
			</div>
		</div>

		<div class="ssf-ads-row-2">
			<div class="ssf-ads-field">
				<label for="ssfaids-max-tokens" class="ssf-ads-label"><?php esc_html_e( 'Max Output Tokens (300 - 16384)', 'ssf-ai-draft-studio' ); ?></label>
				<input type="number" id="ssfaids-max-tokens" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[max_tokens]" class="ssf-ads-input" min="300" max="16384" value="<?php echo esc_attr( $ssfaids_max_tokens ); ?>" />
			</div>
			<div class="ssf-ads-field">
				<label for="ssfaids-temperature" class="ssf-ads-label"><?php esc_html_e( 'Creativity / Temperature (0.0 - 1.5)', 'ssf-ai-draft-studio' ); ?></label>
				<input type="number" id="ssfaids-temperature" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[temperature]" class="ssf-ads-input" step="0.1" min="0" max="1.5" value="<?php echo esc_attr( $ssfaids_temperature ); ?>" />
			</div>
		</div>

		<div class="ssf-ads-field">
			<label class="ssf-ads-checkbox-inline">
				<input type="checkbox" name="<?php echo esc_attr( SSFAIDS_OPTION_KEY ); ?>[enable_frontend]" value="1" <?php checked( $ssfaids_enable_frontend ); ?> />
				<?php esc_html_e( 'Enable [ssf_ai_draft_studio] frontend shortcode', 'ssf-ai-draft-studio' ); ?>
			</label>
		</div>

		<div class="ssf-ads-actions-row">
			<button type="submit" class="ssf-ads-btn ssf-ads-btn--primary">
				<?php esc_html_e( 'Save Settings', 'ssf-ai-draft-studio' ); ?>
			</button>
			<button type="button" class="ssf-ads-btn ssf-ads-btn--secondary ssfaids-test-conn-btn">
				<?php esc_html_e( 'Test Saved Connection', 'ssf-ai-draft-studio' ); ?>
			</button>
		</div>
		<div class="ssf-ads-status-msg ssfaids-status-msg" aria-live="polite"></div>
	</form>
</div>