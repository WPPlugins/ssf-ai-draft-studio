<?php
/**
 * Frontend [ssf_ai_draft_studio] view template (Free Core).
 *
 * @package SsfAiDraftStudio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ssfaids_initial_mode = isset( $mode ) ? sanitize_key( $mode ) : 'blog_post';
if ( ! in_array( $ssfaids_initial_mode, array( 'blog_post', 'outline' ), true ) ) {
	$ssfaids_initial_mode = 'blog_post';
}
?>
<div class="ssf-ads-studio-shell ssfaids-studio-shell ssfaids-frontend-widget ssf-ads-theme--light ssfaids-theme--light" data-ssfaids-theme="light">
	<div class="ssf-ads-topbar ssf-ads-topbar--compact">
		<div class="ssf-ads-brand">
			<span class="ssf-ads-badge"><?php esc_html_e( 'AI Studio', 'ssf-ai-draft-studio' ); ?></span>
			<h3><?php esc_html_e( 'Instant Content Studio', 'ssf-ai-draft-studio' ); ?></h3>
		</div>
	</div>

	<div class="ssf-ads-grid ssfaids-grid--compact">
		<form class="ssf-ads-card ssf-ads-card--controls ssfaids-card--controls ssfaids-generator-form">
			<div class="ssf-ads-field">
				<label class="ssf-ads-label"><?php esc_html_e( 'Format', 'ssf-ai-draft-studio' ); ?></label>
				<div class="ssf-ads-pills" role="group">
					<button type="button" class="ssf-ads-pill ssfaids-pill <?php echo 'blog_post' === $ssfaids_initial_mode ? 'is-active' : ''; ?>" data-mode="blog_post"><?php esc_html_e( 'Article', 'ssf-ai-draft-studio' ); ?></button>
					<button type="button" class="ssf-ads-pill ssfaids-pill <?php echo 'outline' === $ssfaids_initial_mode ? 'is-active' : ''; ?>" data-mode="outline"><?php esc_html_e( 'Outline', 'ssf-ai-draft-studio' ); ?></button>
				</div>
				<input type="hidden" name="mode" value="<?php echo esc_attr( $ssfaids_initial_mode ); ?>" />
			</div>

			<div class="ssf-ads-field">
				<label class="ssf-ads-label"><?php esc_html_e( 'What should we write?', 'ssf-ai-draft-studio' ); ?></label>
				<textarea name="topic" rows="3" class="ssf-ads-textarea" placeholder="<?php esc_attr_e( 'Describe your topic or outline brief...', 'ssf-ai-draft-studio' ); ?>"></textarea>
			</div>

			<div class="ssf-ads-row-2">
				<div class="ssf-ads-field">
					<label class="ssf-ads-label"><?php esc_html_e( 'Tone', 'ssf-ai-draft-studio' ); ?></label>
					<select name="tone" class="ssf-ads-select">
						<option value="Professional"><?php esc_html_e( 'Professional', 'ssf-ai-draft-studio' ); ?></option>
						<option value="Friendly"><?php esc_html_e( 'Friendly', 'ssf-ai-draft-studio' ); ?></option>
						<option value="Bold & Direct"><?php esc_html_e( 'Bold & Direct', 'ssf-ai-draft-studio' ); ?></option>
						<option value="Educational"><?php esc_html_e( 'Educational', 'ssf-ai-draft-studio' ); ?></option>
					</select>
				</div>
				<div class="ssf-ads-field">
					<label class="ssf-ads-label"><?php esc_html_e( 'Length', 'ssf-ai-draft-studio' ); ?></label>
					<select name="length" class="ssf-ads-select">
						<option value="short"><?php esc_html_e( 'Short', 'ssf-ai-draft-studio' ); ?></option>
						<option value="medium" selected="selected"><?php esc_html_e( 'Medium', 'ssf-ai-draft-studio' ); ?></option>
						<option value="long"><?php esc_html_e( 'Long', 'ssf-ai-draft-studio' ); ?></option>
					</select>
				</div>
			</div>

			<input type="hidden" name="language" value="<?php echo esc_attr( isset( $settings['default_language'] ) ? $settings['default_language'] : 'English' ); ?>" />

			<div class="ssf-ads-actions-row">
				<button type="submit" class="ssf-ads-btn ssf-ads-btn--primary ssfaids-generate-btn">
					<?php esc_html_e( 'Generate', 'ssf-ai-draft-studio' ); ?>
				</button>
			</div>
			<div class="ssf-ads-status-msg ssfaids-status-msg" aria-live="polite"></div>
		</form>

		<div class="ssf-ads-card ssf-ads-card--canvas ssfaids-card--canvas">
			<div class="ssf-ads-canvas-header">
				<span class="ssf-ads-meta-pill ssfaids-word-count"><?php esc_html_e( '0 words', 'ssf-ai-draft-studio' ); ?></span>
				<div class="ssf-ads-canvas-tools">
					<button type="button" class="ssf-ads-btn ssf-ads-btn--ghost ssfaids-copy-btn"><?php esc_html_e( 'Copy', 'ssf-ai-draft-studio' ); ?></button>
					<button type="button" class="ssf-ads-btn ssf-ads-btn--ghost ssfaids-clear-btn"><?php esc_html_e( 'Clear', 'ssf-ai-draft-studio' ); ?></button>
				</div>
			</div>
			<div class="ssf-ads-canvas-body ssfaids-canvas-body" contenteditable="true" data-has-content="0">
				<div class="ssf-ads-empty-state">
					<p><?php esc_html_e( 'Your generated draft will appear here.', 'ssf-ai-draft-studio' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>