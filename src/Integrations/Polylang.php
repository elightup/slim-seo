<?php
namespace SlimSEO\Integrations;

use PLL_Language;
use SlimSEO\PrimaryTerm;
use WP_Post;
use WP_Term;

class Polylang {
	use MultilingualSitemapTrait;

	public function is_active(): bool {
		return defined( 'POLYLANG_VERSION' );
	}

	public function setup(): void {
		$this->setup_sitemap_hooks();
		add_filter( 'slim_seo_sitemap_post_type_query_args', [ $this, 'query_all_translations' ] );
		add_filter( 'slim_seo_sitemap_post_ignore', [ $this, 'ignore_translations' ], 10, 2 );
		add_filter( 'slim_seo_primary_term_id', [ $this, 'translate_primary_term_id' ], 10, 3 );
		add_filter( 'slim_seo_ai_language', [ $this, 'get_ai_language' ], 10, 2 );
		add_action( 'slim_seo_settings_enqueue', [ $this, 'add_language_for_js' ] );

		// Translate only content fields. Never register API keys, code snippets or features: Polylang shows them in plain text and changes them per language.
		$fields = array_fill_keys( [ 'title', 'description', 'facebook_image', 'twitter_image' ], 1 );
		$items  = array_keys( array_filter( get_option( 'slim_seo' ) ?: [], 'is_array' ) );
		new \PLL_Translate_Option(
			'slim_seo',
			[
				'default_facebook_image' => 1,
				'default_twitter_image'  => 1,
			] + array_fill_keys( $items, $fields ),
			[ 'context' => 'Slim SEO' ]
		);
	}

	public function query_all_translations( array $args ): array {
		$args['lang'] = 'all';
		return $args;
	}

	public function ignore_translations( bool $ignore, WP_Post $post ): bool {
		$origin         = pll_get_post( $post->ID );
		$is_translation = $origin && $origin !== $post->ID;

		return $ignore || $is_translation;
	}

	private function get_post_translations( WP_Post $post ): array {
		$translations = pll_get_post_translations( $post->ID );
		$return       = [];
		foreach ( $translations as $code => $post_id ) {
			$return[] = [
				'language' => $this->from_code_to_locale( $code ),
				'url'      => get_permalink( $post_id ),
				'lastmod'  => get_post_modified_time( 'c', true, $post_id ),
			];
		}

		return $return;
	}

	private function get_term_translations( WP_Term $term ): array {
		$translations = pll_get_term_translations( $term->term_id );
		$return       = [];
		foreach ( $translations as $code => $term_id ) {
			$return[] = [
				'language' => $this->from_code_to_locale( $code ),
				'url'      => get_term_link( $term_id ),
			];
		}

		return $return;
	}

	private function get_homepage_translations(): array {
		$languages = $this->get_languages();
		$return    = [];
		foreach ( $languages as $language ) {
			$return[] = [
				'language' => $language->locale,
				'url'      => pll_home_url( $language->slug ),
			];
		}
		return $return;
	}

	private function get_post_type_archive_translations( string $post_type ): array {
		$languages = $this->get_languages();
		$return    = [];
		foreach ( $languages as $language ) {
			PLL()->curlang = $language; // Switch the language to get the correct archive link.
			$url           = get_post_type_archive_link( $post_type );
			if ( ! $url ) {
				continue;
			}
			$return[] = [
				'language' => $language->locale,
				'url'      => $url,
			];
		}
		return $return;
	}

	/**
	 * Get list of language objects. Need to pass empty 'fields' parameter to get the objects.
	 *
	 * @return PLL_Language[]
	 */
	private function get_languages(): array {
		return wp_list_filter( PLL()->model->get_languages_list(), [ 'active' => false ], 'NOT' );
	}

	private function get_default_language(): string {
		return pll_default_language( 'locale' );
	}

	private function from_code_to_locale( string $code ): string {
		static $map = [];
		if ( ! empty( $map ) ) {
			return $map[ $code ] ?? '';
		}

		$languages = $this->get_languages();
		foreach ( $languages as $language ) {
			$map[ $language->slug ] = $language->locale;
		}

		return $map[ $code ] ?? '';
	}

	public function add_language_for_js(): void {
		wp_add_inline_script( 'slim-seo-build-meta-tags', 'var ssLang = "' . $this->get_admin_language() . '";', 'before' );
	}

	private function get_admin_language(): string {
		return PLL()->filter_lang ? PLL()->filter_lang->slug : '';
	}

	public function translate_primary_term_id( int $term_id, int $post_id, string $taxonomy ): int {
		if ( ! $post_id ) {
			return $term_id;
		}

		$term_id = $term_id ?: $this->get_source_primary_term_id( $post_id, $taxonomy );
		if ( ! $term_id ) {
			return 0;
		}

		$language   = pll_get_post_language( $post_id );
		$translated = $language ? (int) pll_get_term( $term_id, $language ) : 0;
		$translated = $translated ?: $term_id;

		return has_term( $translated, $taxonomy, $post_id ) ? $translated : 0;
	}

	private function get_source_primary_term_id( int $post_id, string $taxonomy ): int {
		$translations = pll_get_post_translations( $post_id );
		if ( ! $translations ) {
			return 0;
		}

		$default_lang = pll_default_language();
		if ( isset( $translations[ $default_lang ] ) ) {
			$translations = [ $default_lang => $translations[ $default_lang ] ] + $translations;
		}

		$meta_key = PrimaryTerm::META_PREFIX . $taxonomy;
		foreach ( $translations as $translated_post_id ) {
			if ( $translated_post_id === $post_id ) {
				continue;
			}
			$term_id = (int) get_post_meta( $translated_post_id, $meta_key, true );
			if ( $term_id ) {
				return $term_id;
			}
		}

		return 0;
	}

	public function get_ai_language( string $locale, array $object ): string {
		$object_locale = 'post' === $object['type']
			? pll_get_post_language( $object['ID'], 'locale' )
			: pll_get_term_language( $object['ID'], 'locale' );

		return $object_locale ?: $locale;
	}
}
