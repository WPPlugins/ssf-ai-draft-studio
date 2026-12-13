<?php
/**
 * Admin Studio Workspace view (Free Core).
 *
 * @package SsfAiDraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ssfaids_active_provider = isset( $settings['provider'] ) ? sanitize_key( $settings['provider'] ) : 'demo';
$ssfaids_provider_labels = array(
	'demo'   => __( 'Studio Preview Mode', 'ssf-ai-draft-studio' ),
	'openai' => __( 'OpenAI Live API', 'ssf-ai-draft-studio' ),
	'gemini' => __( 'Google Gemini Live API', 'ssf-ai-draft-studio' ),
);
$ssfaids_active_label = $ssfaids_provider_labels[ $ssfaids_active_provider ] ?? $ssfaids_provider_labels['demo'];
?>
<div class="wrap ssf-ads-studio-shell ssfaids-studio-shell ssf-ads-theme--light ssfaids-theme--light" data-ssfaids-theme="light">
	<div class="ssf-ads-topbar">
		<div class="ssf-ads-brand">
			<span class="ssf-ads-badge"><?php echo esc_html( $ssfaids_active_label ); ?></span>
			<h1><?php esc_html_e( 'AI Content Studio', 'ssf-ai-draft-studio' ); ?></h1>
			<p><?php esc_html_e( 'Generate articles and outlines with OpenAI, Google Gemini, or Studio Preview Mode, edit inline, and save drafts.', 'ssf-ai-draft-studio' ); ?></p>
		</div>
		<div class="ssf-ads-topbar-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ssf-ai-draft-studio-settings' ) ); ?>" class="ssf-ads-btn ssf-ads-btn--secondary">
				<?php esc_html_e( 'API & UI Settings', 'ssf-ai-draft-studio' ); ?>
			</a>
		</div>
	</div>

	<div class="ssf-ads-grid">
		<section class="ssf-ads-card ssf-ads-card--controls ssfaids-card--controls" aria-label="<?php esc_attr_e( 'Prompt Controls', 'ssf-ai-draft-studio' ); ?>">
			<form class="ssfaids-generator-form">
				<div class="ssf-ads-field">
					<label class="ssf-ads-label"><?php esc_html_e( 'Content Mode', 'ssf-ai-draft-studio' ); ?></label>
					<div class="ssf-ads-pills" role="group" aria-label="<?php esc_attr_e( 'Content Mode', 'ssf-ai-draft-studio' ); ?>">
						<button type="button" class="ssf-ads-pill ssfaids-pill is-active" data-mode="blog_post"><?php esc_html_e( 'Blog Article', 'ssf-ai-draft-studio' ); ?></button>
						<button type="button" class="ssf-ads-pill ssfaids-pill" data-mode="outline"><?php esc_html_e( 'Outline', 'ssf-ai-draft-studio' ); ?></button>
					</div>
					<input type="hidden" name="mode" value="blog_post" />
				</div>

				<div class="ssf-ads-field">
					<label class="ssf-ads-label"><?php esc_html_e( 'Standard Prompt Presets', 'ssf-ai-draft-studio' ); ?></label>
					<div class="ssf-ads-presets">
						<button type="button" class="ssf-ads-preset-chip ssfaids-preset-chip" data-mode="blog_post" data-tone="Educational" data-length="long" data-prompt="<?php esc_attr_e( 'Complete step-by-step guide to improving Core Web Vitals on modern WordPress sites', 'ssf-ai-draft-studio' ); ?>">
							<?php esc_html_e( 'How-To Guide', 'ssf-ai-draft-studio' ); ?>
						</button>
						<button type="button" class="ssf-ads-preset-chip ssfaids-preset-chip" data-mode="outline" data-tone="Professional" data-length="medium" data-prompt="<?php esc_attr_e( 'Structured editorial outline for launching a fast WordPress website in 2026', 'ssf-ai-draft-studio' ); ?>">
							<?php esc_html_e( 'Article Outline', 'ssf-ai-draft-studio' ); ?>
						</button>
					</div>
				</div>

				<div class="ssf-ads-field">
					<label for="ssfaids-admin-topic" class="ssf-ads-label"><?php esc_html_e( 'Topic or Prompt Brief', 'ssf-ai-draft-studio' ); ?></label>
					<textarea id="ssfaids-admin-topic" name="topic" rows="4" class="ssf-ads-textarea" placeholder="<?php esc_attr_e( 'e.g., Practical guide to structuring helpful WordPress blog posts', 'ssf-ai-draft-studio' ); ?>"></textarea>
				</div>

				<div class="ssf-ads-row-2">
					<div class="ssf-ads-field">
						<label for="ssfaids-admin-tone" class="ssf-ads-label"><?php esc_html_e( 'Tone', 'ssf-ai-draft-studio' ); ?></label>
						<select id="ssfaids-admin-tone" name="tone" class="ssf-ads-select">
							<?php
							$ssfaids_tones = array( 'Professional', 'Friendly', 'Bold & Direct', 'Educational' );
							$ssfaids_def_t = isset( $settings['default_tone'] ) ? $settings['default_tone'] : 'Professional';
							foreach ( $ssfaids_tones as $ssfaids_tone_opt ) :
								?>
								<option value="<?php echo esc_attr( $ssfaids_tone_opt ); ?>" <?php selected( $ssfaids_def_t, $ssfaids_tone_opt ); ?>>
									<?php echo esc_html( $ssfaids_tone_opt ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ssf-ads-field">
						<label for="ssfaids-admin-length" class="ssf-ads-label"><?php esc_html_e( 'Length', 'ssf-ai-draft-studio' ); ?></label>
						<select id="ssfaids-admin-length" name="length" class="ssf-ads-select">
							<option value="short"><?php esc_html_e( 'Short', 'ssf-ai-draft-studio' ); ?></option>
							<option value="medium" selected="selected"><?php esc_html_e( 'Medium', 'ssf-ai-draft-studio' ); ?></option>
							<option value="long"><?php esc_html_e( 'Long', 'ssf-ai-draft-studio' ); ?></option>
						</select>
					</div>
				</div>

				<div class="ssf-ads-field">
					<label for="ssfaids-admin-language" class="ssf-ads-label"><?php esc_html_e( 'Language', 'ssf-ai-draft-studio' ); ?></label>
					<input type="text" id="ssfaids-admin-language" name="language" class="ssf-ads-input" value="<?php echo esc_attr( isset( $settings['default_language'] ) ? $settings['default_language'] : 'English' ); ?>" />
				</div>

				<div class="ssf-ads-actions-row">
					<button type="submit" class="ssf-ads-btn ssf-ads-btn--primary ssfaids-generate-btn">
						<?php esc_html_e( 'Generate Draft', 'ssf-ai-draft-studio' ); ?>
					</button>
				</div>

				<div class="ssf-ads-status-msg ssfaids-status-msg" aria-live="polite"></div>
			</form>
		</section>

		<section class="ssf-ads-card ssf-ads-card--canvas ssfaids-card--canvas" aria-label="<?php esc_attr_e( 'Generated Output Canvas', 'ssf-ai-draft-studio' ); ?>">
			<div class="ssf-ads-canvas-header">
				<div>
					<h2><?php esc_html_e( 'Live Editable Output Canvas', 'ssf-ai-draft-studio' ); ?></h2>
					<span class="ssf-ads-meta-pill ssfaids-word-count"><?php esc_html_e( '0 words', 'ssf-ai-draft-studio' ); ?></span>
					<span class="ssf-ads-meta-pill ssfaids-edit-hint"><?php esc_html_e( 'Click text below to edit directly', 'ssf-ai-draft-studio' ); ?></span>
				</div>
				<div class="ssf-ads-canvas-tools">
					<select class="ssf-ads-select ssf-ads-select--compact ssfaids-post-type-select" aria-label="<?php esc_attr_e( 'Target Post Type', 'ssf-ai-draft-studio' ); ?>">
						<option value="post"><?php esc_html_e( 'Post', 'ssf-ai-draft-studio' ); ?></option>
						<option value="page"><?php esc_html_e( 'Page', 'ssf-ai-draft-studio' ); ?></option>
					</select>
					<button type="button" class="ssf-ads-btn ssf-ads-btn--primary ssfaids-save-draft-btn">
						<?php esc_html_e( 'Save Draft', 'ssf-ai-draft-studio' ); ?>
					</button>
					<button type="button" class="ssf-ads-btn ssf-ads-btn--ghost ssfaids-copy-btn">
						<?php esc_html_e( 'Copy HTML', 'ssf-ai-draft-studio' ); ?>
					</button>
					<button type="button" class="ssf-ads-btn ssf-ads-btn--ghost ssfaids-clear-btn">
						<?php esc_html_e( 'Clear', 'ssf-ai-draft-studio' ); ?>
					</button>
				</div>
			</div>

			<div class="ssf-ads-seo-box">
				<div class="ssf-ads-field ssf-ads-field--tight">
					<label for="ssfaids-seo-title" class="ssf-ads-label"><?php esc_html_e( 'Post Title', 'ssf-ai-draft-studio' ); ?></label>
					<input type="text" id="ssfaids-seo-title" class="ssf-ads-input ssfaids-seo-title-input" placeholder="<?php esc_attr_e( 'Generated headline appears here (editable before saving)...', 'ssf-ai-draft-studio' ); ?>" />
				</div>
				<div class="ssf-ads-field ssf-ads-field--tight">
					<label for="ssfaids-seo-meta" class="ssf-ads-label"><?php esc_html_e( 'Summary / Excerpt', 'ssf-ai-draft-studio' ); ?></label>
					<textarea id="ssfaids-seo-meta" rows="2" class="ssf-ads-textarea ssfaids-seo-meta-input" placeholder="<?php esc_attr_e( 'Generated summary saved to the WordPress post excerpt...', 'ssf-ai-draft-studio' ); ?>"></textarea>
				</div>
			</div>

			<div class="ssf-ads-canvas-body ssfaids-canvas-body" contenteditable="true" data-has-content="0">
				<div class="ssf-ads-empty-state">
					<p><?php esc_html_e( 'Enter a topic on the left or choose a preset, then click Generate Draft.', 'ssf-ai-draft-studio' ); ?></p>
				</div>
			</div>
			<div class="ssf-ads-draft-notice ssfaids-draft-notice" aria-live="polite"></div>
		</section>
	</div>
</div>