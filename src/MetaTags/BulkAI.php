<?php
namespace SlimSEO\MetaTags;

use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;
use WP_Query;
use WP_Term;

class BulkAI {
	private const REST_NS = 'slim-seo';

	/** Upper bound for batch size after filtering (avoids excessive load per request). */
	private const MAX_BATCH = 50;

	/**
	 * Field to start from; after a rate limit, the field to resume from.
	 *
	 * @var string
	 */
	private $field       = 'title';
	private $retry_after = 0;
	private $entries     = [];
	private $stats       = [];

	public function setup(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		add_action( 'admin_print_styles-settings_page_slim-seo', [ $this, 'enqueue' ] );
	}

	public function enqueue(): void {
		wp_enqueue_style( 'slim-seo-bulk-ai', SLIM_SEO_URL . 'css/bulk-ai.css', [ 'wp-components' ], filemtime( SLIM_SEO_DIR . '/css/bulk-ai.css' ) );
	}

	public function register_routes(): void {
		register_rest_route( self::REST_NS, 'bulk-ai/chunk', [
			'show_in_index'       => false,
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'process_chunk' ],
			'permission_callback' => fn () => current_user_can( 'manage_options' ),
			'args'                => [
				'phase'            => [
					'type'    => 'string',
					'enum'    => [ 'posts', 'terms' ],
					'default' => 'posts',
				],
				'offset'           => [
					'type'    => 'integer',
					'default' => 0,
					'minimum' => 0,
				],
				'field'            => [
					'type'    => 'string',
					'enum'    => [ 'title', 'description' ],
					'default' => 'title',
				],
				'post_types'       => [
					'type'    => 'array',
					'default' => [],
					'items'   => [ 'type' => 'string' ],
				],
				'taxonomies'       => [
					'type'    => 'array',
					'default' => [],
					'items'   => [ 'type' => 'string' ],
				],
				'skip_title'       => [
					'type'    => 'boolean',
					'default' => true,
				],
				'skip_description' => [
					'type'    => 'boolean',
					'default' => true,
				],
			],
		] );
	}

	/**
	 * Number of items to process per chunk. Not exposed in the UI; override with the `slim_seo_bulk_ai_batch_size` filter.
	 *
	 * @return int Between 1 and self::MAX_BATCH (inclusive).
	 */
	private function get_effective_batch_size(): int {
		$batch_size = (int) apply_filters( 'slim_seo_bulk_ai_batch_size', 10 );

		return max( 1, min( self::MAX_BATCH, $batch_size ) );
	}

	/**
	 * Process a single chunk of bulk AI generation.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function process_chunk( WP_REST_Request $request ) {
		$t0 = microtime( true );

		$this->field       = 'description' === $request->get_param( 'field' ) ? 'description' : 'title';
		$this->retry_after = 0;
		$this->entries     = [];
		$this->stats       = [
			'success' => 0,
			'skipped' => 0,
			'errors'  => 0,
		];

		$offset = max( 0, (int) $request->get_param( 'offset' ) );
		$phase  = in_array( $request->get_param( 'phase' ), [ 'posts', 'terms' ], true )
			? $request->get_param( 'phase' )
			: 'posts';

		$post_types = array_filter( array_map( 'sanitize_key', (array) $request->get_param( 'post_types' ) ) );
		$taxonomies = array_filter( array_map( 'sanitize_key', (array) $request->get_param( 'taxonomies' ) ) );

		$skip = [
			'title'       => (bool) $request->get_param( 'skip_title' ),
			'description' => (bool) $request->get_param( 'skip_description' ),
		];

		if ( empty( $post_types ) && empty( $taxonomies ) ) {
			return new WP_Error(
				'slim_seo_bulk_ai_input',
				__( 'Please select at least one content type to generate meta data for.', 'slim-seo' ),
				[ 'status' => 400 ]
			);
		}

		// If we start in 'posts' with none selected, skip straight to terms — the early guard above ensures taxonomies is non-empty here.
		if ( 'posts' === $phase && empty( $post_types ) ) {
			$phase       = 'terms';
			$offset      = 0;
			$this->field = 'title';
		}

		$next = 'posts' === $phase
			? $this->run_posts_chunk( $post_types, $offset, $skip )
			: $this->run_terms_chunk( $taxonomies, $offset, $skip );

		$response = [
			'done'        => $next['done'],
			'next_phase'  => $next['next_phase'],
			'next_offset' => $next['next_offset'],
			'next_field'  => $this->retry_after ? $this->field : 'title',
			'elapsed_ms'  => (int) round( ( microtime( true ) - $t0 ) * 1000 ),
			'batch_stats' => $this->stats,
			'log_entries' => $this->entries,
		];

		if ( $this->retry_after ) {
			$response['rate_limited'] = true;
			$response['retry_after']  = $this->retry_after;
		}

		return new WP_REST_Response( $response );
	}

	/**
	 * Process one chunk of posts and return where the next chunk starts.
	 *
	 * @phpstan-impure
	 */
	private function run_posts_chunk( array $post_types, int $offset, array $skip ): array {
		$query = new WP_Query( [
			'post_type'              => $post_types,
			'post_status'            => 'any',
			'posts_per_page'         => $this->get_effective_batch_size(),
			'offset'                 => $offset,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		] );

		if ( ! $query->have_posts() ) {
			$this->log( 'info', 'batch', 'System', __( 'No more posts to process.', 'slim-seo' ) );
			return [
				'next_phase'  => 'terms',
				'next_offset' => 0,
				'done'        => false,
			];
		}

		foreach ( $query->posts as $post_id ) {
			$this->process_post( (int) $post_id, $skip );
			if ( $this->retry_after ) {
				break;
			}
			++$offset;
		}

		return [
			'next_phase'  => 'posts',
			'next_offset' => $offset,
			'done'        => false,
		];
	}

	/**
	 * Process one chunk of terms and return where the next chunk starts.
	 *
	 * @phpstan-impure
	 */
	private function run_terms_chunk( array $taxonomies, int $offset, array $skip ): array {
		$done = [
			'next_phase'  => 'terms',
			'next_offset' => $offset,
			'done'        => true,
		];

		if ( empty( $taxonomies ) ) {
			return $done;
		}

		$terms = get_terms( [
			'taxonomy'   => $taxonomies,
			'hide_empty' => false,
			'number'     => $this->get_effective_batch_size(),
			'offset'     => $offset,
			'orderby'    => 'term_id',
			'order'      => 'ASC',
		] );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			$this->log( 'info', 'batch', 'System', __( 'No more terms to process.', 'slim-seo' ) );
			return $done;
		}

		foreach ( $terms as $term ) {
			$this->process_term( $term, $skip );
			if ( $this->retry_after ) {
				break;
			}
			++$offset;
		}

		return [
			'next_phase'  => 'terms',
			'next_offset' => $offset,
			'done'        => false,
		];
	}

	private function process_post( int $post_id, array $skip ): void {
		if ( ! get_post( $post_id ) ) {
			$this->field = 'title';
			++$this->stats['errors'];
			$this->log( 'error', 'post', (string) $post_id, __( 'Post not found, skipping.', 'slim-seo' ) );
			return;
		}

		$this->process_item( 'post', $post_id, get_the_title( $post_id ), '', $skip );
	}

	private function process_term( WP_Term $term, array $skip ): void {
		$content = wp_strip_all_tags( (string) term_description( $term->term_id ) );

		$this->process_item( 'term', $term->term_id, $term->name, $content ?: $term->name, $skip );
	}

	/**
	 * Generate the missing title and description for a post or a term.
	 *
	 * @param string $type    Object type: post or term.
	 * @param int    $id      Object ID.
	 * @param string $name    Post title or term name.
	 * @param string $content Content sent to the AI.
	 * @param array  $skip    Whether to keep the existing value, keyed by field.
	 */
	private function process_item( string $type, int $id, string $name, string $content, array $skip ): void {
		$messages = [
			'title'       => [
				'skip'  => __( 'Title already exists, skipped.', 'slim-seo' ),
				/* translators: %s: generated title */
				'ok'    => __( 'Title: %s', 'slim-seo' ),
				/* translators: %s: error message */
				'error' => __( 'Could not generate title: %s', 'slim-seo' ),
			],
			'description' => [
				'skip'  => __( 'Description already exists, skipped.', 'slim-seo' ),
				/* translators: %s: generated description */
				'ok'    => __( 'Description: %s', 'slim-seo' ),
				/* translators: %s: error message */
				'error' => __( 'Could not generate description: %s', 'slim-seo' ),
			],
		];

		$data = get_metadata( $type, $id, 'slim_seo', true );
		$data = is_array( $data ) ? $data : [];

		// Only the first item of a resumed chunk can start at the description.
		$fields      = 'description' === $this->field ? [ 'description' ] : [ 'title', 'description' ];
		$this->field = 'title';

		foreach ( $fields as $field ) {
			$existing = $data[ $field ] ?? '';

			if ( $skip[ $field ] && $existing ) {
				++$this->stats['skipped'];
				$this->log( 'skip', $type, $name, $messages[ $field ]['skip'] );
				continue;
			}

			$request = new WP_REST_Request( 'POST' );
			$request->set_body_params( [
				'title'            => 'title' === $field ? $name : '',
				'content'          => $content,
				'object'           => [
					'type' => $type,
					'ID'   => $id,
				],
				'type'             => $field,
				'previousMetaByAI' => $existing,
			] );
			$result = ( new AI() )->generate( $request );

			if ( ! empty( $result['rate_limited'] ) ) {
				$this->retry_after = $result['retry_after'];
				$this->field       = $field;
				break;
			}

			$message = $result['message'] ?? __( 'Unknown error', 'slim-seo' );

			if ( 'success' === ( $result['status'] ?? '' ) ) {
				++$this->stats['success'];
				$data[ $field ] = $message;
				$this->log( 'ok', $type, $name, sprintf( $messages[ $field ]['ok'], $message ) );
			} else {
				++$this->stats['errors'];
				$this->log( 'error', $type, $name, sprintf( $messages[ $field ]['error'], $message ) );
			}
		}

		$data = array_filter( $data );

		if ( $data ) {
			update_metadata( $type, $id, 'slim_seo', $data );
		} else {
			delete_metadata( $type, $id, 'slim_seo' );
		}
	}

	private function log( string $level, string $scope, string $ref, string $message ): void {
		$this->entries[] = [
			'time'    => current_time( 'H:i:s' ),
			'level'   => strtoupper( $level ),
			'scope'   => $scope,
			'ref'     => $ref,
			'message' => $message,
		];
	}
}
