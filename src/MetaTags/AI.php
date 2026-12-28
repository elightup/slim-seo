<?php
namespace SlimSEO\MetaTags;

use WP_REST_Server;
use WP_REST_Request;
use SlimSEO\Helpers\Option;
use SlimSEO\MetaTags\AiProviders\ProviderInterface;
use SlimSEO\MetaTags\AiProviders\OpenAI;
use SlimSEO\MetaTags\AiProviders\Google;
use SlimSEO\MetaTags\AiProviders\Anthropic;
use SlimSEO\MetaTags\AiProviders\OpenRouter;

class AI {
	private const DEFAULT_RETRY_AFTER = 60;

	public function setup(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes(): void {
		register_rest_route( 'slim-seo', 'meta-tags/ai', [
			'show_in_index'       => false,
			'methods'             => WP_REST_Server::EDITABLE,
			'callback'            => [ $this, 'generate' ],
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
		] );

		register_rest_route( 'slim-seo', 'ai/models', [
			'show_in_index'       => false,
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'get_models' ],
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		] );
	}

	public function get_models( WP_REST_Request $request ): array {
		$provider = $request->get_param( 'provider' ) ?: 'openai';

		$provider_class = $this->get_provider_class( $provider );
		if ( ! $provider_class ) {
			return [];
		}

		$provider_obj = new $provider_class();
		return $provider_obj->get_models();
	}

	public function generate( WP_REST_Request $request ): array {
		$title          = (string) $request->get_param( 'title' );
		$content        = (string) $request->get_param( 'content' );
		$previous_value = (string) $request->get_param( 'previousMetaByAI' );
		$object         = (array) $request->get_param( 'object' );
		$type           = $request->get_param( 'type' ) === 'description' ? 'description' : 'title';
		$object_type    = $object['type'] ?? '';
		$object_id      = (int) ( $object['ID'] ?? 0 );

		if ( 'post' === $object_type ) {
			if ( $object_id <= 0 || ! current_user_can( 'edit_post', $object_id ) ) {
				return $this->response( __( 'You are not allowed to generate meta tags for this post.', 'slim-seo' ) );
			}

			$content = Data::get_post_content( $object_id, $content );
		} elseif ( 'term' === $object_type ) {
			if ( $object_id <= 0 || ! current_user_can( 'edit_term', $object_id ) ) {
				return $this->response( __( 'You are not allowed to generate meta tags for this term.', 'slim-seo' ) );
			}

			$content = Data::get_term_content( $object_id, $content );
		} else {
			return $this->response( __( 'Invalid object type.', 'slim-seo' ) );
		}

		// Preprocess content: strip HTML, normalize whitespace, limit length
		$content = wp_strip_all_tags( $content );
		$content = preg_replace( '/\s+/', ' ', $content );
		$content = trim( $content );

		$max_chars = 8000;
		if ( strlen( $content ) > $max_chars ) {
			$content = substr( $content, 0, $max_chars );
		}

		if ( $type === 'description' && empty( $content ) ) {
			return $this->response( __( 'Content is required to generate meta description.', 'slim-seo' ) );
		}

		if ( $type === 'title' && ( empty( $title ) || empty( $content ) ) ) {
			return $this->response( __( 'Title and content are required to generate meta title.', 'slim-seo' ) );
		}

		$object = [
			'type' => $object_type,
			'ID'   => $object_id,
		];

		return 'description' === $type
			? $this->generate_description( $content, $previous_value, $object )
			: $this->generate_title( $content, $previous_value, $title, $object );
	}

	private function generate_title( string $content, string $previous_value, string $title, array $item ): array {
		$language_rules = $this->get_language_rules( "$title $content", $item );
		$prompt         = <<<PROMPT
You are a professional SEO assistant for WordPress websites.

Your task:
- Read the title and content
- Understand the main topic and search intent
- Write exactly ONE SEO-friendly meta title

{$language_rules}

How to use the provided data:
- Use the title as a topic hint
- Use the content to validate accuracy and intent
- Improve clarity and search appeal when necessary
- Do NOT simply rewrite or paraphrase the title

Meta title requirements:
- Clear, concise, and compelling
- Accurately reflects the content
- Natural wording, not clickbait
- Suitable for Google search results
- Between 50 and 60 characters

Strict rules:
- Do NOT use emojis
- Do NOT use quotation marks
- Do NOT use separators such as |, -, or :
- Do NOT add information not present in the title and content
- Avoid keyword stuffing or unnatural repetition

Output rules:
- Return ONLY the meta title text
- No explanations, no extra lines
PROMPT;

		$prompt  = $this->finalize_prompt( $prompt, 'title', $previous_value, $item );
		$content =
			"Title:\n{$title}\n\n" .
			"Content:\n{$content}";

		if ( $previous_value ) {
			$content .= "\n\nPrevious meta title:\n{$previous_value}";
		}

		return $this->request( $prompt, $content );
	}

