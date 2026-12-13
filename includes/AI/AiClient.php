<?php
/**
 * AI Client wrapper supporting OpenAI, Google Gemini, and built-in studio preview mode.
 *
 * @package SsfAiDraftStudio
 */

namespace SsfAiDraftStudio\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AiClient {

	/**
	 * Generate content and SEO metadata from prompt parameters.
	 *
	 * @param array $params Generation parameters.
	 * @return array|\WP_Error Result array with title, meta_description, content, word_count, mode, model, provider, truncated, or WP_Error.
	 */
	public function generate( array $params ) {
		$settings = get_option( SSFAIDS_OPTION_KEY, array() );

		$topic = isset( $params['topic'] ) ? sanitize_textarea_field( $params['topic'] ) : '';
		$mode  = isset( $params['mode'] ) ? sanitize_key( $params['mode'] ) : 'blog_post';
		if ( ! in_array( $mode, array( 'blog_post', 'outline' ), true ) ) {
			$mode = 'blog_post';
		}
		$tone     = isset( $params['tone'] ) ? sanitize_text_field( $params['tone'] ) : ( $settings['default_tone'] ?? 'Professional' );
		$language = isset( $params['language'] ) ? sanitize_text_field( $params['language'] ) : ( $settings['default_language'] ?? 'English' );
		$length   = isset( $params['length'] ) ? sanitize_key( $params['length'] ) : 'medium';

		if ( '' === trim( $topic ) ) {
			return new \WP_Error(
				'ssfaids_empty_topic',
				esc_html__( 'Please enter a topic or prompt before generating content.', 'ssf-ai-draft-studio' )
			);
		}

		$provider = isset( $settings['provider'] ) ? sanitize_key( $settings['provider'] ) : 'demo';
		$api_key  = isset( $settings['api_key'] ) ? trim( (string) $settings['api_key'] ) : '';

		if ( 'openai' === $provider && '' !== $api_key ) {
			return $this->call_openai_api( $settings, $topic, $mode, $tone, $language, $length );
		}

		if ( 'gemini' === $provider && '' !== $api_key ) {
			return $this->call_gemini_api( $settings, $topic, $mode, $tone, $language, $length );
		}

		return $this->build_studio_draft( $topic, $mode, $tone, $language, $length );
	}

	/**
	 * Run a lightweight connection test against the configured live provider.
	 *
	 * @return array|\WP_Error
	 */
	public function test_connection() {
		$settings = get_option( SSFAIDS_OPTION_KEY, array() );
		$provider = isset( $settings['provider'] ) ? sanitize_key( $settings['provider'] ) : 'demo';
		$api_key  = isset( $settings['api_key'] ) ? trim( (string) $settings['api_key'] ) : '';

		if ( 'demo' === $provider ) {
			return array(
				'provider' => 'demo',
				'message'  => esc_html__( 'Studio Preview Mode is active. Switch to OpenAI or Gemini and save an API key to test live API connectivity.', 'ssf-ai-draft-studio' ),
			);
		}

		if ( '' === $api_key ) {
			return new \WP_Error(
				'ssfaids_missing_key',
				esc_html__( 'Please enter and save an API key before testing the connection.', 'ssf-ai-draft-studio' )
			);
		}

		$res = $this->generate(
			array(
				'topic'    => 'Connection verification ping',
				'mode'     => 'outline',
				'tone'     => 'Professional',
				'language' => 'English',
				'length'   => 'short',
			)
		);

		if ( is_wp_error( $res ) ) {
			return $res;
		}

		return array(
			'provider' => $res['provider'],
			'model'    => $res['model'],
			'message'  => sprintf(
				/* translators: 1: Provider name, 2: Model identifier */
				esc_html__( 'Connected successfully to %1$s (%2$s).', 'ssf-ai-draft-studio' ),
				strtoupper( $res['provider'] ),
				$res['model']
			),
		);
	}

