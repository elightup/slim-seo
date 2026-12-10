<?php
namespace SlimSEO\Redirection;

use SlimSEO\Redirection\Database\Redirects as DbRedirects;

class Redirection {
	protected $db_redirects;

	public function __construct( DbRedirects $db_redirects ) {
		$this->db_redirects = $db_redirects;

		add_action( 'login_init', [ $this, 'redirect' ], 1 );
		add_action( 'template_redirect', [ $this, 'redirect' ], 1 );
		add_action( 'template_redirect', [ $this, 'redirect_www' ], 5 );
		add_action( 'template_redirect', [ $this, 'auto_redirection' ], 10 );
		add_filter( 'user_trailingslashit', [ $this, 'force_trailing_slash' ], 999 );
	}

	public function redirect() {
		$redirects = $this->db_redirects->list();

		if ( empty( $redirects ) ) {
			return;
		}

		$http_host      = $_SERVER['HTTP_HOST'] ?? ''; // @phpcs:ignore.
		$request_uri    = rawurldecode( $_SERVER['REQUEST_URI'] ?? '' ); // @phpcs:ignore.
		$request_url    = ( Helper::is_ssl() ? 'https' : 'http' ) . "://{$http_host}{$request_uri}";
		$request_url    = Helper::normalize_url( $request_url );
		$original_url   = $request_url;
		$case_sensitive = Settings::get( 'case_sensitive' );
		$request_url    = $case_sensitive ? $request_url : strtolower( $request_url );

		if ( apply_filters( 'slim_seo_redirection_skip', false, $request_url ) ) {
			return;
		}

		foreach ( $redirects as $redirect ) {
			if ( empty( $redirect['enable'] ) ) {
				continue;
			}

			$is_regex    = 'regex' === $redirect['condition'];
			$current_url = $is_regex ? $original_url : $request_url;

			if ( ! empty( $redirect['ignoreParameters'] ) ) {
				$url_parts   = explode( '?', $current_url );
				$current_url = rtrim( $url_parts[0], '/' );
			}

			$from            = Helper::normalize_url( $redirect['from'], false );
			$from            = $case_sensitive || $is_regex ? $from : strtolower( $from );
			$to              = $redirect['to'];
			$should_redirect = false;

			switch ( $redirect['condition'] ) {
				case 'regex':
					$from  = str_replace( '\/', '/', $from );
					$from  = str_replace( '/', '\/', $from );
					$regex = '/' . $from . '/' . ( $case_sensitive ? '' : 'i' );

					if ( preg_match( $regex, $current_url ) ) {
						$to              = preg_replace( $regex, $to, $current_url );
						$should_redirect = true;
					}

					break;

				case 'contain':
					if ( str_contains( $current_url, $from ) ) {
						$should_redirect = true;
					}

					break;

				case 'start-with':
					if ( str_starts_with( $current_url, $from ) ) {
						$should_redirect = true;
					}

					break;

				case 'end-with':
					if ( str_ends_with( $current_url, $from ) ) {
						$should_redirect = true;
					}

					break;

				default:
					if ( $current_url === $from ) {
						$should_redirect = true;
					}

					break;
			}

			if ( ! $should_redirect ) {
				continue;
			}

			// phpcs:ignore
			$status = (int) $redirect[ 'type' ];

			// Don't redirect if 410. Instead return 410 status header.
			if ( $status === 410 ) {
				status_header( $status );
				return;
			}

			$to = Helper::url_valid( $to ) ? $to : Helper::home_url( $to );

			if ( Helper::can_pass_parameters( $redirect ) ) {
				$to = $this->pass_query_parameters( $to );
			}

			// phpcs:ignore
			wp_redirect( $to, $status, 'Slim SEO' );
			exit();
		}
	}

	private function pass_query_parameters( string $to ): string {
		$query = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY ); // @phpcs:ignore.