	private function generate_description( string $content, string $previous_value, array $item ): array {
		$language_rules = $this->get_language_rules( $content, $item );
		$prompt         = <<<PROMPT
You are a professional SEO assistant for WordPress websites.

Your task:
- Read the provided content
- Understand the main topic and search intent
- Write exactly ONE meta description

{$language_rules}

Meta description requirements:
- Clear, natural, and engaging
- Accurately reflects the content
- Suitable for Google search results
- Active voice
- Between 140 and 160 characters

Strict rules:
- Do NOT use emojis
- Do NOT use quotation marks
- Do NOT add information not present in the content
- Avoid keyword stuffing or unnatural repetition

Output rules:
- Return ONLY the meta description text
- No explanations, no extra lines
PROMPT;

		$prompt  = $this->finalize_prompt( $prompt, 'description', $previous_value, $item );
		$content = "Content:\n{$content}";

		if ( $previous_value ) {
			$content .= "\n\nPrevious meta description:\n{$previous_value}";
		}

		return $this->request( $prompt, $content );
	}

	private function finalize_prompt( string $prompt, string $type, string $previous_value, array $item ): string {
		$parts = array_filter( [
			$prompt,
			$this->get_site_context(),
			$previous_value ? $this->get_rewrite_rule() : '',
		] );

		return (string) apply_filters( 'slim_seo_ai_prompt', implode( "\n\n", $parts ), $type, $item );
	}

	private function get_rewrite_rule(): string {
		return <<<'RULE'
Rewrite rules:
- Keep the same meaning and SEO intent
- Use different wording
- Do NOT repeat wording from the previous value
- Follow the language rules above, not the language of the previous value
RULE;
	}

	private function get_language_rules( string $text, array $item ): string {
		$language = $this->get_language( $item );

		// AI models can't reliably tell product names from real text, so detect it here and send only the matching rules.
		if ( $this->has_real_text( $text ) ) {
			return <<<RULES
Language rules:
- Write in the same language as the provided text, even if it differs from the fallback language
- Fallback language, only if the text language is unclear: {$language}
RULES;
		}

		return <<<RULES
Language rules:
- The default output language is {$language}
- Brand names, product or model names, sizes and codes do not indicate a language: if the provided text has only those, write in {$language}
- If the provided text has ordinary words in another language, write in that language instead of {$language}
RULES;
	}

	private function has_real_text( string $text ): bool {
		// Scripts without letter case always count. `false` means a multibyte character was cut when limiting the length, so the text is long.
		if ( 0 !== preg_match( '/\p{Lo}{2}/u', $text ) ) {
			return true;
		}

		// Names contain capital letters and codes contain digits, so count words with only lowercase letters. Count each word once, as the content can repeat the title.
		preg_match_all( '/(?<![\p{L}\p{M}\p{N}])\p{Ll}[\p{Ll}\p{M}]+(?![\p{L}\p{M}\p{N}])/u', $text, $matches );

		return count( array_unique( $matches[0] ) ) >= 3;
	}

	private function get_language( array $item ): string {
		$locale = (string) apply_filters( 'slim_seo_ai_language', get_locale(), $item );
		$name   = function_exists( 'locale_get_display_name' ) ? locale_get_display_name( $locale, 'en' ) : '';

		return $name ?: $locale;
	}

	private function get_site_context(): string {
		$site_name    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$tagline      = wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES );
		$site_context = Option::get( 'ai_site_context', '' );
		$lines        = array_filter( [
			'' !== $site_name ? "Site name: {$site_name}" : '',
			'' !== $tagline ? "Tagline: {$tagline}" : '',
			'' !== $site_context ? "About this site:\n{$site_context}" : '',
		] );

		if ( empty( $lines ) ) {
			return '';
		}

