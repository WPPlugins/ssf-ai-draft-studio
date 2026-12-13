=== SSF AI Draft Studio ===
Contributors: smartsoftfirm, kamrulwp
Tags: ai, content, openai, gemini, seo
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate blog articles and outlines with OpenAI, Google Gemini, or Studio Preview Mode, edit inline, and save drafts in WordPress.

== Description ==
SSF AI Draft Studio adds an editorial workspace inside WordPress admin and via the `[ssf_ai_draft_studio]` shortcode so you can draft structured blog articles and outlines using your own OpenAI or Google Gemini API keys, or test locally in Studio Preview Mode with zero configuration.

= Free Core Features =
* **OpenAI & Google Gemini BYOK Support:** Connect your own OpenAI or Google Gemini API key, or test locally in Studio Preview Mode without an API key.
* **Blog Article & Outline Modes:** Draft full blog articles and structured outlines with standard prompt presets plus configurable tone, length, and language.
* **Live Editable Output Canvas:** Edit generated titles, meta descriptions, and body content directly in the workspace canvas, track word count, and copy clean HTML.
* **WordPress Draft Saving:** Save generated content directly as a WordPress Post or Page draft with the generated summary stored in the excerpt.
* **Frontend Shortcode:** Embed `[ssf_ai_draft_studio]` on any page or post.

= Optional Pro Add-on =
An optional Pro version is available separately with custom OpenAI-compatible endpoints, custom system prompts, Product Copy and Social Pack modes, WooCommerce product draft saving, Yoast SEO / Rank Math meta sync, frontend shortcode theme/access controls, and full generation history restore.

== Third-Party Services ==

When you select OpenAI or Google Gemini as your AI provider and supply an API key, SSF AI Draft Studio sends your prompt brief, selected mode, tone, length, and language to that external service:

* **OpenAI API:** `https://api.openai.com/v1/chat/completions` — Terms of Use: https://openai.com/policies/terms-of-use | Privacy Policy: https://openai.com/policies/privacy-policy
* **Google Gemini API:** `https://generativelanguage.googleapis.com` — Terms of Service: https://ai.google.dev/gemini-api/terms | Privacy Policy: https://policies.google.com/privacy

No external API requests are made when using Studio Preview Mode.

== Installation ==
1. Upload the `ssf-ai-draft-studio` folder to `/wp-content/plugins/`, or install the ZIP file via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **SSF AI Draft Studio -> API & UI Settings** to select your AI provider or enter your OpenAI / Google Gemini API key.
4. Open **SSF AI Draft Studio -> Studio Workspace** to generate and save drafts, or embed `[ssf_ai_draft_studio]` on a page.

== Frequently Asked Questions ==

= Do I need an API key to test the plugin? =
No. Select **Studio Preview Mode (No API Key Required)** in **SSF AI Draft Studio -> API & UI Settings** to generate sample drafts locally before connecting an OpenAI or Google Gemini key.

= Where are my API keys stored? =
Your API key is stored in your own WordPress database options table and is only sent directly from your server to your chosen provider (OpenAI or Google Gemini) when you generate content or test your connection.

= Does SSF AI Draft Studio publish posts automatically? =
No. Clicking **Save Draft** creates a standard WordPress Post or Page in **Draft** status so you can review and publish it inside the WordPress editor.

== Screenshots ==
1. Studio Workspace in Light Mode ready for prompt input and mode selection.
2. Live Editable Output Canvas displaying a generated draft with editable title, meta excerpt, and body content.
3. Studio Workspace in Dark Mode for low-light editing.
4. SSF AI Draft Studio Settings screen for configuring OpenAI or Google Gemini models, token limits, and temperature.
5. Provider selector showing Studio Preview Mode, OpenAI, and Google Gemini options.

== Changelog ==
= 1.2.3 =
* Renamed plugin to SSF AI Draft Studio (`ssf-ai-draft-studio`) and updated prefixes, namespaces, text domain, and documentation.
* Set default Google Gemini model to `gemini-3.5-flash-lite`.

= 1.2.2 =
* Updated WordPress compatibility metadata in `readme.txt`.

= 1.2.1 =
* Updated namespaces and prefixes to `SmartAiStudio` / `smart_ai_studio_`.

== Upgrade Notice ==
= 1.2.3 =
Initial WordPress.org release with OpenAI, Google Gemini, and Studio Preview Mode support.

= 1.2.4 =
* Updated function, constant, option, transient, nonce, AJAX, and asset prefixes to `ssfaids_` / `SSFAIDS_` to satisfy WordPress.org prefixing guidelines.