		// Keep the raw "name=value" pairs, so parameter names and encoding are passed as is.
		// Skip parameters that are already defined in the destination URL.
		wp_parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $to_params );

		$pairs = array_filter( explode( '&', $query ), function ( string $pair ) use ( $to_params ): bool {
			wp_parse_str( $pair, $param );
			return $param && ! array_intersect_key( $param, $to_params );
		} );

		if ( ! $pairs ) {
			return $to;
		}

		$parts     = explode( '#', $to, 2 );
		$parts[0]  = rtrim( $parts[0], '?&' );
		$parts[0] .= ( str_contains( $parts[0], '?' ) ? '&' : '?' ) . implode( '&', $pairs );

		return implode( '#', $parts );
	}

	public function redirect_www() {
		$redirect_www = Settings::get( 'redirect_www' );

		if ( ! $redirect_www ) {
			return;
		}

		$should_redirect = false;
		$http_host       = $_SERVER['HTTP_HOST'] ?? ''; // @phpcs:ignore.
		$http_host       = strtolower( $http_host );

		if ( 'www-to-non' === $redirect_www && str_starts_with( $http_host, 'www.' ) ) {
			$http_host       = substr( $http_host, 4 );
			$should_redirect = true;
		} elseif ( 'non-to-www' === $redirect_www && ! str_starts_with( $http_host, 'www.' ) ) {
			$http_host       = 'www.' . $http_host;
			$should_redirect = true;
		}

		if ( ! $should_redirect ) {
			return;
		}

		$request_uri  = $_SERVER['REQUEST_URI'] ?? ''; // @codingStandardsIgnoreLine.
		$redirect_url = ( Helper::is_ssl() ? 'https' : 'http' ) . "://{$http_host}{$request_uri}";
		$redirect_url = Helper::normalize_url( $redirect_url );

		header( 'Location: ' . $redirect_url, true, 301 );
		exit();
	}

	public function auto_redirection() {
		if ( ! Settings::get( 'auto_redirection' ) ) {
			return;
		}

		$this->attachment_redirect();
		$this->author_redirect();
		$this->hierarchical_post_slug_changed_redirect();
	}

	protected function attachment_redirect() {
		if ( ! is_attachment() ) {
			return;
		}

		$destination = wp_get_attachment_url( get_queried_object_id() );

		wp_safe_redirect( esc_url( $destination ), 301, 'Slim SEO' );
		die;
	}

	protected function author_redirect() {
		if ( ! is_author() ) {
			return;
		}

		$destination = '';

		if ( ! have_posts() ) {
			$destination = home_url( '/' );
		}
		// If the website has only one user.
		$users = get_users( [
			'number' => 2,
			'fields' => 'ID',
		] );

		if ( 1 === count( $users ) ) {
			$destination = home_url( '/' );
		}

		if ( $destination ) {
			wp_safe_redirect( esc_url( $destination ), 301, 'Slim SEO' );
			die;
		}
	}

	protected function hierarchical_post_slug_changed_redirect() {
		if ( ! is_404() ) {
			return;
		}

		global $wpdb;

		$http_host   = $_SERVER['HTTP_HOST'] ?? ''; // @codingStandardsIgnoreLine.
		$request_uri = $_SERVER['REQUEST_URI'] ?? ''; // @codingStandardsIgnoreLine.
		$request_url = ( Helper::is_ssl() ? 'https' : 'http' ) . "://{$http_host}{$request_uri}";
		$request_url = Helper::normalize_url( $request_url );
		$post_id     = (int) $wpdb->get_var( // phpcs: ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
				"SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_ss_old_permalink' AND " .
				( Settings::get( 'case_sensitive' ) ? 'meta_value = %s' : 'LOWER( meta_value ) = LOWER( %s )' ), // // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$request_url
			)
		);

		if ( empty( $post_id ) ) {
			return;
		}

		$post = get_permalink( $post_id );

		wp_safe_redirect( $post, 301 );
		exit;
	}

	public function force_trailing_slash( string $url ): string {
		if ( ! Settings::get( 'force_trailing_slash' ) ) {
			return $url;
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );
		$ext  = pathinfo( $path, PATHINFO_EXTENSION );

		if ( empty( $ext ) ) {
			$url = trailingslashit( $url );
		}

		return $url;
	}
}