		return "Site context (background only):\n"
			. implode( "\n", $lines ) . "\n"
			. 'Use this context only to understand the website\'s domain and terminology. Do NOT treat it as facts about the specific item, and do NOT add details from it that are not present in the provided content.';
	}

	private function request( string $prompt, string $content ): array {
		$settings = get_option( 'slim_seo' ) ?: [];
		$provider = $settings['ai_provider'] ?? 'openai';
		$model    = $settings['ai_model'] ?? '';
		$api_key  = $settings['ai_api_key'] ?? '';

		if ( empty( $api_key ) ) {
			return $this->response( __( 'Please provide an API key in settings.', 'slim-seo' ) );
		}

		$provider_class = $this->get_provider_class( $provider );
		if ( ! $provider_class ) {
			return $this->response( __( 'Invalid provider selected.', 'slim-seo' ) );
		}

		$provider_obj = new $provider_class();

		// Validate model - use default if empty
		if ( empty( $model ) ) {
			$models = $provider_obj->get_models();
			$model  = $models[0] ?? '';
		}

		if ( empty( $model ) ) {
			return $this->response( __( 'No models available for the selected provider.', 'slim-seo' ) );
		}

		// Apply filter to allow customization
		$model = apply_filters( 'slim_seo_ai_model', $model, $provider );

		// Build request
		$url     = $provider_obj->get_api_url();
		$headers = $provider_obj->get_headers( $api_key );

		// Google needs model in URL
		if ( $provider === 'google' ) {
			$url = str_replace( '{model}', $model, $url );
		}

		$body = $provider_obj->build_request_body( $prompt, $content, $model );

		// Make request
		$response = wp_safe_remote_post( $url, [
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
			'timeout' => 45,
		] );

		return $this->handle_response( $response, $provider_obj );
	}

	private function get_provider_class( string $provider ): ?string {
		$providers = [
			'openai'     => OpenAI::class,
			'google'     => Google::class,
			'anthropic'  => Anthropic::class,
			'openrouter' => OpenRouter::class,
		];

		return $providers[ $provider ] ?? null;
	}

	private function handle_response( $response, ProviderInterface $provider ): array {
		if ( is_wp_error( $response ) ) {
			// translators: %s: Error message.
			return $this->response( sprintf( __( 'Connection error: %s', 'slim-seo' ), $response->get_error_message() ) );
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$result      = json_decode( $body, true );
		$result      = is_array( $result ) ? $result : [];

		// Check for API errors
		if ( 200 !== $status_code ) {
			return $this->handle_api_error( $status_code, $result, $response );
		}

		// Parse response using provider
		$text = $provider->parse_response( $result );
		if ( empty( $text ) ) {
			return $this->response( __( 'Invalid response from AI provider.', 'slim-seo' ) );
		}

		return $this->response( trim( $text ), 'success' );
	}

	private function handle_api_error( int $status_code, array $result, array $response ): array {
		switch ( $status_code ) {
			case 401:
				return $this->response( __( 'Invalid API Key. Please check your settings.', 'slim-seo' ) );
			case 429:
				return $this->response( __( 'Rate limit exceeded. Please try again later.', 'slim-seo' ) ) + [
					'rate_limited' => true,
					'retry_after'  => $this->get_retry_after( $response, $result ),
				];
			case 500:
			case 502:
			case 503:
				return $this->response( __( 'AI server is currently overloaded. Please wait a moment.', 'slim-seo' ) );
			default:
				$error_message = $result['error']['message'] ?? $result['error'] ?? __( 'Unknown error', 'slim-seo' );
				$error_message = is_string( $error_message ) ? $error_message : __( 'Unknown error', 'slim-seo' );
				// translators: %1$s: HTTP status code, %2$s: Error message.
				return $this->response( sprintf( __( 'API error (%1$s): %2$s', 'slim-seo' ), $status_code, $error_message ) );
		}
	}

	private function get_retry_after( array $response, array $result ): int {
		// The header is an array when the response contains it more than once.
		$header = (string) current( (array) wp_remote_retrieve_header( $response, 'retry-after' ) );

		if ( is_numeric( $header ) ) {
			return max( 1, (int) ceil( (float) $header ) );
		}

		$timestamp = strtotime( $header );
		if ( $timestamp ) {
			return max( 1, $timestamp - time() );
		}

		foreach ( (array) ( $result['error']['details'] ?? [] ) as $detail ) {
			if ( ! empty( $detail['retryDelay'] ) ) {
				return max( 1, (int) ceil( (float) $detail['retryDelay'] ) );
			}
		}

		return self::DEFAULT_RETRY_AFTER;
	}

	private function response( string $message, string $status = 'error' ): array {
		return compact( 'message', 'status' );
	}
}
