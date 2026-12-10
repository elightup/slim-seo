<?php
namespace SlimSEO\Redirection\Database;

use SlimSEO\Redirection\Helper;

class Redirects {
	protected $redirects;

	public function __construct() {
		$this->redirects = get_option( SLIM_SEO_REDIRECTS ) ?: [];
	}

	public function list(): array {
		return $this->redirects;
	}

	public function exists( string $url ): bool {
		$url = Helper::normalize_url( $url );

		return count( array_filter( $this->redirects, function ( $redirect ) use ( $url ) {
			return $redirect['from'] === $url;
		} ) ) > 0;
	}

	public function update( array $redirect ): string {
		$redirect['from'] = Helper::normalize_url( $redirect['from'], false );
		$redirect['to']   = Helper::normalize_url( $redirect['to'], true, true, false );
		$redirect['note'] = sanitize_text_field( $redirect['note'] );
		$is_new           = empty( $redirect['id'] );
		$id               = (string) ( $is_new ? uniqid() : $redirect['id'] );

		unset( $redirect['id'] );

		$redirect['passParameters'] = (int) Helper::can_pass_parameters( $redirect );

		if ( $is_new ) {
			$this->redirects = [ $id => $redirect ] + $this->redirects;
		} else {
			$this->redirects[ $id ] = $redirect;
		}

		update_option( SLIM_SEO_REDIRECTS, $this->redirects );

		Helper::purge_cache();

		return $id;
	}

	public function delete( array $ids ) {
		$this->redirects = array_filter( $this->redirects, function ( $id ) use ( $ids ) {
			return ! in_array( $id, $ids, true );
		}, ARRAY_FILTER_USE_KEY );

		update_option( SLIM_SEO_REDIRECTS, $this->redirects );

		Helper::purge_cache();
	}

	public function delete_all() {
		delete_option( SLIM_SEO_REDIRECTS, $this->redirects );

		Helper::purge_cache();
	}

	public function update_all( array $redirects ) {
		$this->redirects = $redirects;

		update_option( SLIM_SEO_REDIRECTS, $this->redirects );

		Helper::purge_cache();
	}

	public function reorder( array $ids ) {
		$reordered = [];

		foreach ( $ids as $id ) {
			if ( isset( $this->redirects[ $id ] ) ) {
				$reordered[ $id ] = $this->redirects[ $id ];
			}
		}

		foreach ( $this->redirects as $id => $redirect ) {
			if ( ! isset( $reordered[ $id ] ) ) {
				$reordered[ $id ] = $redirect;
			}
		}

		$this->redirects = $reordered;

		update_option( SLIM_SEO_REDIRECTS, $this->redirects );

		Helper::purge_cache();
	}

	public function find_by_from_url( string $from ): array {
		foreach ( $this->redirects as $id => $redirect ) {
			if ( 'exact-match' === $redirect['condition'] && $redirect['from'] === $from ) {
				return array_merge( [
					'id' => $id,
				], $redirect );
			}
		}

		return [];
	}
}