	/**
	 * Build shared system/instruction and user prompts requesting structured JSON output.
	 *
	 * @param string $topic    Topic string.
	 * @param string $mode     Mode key.
	 * @param string $tone     Tone label.
	 * @param string $language Language label.
	 * @param string $length   Length bucket.
	 * @return array
	 */
	private function build_prompts( $topic, $mode, $tone, $language, $length ) {
		$length_guidance = array(
			'short'  => 'concise (around 250-350 words)',
			'medium' => 'well-developed (around 550-750 words)',
			'long'   => 'comprehensive and complete (around 1,000-1,400 words with a proper conclusion)',
		);
		$target_desc = $length_guidance[ $length ] ?? $length_guidance['medium'];

		$system_prompt = sprintf(
			'You are SSF AI Draft Studio, an expert WordPress editorial and SEO assistant. Create complete, finished content for mode "%1$s" in a "%2$s" tone, written in %3$s. Return ONLY valid JSON with exact keys: "seo_title" (compelling headline, max 70 chars), "meta_description" (concise SEO meta summary, max 155 chars), and "html_content" (clean semantic HTML using h3, h4, p, ul, ol, li, strong, em tags—no h1 tag, no markdown code fences). Always finish every section and end with a complete concluding paragraph.',
			$mode,
			$tone,
			$language
		);

		$user_prompt = sprintf(
			'Target length: %1$s. Topic / Brief: %2$s',
			$target_desc,
			$topic
		);

		return array( $system_prompt, $user_prompt );
	}

	/**
	 * Compute token budget for length preference.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $length   Length preference.
	 * @return int
	 */
	private function resolve_max_tokens( array $settings, $length ) {
		$max_tokens = isset( $settings['max_tokens'] ) ? absint( $settings['max_tokens'] ) : 2048;
		$max_tokens = max( 300, min( 16384, $max_tokens ) );

		if ( 'short' === $length ) {
			return max( $max_tokens, 800 );
		}
		if ( 'long' === $length ) {
			return max( $max_tokens, 4096 );
		}
		return max( $max_tokens, 2048 );
	}

	/**
	 * Resolve configured sampling temperature.
	 *
	 * @param array $settings Plugin settings.
	 * @return float
	 */
	private function resolve_temperature( array $settings ) {
		$temp = isset( $settings['temperature'] ) ? (float) $settings['temperature'] : 0.7;
		return max( 0.0, min( 1.5, $temp ) );
	}

	/**
	 * Parse structured JSON response or fall back cleanly to raw HTML/text.
	 *
	 * @param string $raw_text       Raw model output.
	 * @param string $fallback_topic Fallback topic for title extraction.
	 * @param string $mode           Content mode.
	 * @param string $model          Model identifier.
	 * @param string $provider       Provider slug.
	 * @param bool   $truncated      Whether output hit max token limit.
	 * @return array|\WP_Error
	 */
	private function format_model_output( $raw_text, $fallback_topic, $mode, $model, $provider, $truncated = false ) {
		$trimmed = trim( (string) $raw_text );
		if ( '' === $trimmed ) {
			return new \WP_Error(
				'ssfaids_empty_response',
				esc_html__( 'The AI provider returned an empty response.', 'ssf-ai-draft-studio' )
			);
		}

		$cleaned = preg_replace( '/^```(?:json|html)?\s*|\s*```$/i', '', $trimmed );

		$seo_title        = '';
		$meta_description = '';
		$html_body        = '';

		$decoded = json_decode( (string) $cleaned, true );
		if ( is_array( $decoded ) && isset( $decoded['html_content'] ) ) {
			$seo_title        = isset( $decoded['seo_title'] ) ? sanitize_text_field( (string) $decoded['seo_title'] ) : '';
			$meta_description = isset( $decoded['meta_description'] ) ? sanitize_text_field( (string) $decoded['meta_description'] ) : '';
			$html_body        = (string) $decoded['html_content'];
		} else {
			$html_body = (string) $cleaned;
		}

		$has_html_tags = (bool) preg_match( '/<(h[1-6]|p|ul|ol|li|strong|em|br)\b/i', $html_body );
		$formatted     = $has_html_tags ? $html_body : wpautop( $html_body );
		$safe_html     = wp_kses_post( $formatted );
		$plain_text    = trim( wp_strip_all_tags( $safe_html ) );
		$words         = str_word_count( $plain_text );

		if ( '' === $seo_title ) {
			if ( preg_match( '/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', $safe_html, $m ) ) {
				$seo_title = sanitize_text_field( wp_strip_all_tags( $m[1] ) );
			} else {
				$seo_title = mb_substr( sanitize_text_field( $fallback_topic ), 0, 90 );
			}
		}

		if ( '' === $meta_description ) {
			$body_without_heading = preg_replace( '/<h[1-6][^>]*>.*?<\/h[1-6]>/is', '', $safe_html, 1 );
			$summary_text         = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $body_without_heading ) ) );
			$meta_description     = mb_substr( $summary_text, 0, 155 );
		}

		return array(
			'title'            => $seo_title,
			'meta_description' => $meta_description,
			'content'          => $safe_html,
			'word_count'       => absint( $words ),
			'mode'             => $mode,
			'model'            => $model,
			'provider'         => $provider,
			'truncated'        => (bool) $truncated,
		);
	}

	/**
	 * Call OpenAI Chat Completions API via WordPress HTTP API.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $topic    Topic prompt.
	 * @param string $mode     Content mode.
	 * @param string $tone     Tone style.
	 * @param string $language Output language.
	 * @param string $length   Desired length bucket.
	 * @return array|\WP_Error
	 */
	private function call_openai_api( array $settings, $topic, $mode, $tone, $language, $length ) {
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API configuration/integration.
		$endpoint = 'https://api.openai.com/v1/chat/completions';
		$model    = isset( $settings['model'] ) && '' !== trim( (string) $settings['model'] ) ? sanitize_text_field( $settings['model'] ) : 'gpt-4o-mini';
		$api_key  = isset( $settings['api_key'] ) ? trim( (string) $settings['api_key'] ) : '';

		if ( '' === $endpoint || ! wp_http_validate_url( $endpoint ) ) {
			return new \WP_Error(
				'ssfaids_invalid_endpoint',
				esc_html__( 'Please configure a valid OpenAI API endpoint URL in SSF AI Draft Studio settings.', 'ssf-ai-draft-studio' )
			);
		}

		list( $system_prompt, $user_prompt ) = $this->build_prompts( $topic, $mode, $tone, $language, $length );
		$max_tokens  = $this->resolve_max_tokens( $settings, $length );
		$temperature = $this->resolve_temperature( $settings );

		$payload = array(
			'model'           => $model,
			'max_tokens'      => $max_tokens,
			'temperature'     => $temperature,
			'response_format' => array( 'type' => 'json_object' ),
			'messages'        => array(
				array(
					'role'    => 'system',
					'content' => $system_prompt,
				),
				array(
					'role'    => 'user',
					'content' => $user_prompt,
				),
			),
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new \WP_Error(
				'ssfaids_http_error',
				sprintf(
					/* translators: %s: error message */
					esc_html__( 'OpenAI request failed: %s', 'ssf-ai-draft-studio' ),
					esc_html( $response->get_error_message() )
				)
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$api_message = isset( $data['error']['message'] ) ? sanitize_text_field( (string) $data['error']['message'] ) : esc_html__( 'Unexpected OpenAI response status.', 'ssf-ai-draft-studio' );
			return new \WP_Error(
				'ssfaids_api_status',
				sprintf(
					/* translators: 1: HTTP status code, 2: API error detail */
					esc_html__( 'OpenAI returned HTTP %1$d: %2$s', 'ssf-ai-draft-studio' ),
					absint( $code ),
					esc_html( $api_message )
				)
			);
		}

		$generated_text = '';
		if ( isset( $data['choices'][0]['message']['content'] ) ) {
			$generated_text = (string) $data['choices'][0]['message']['content'];
		}

		$finish_reason = isset( $data['choices'][0]['finish_reason'] ) ? (string) $data['choices'][0]['finish_reason'] : '';
		$truncated     = ( 'length' === $finish_reason );

		return $this->format_model_output( $generated_text, $topic, $mode, $model, 'openai', $truncated );
	}

	/**
	 * Call Google Gemini Generative Language API (generateContent) via WordPress HTTP API.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $topic    Topic prompt.
	 * @param string $mode     Content mode.
	 * @param string $tone     Tone style.
	 * @param string $language Output language.
	 * @param string $length   Desired length bucket.
	 * @return array|\WP_Error
	 */
	private function call_gemini_api( array $settings, $topic, $mode, $tone, $language, $length ) {
		$model   = isset( $settings['gemini_model'] ) && '' !== trim( (string) $settings['gemini_model'] ) ? sanitize_text_field( $settings['gemini_model'] ) : 'gemini-3.5-flash-lite';
		$model   = preg_replace( '/^models\//', '', (string) $model );
		$api_key = isset( $settings['api_key'] ) ? trim( (string) $settings['api_key'] ) : '';

		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API configuration/integration.
		$endpoint = sprintf(
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Direct BYOK OpenAI/Gemini API integration.
			'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
			rawurlencode( (string) $model )
		);

		list( $system_prompt, $user_prompt ) = $this->build_prompts( $topic, $mode, $tone, $language, $length );
		$max_tokens  = $this->resolve_max_tokens( $settings, $length );
		$temperature = $this->resolve_temperature( $settings );

		$generation_config = array(
			'temperature'      => $temperature,
			'maxOutputTokens'  => $max_tokens,
			'responseMimeType' => 'application/json',
		);

		if ( 0 === strpos( (string) $model, 'gemini-2.5-' ) && false === stripos( (string) $model, 'pro' ) ) {
			$generation_config['thinkingConfig'] = array(
				'thinkingBudget' => 0,
			);
		}

		$body = wp_json_encode(
			array(
				'systemInstruction' => array(
					'parts' => array(
						array( 'text' => $system_prompt ),
					),
				),
				'contents'          => array(
					array(
						'role'  => 'user',
						'parts' => array(
							array( 'text' => $user_prompt ),
						),
					),
				),
				'generationConfig'  => $generation_config,
			)
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 60,
				'headers' => array(
					'x-goog-api-key' => $api_key,
					'Content-Type'   => 'application/json',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new \WP_Error(
				'ssfaids_gemini_http_error',
				sprintf(
					/* translators: %s: error message */
					esc_html__( 'Gemini request failed: %s', 'ssf-ai-draft-studio' ),
					esc_html( $response->get_error_message() )
				)
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$api_message = isset( $data['error']['message'] ) ? sanitize_text_field( (string) $data['error']['message'] ) : esc_html__( 'Unexpected Gemini response status.', 'ssf-ai-draft-studio' );
			return new \WP_Error(
				'ssfaids_gemini_status',
				sprintf(
					/* translators: 1: HTTP status code, 2: API error detail */
					esc_html__( 'Gemini returned HTTP %1$d: %2$s', 'ssf-ai-draft-studio' ),
					absint( $code ),
					esc_html( $api_message )
				)
			);
		}

		$parts_text = array();
		if ( isset( $data['candidates'][0]['content']['parts'] ) && is_array( $data['candidates'][0]['content']['parts'] ) ) {
			foreach ( $data['candidates'][0]['content']['parts'] as $part ) {
				if ( ! empty( $part['text'] ) && empty( $part['thought'] ) ) {
					$parts_text[] = (string) $part['text'];
				}
			}
		}

		$finish_reason = isset( $data['candidates'][0]['finishReason'] ) ? (string) $data['candidates'][0]['finishReason'] : '';
		$truncated     = ( 'MAX_TOKENS' === $finish_reason );

		$generated_text = implode( "\n\n", $parts_text );
		return $this->format_model_output( $generated_text, $topic, $mode, (string) $model, 'gemini', $truncated );
	}

	/**
	 * Build structured preview content when running in Studio Preview mode.
	 *
	 * @param string $topic    Topic string.
	 * @param string $mode     Mode key.
	 * @param string $tone     Tone label.
	 * @param string $language Language label.
	 * @param string $length   Length bucket.
	 * @return array
	 */
	private function build_studio_draft( $topic, $mode, $tone, $language, $length ) {
		$clean_topic = esc_html( $topic );
		$clean_tone  = esc_html( $tone );
		$clean_lang  = esc_html( $language );

		switch ( $mode ) {
			case 'product_copy':
				$title = sanitize_text_field( $topic ) . ' - Designed for Everyday Impact';
				$meta  = 'Discover ' . sanitize_text_field( $topic ) . ': streamlined workflow, consistent quality, and measurable results.';
				$html  = '<h3>' . $clean_topic . ' — Designed for Everyday Impact</h3>';
				$html .= '<p>Crafted with a <strong>' . $clean_tone . '</strong> voice in <strong>' . $clean_lang . '</strong>, this solution helps modern teams and creators move from idea to execution faster without sacrificing quality.</p>';
				$html .= '<ul>';
				$html .= '<li><strong>Streamlined Workflow:</strong> Reduces repetitive drafting steps with ready-to-edit sections.</li>';
				$html .= '<li><strong>Consistent Brand Voice:</strong> Keeps tone, structure, and clarity aligned across every page.</li>';
				$html .= '<li><strong>Flexible Output:</strong> Adapts effortlessly for landing pages, catalogs, and campaigns.</li>';
				$html .= '</ul>';
				if ( 'long' === $length ) {
					$html .= '<p><strong>Why Customers Switch:</strong> Clear positioning, scannable benefits, and conversion-focused messaging help turn visitors into confident buyers.</p>';
				}
				break;

			case 'outline':
				$title = 'Content Outline: ' . sanitize_text_field( $topic );
				$meta  = 'Structured editorial outline covering key concepts, step-by-step execution, and takeaways for ' . sanitize_text_field( $topic ) . '.';
				$html  = '<h3>Content Outline: ' . $clean_topic . '</h3>';
				$html .= '<ol>';
				$html .= '<li><strong>Introduction:</strong> Hook the reader, define the core challenge around <em>' . $clean_topic . '</em>, and state the main takeaway (' . $clean_tone . ' tone).</li>';
				$html .= '<li><strong>Core Foundations:</strong> Break down key concepts, terminology, and common misconceptions.</li>';
				$html .= '<li><strong>Step-by-Step Playbook:</strong> Actionable workflow with practical examples and checklists.</li>';
				$html .= '<li><strong>Conclusion & Next Steps:</strong> Summarize key wins and provide a clear call to action.</li>';
				$html .= '</ol>';
				break;

			case 'social_pack':
				$title = 'Social Launch Pack: ' . sanitize_text_field( $topic );
				$meta  = 'Ready-to-publish LinkedIn and short-form social media updates tailored for ' . sanitize_text_field( $topic ) . '.';
				$html  = '<h3>Social Launch Pack: ' . $clean_topic . '</h3>';
				$html .= '<p><strong>LinkedIn / Editorial Post:</strong><br>Thinking about ' . $clean_topic . '? Here is how a structured approach and a ' . $clean_tone . ' perspective can elevate your next publish cycle.</p>';
				$html .= '<p><strong>Short Update:</strong><br>New workflow spotlight: ' . $clean_topic . '. Built for speed, clarity, and repeatable results.</p>';
				break;

			case 'blog_post':
			default:
				$title = sanitize_text_field( $topic );
				$meta  = 'Explore practical strategies, key takeaways, and actionable steps for ' . sanitize_text_field( $topic ) . '.';
				$html  = '<h3>' . $clean_topic . '</h3>';
				$html .= '<p><em>Generated in ' . $clean_lang . ' with a ' . $clean_tone . ' tone (Studio Preview Mode — select OpenAI or Gemini and add an API key in Settings for live model output).</em></p>';
				$html .= '<p>When tackling <strong>' . $clean_topic . '</strong>, starting with a clear objective makes every paragraph more purposeful. Rather than writing from a blank page, structuring your core argument first saves editing time and sharpens clarity.</p>';
				$html .= '<h4>Key Takeaways</h4>';
				$html .= '<ul>';
				$html .= '<li>Define your primary audience and desired outcome before generating drafts.</li>';
				$html .= '<li>Use clear subheadings and concise paragraphs to improve readability.</li>';
				$html .= '<li>Review and refine generated copy with domain-specific examples.</li>';
				$html .= '</ul>';
				if ( 'short' !== $length ) {
					$html .= '<h4>Practical Next Steps</h4>';
					$html .= '<p>Turn this draft into a publish-ready post by adding real metrics, screenshots, or customer stories relevant to <strong>' . $clean_topic . '</strong>.</p>';
				}
				break;
		}

		$safe_html = wp_kses_post( $html );
		$words     = str_word_count( wp_strip_all_tags( $safe_html ) );

		return array(
			'title'            => mb_substr( $title, 0, 90 ),
			'meta_description' => mb_substr( $meta, 0, 155 ),
			'content'          => $safe_html,
			'word_count'       => absint( $words ),
			'mode'             => $mode,
			'model'            => 'studio-preview-v1',
			'provider'         => 'demo',
			'truncated'        => false,
		);
	}
}