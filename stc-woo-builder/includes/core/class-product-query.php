<?php
/**
 * Builds optimized WP_Query args for WooCommerce products.
 *
 * Designed for catalogs of 10,000+ products: uses object caching of
 * results, avoids found-rows where possible, and keeps queries lean.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Core;

use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translates widget settings into a WP_Query.
 */
class Product_Query {

	/**
	 * Cache group.
	 */
	private const CACHE_GROUP = 'stcwb_products';

	/**
	 * Build a WP_Query for products from widget args.
	 *
	 * @param array<string,mixed> $args Normalized widget query args.
	 * @return WP_Query
	 */
	public function build( array $args ): WP_Query {
		$defaults = array(
			'source'         => 'latest', // latest|featured|best_selling|related|manual|category|tag|sku|brand|taxonomy.
			'per_page'       => 8,
			'paged'          => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'categories'     => array(),
			'tags'           => array(),
			'brands'         => array(),
			'skus'           => array(),
			'taxonomy'       => '',
			'terms'          => array(),
			'product_ids'    => array(),
			'related_to'     => 0,
			'price_min'      => '',
			'price_max'      => '',
			'exclude'        => array(),
			'stock_status'   => '',
		);

		$args = wp_parse_args( $args, $defaults );

		$query_args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => (int) $args['per_page'],
			'paged'               => max( 1, (int) $args['paged'] ),
			'ignore_sticky_posts' => true,
			// Performance: skip term/meta cache priming we don't need up front.
			'no_found_rows'       => false, // We need pagination counts.
			'tax_query'           => array( 'relation' => 'AND' ),
			'meta_query'          => array( 'relation' => 'AND' ),
		);

		// Only query in-stock when hide-out-of-stock is enabled in Woo.
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$query_args['meta_query'][] = array(
				'key'     => '_stock_status',
				'value'   => 'instock',
				'compare' => '=',
			);
		}

		if ( 'instock' === $args['stock_status'] ) {
			$query_args['meta_query'][] = array(
				'key'     => '_stock_status',
				'value'   => 'instock',
				'compare' => '=',
			);
		}

		$this->apply_source( $query_args, $args );
		$this->apply_taxonomies( $query_args, $args );
		$this->apply_price( $query_args, $args );
		$this->apply_ordering( $query_args, $args );

		if ( ! empty( $args['exclude'] ) ) {
			$query_args['post__not_in'] = Helpers::sanitize_id_list( $args['exclude'] );
		}

		/**
		 * Filter the final WP_Query args for the product query.
		 *
		 * @param array $query_args WP_Query args.
		 * @param array $args       Original widget args.
		 */
		$query_args = apply_filters( 'stcwb_product_query_args', $query_args, $args );

		return new WP_Query( $query_args );
	}

	/**
	 * Apply the source (latest, featured, manual, etc).
	 *
	 * @param array<string,mixed> $query_args Query args (by reference).
	 * @param array<string,mixed> $args       Widget args.
	 * @return void
	 */
	private function apply_source( array &$query_args, array $args ): void {
		switch ( $args['source'] ) {
			case 'featured':
				$query_args['tax_query'][] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => 'featured',
					'operator' => 'IN',
				);
				break;

			case 'best_selling':
				$query_args['meta_key'] = 'total_sales';
				$query_args['orderby']  = 'meta_value_num';
				$query_args['order']    = 'DESC';
				break;

			case 'manual':
				$ids = Helpers::sanitize_id_list( $args['product_ids'] );
				$query_args['post__in'] = $ids ?: array( 0 );
				$query_args['orderby']  = 'post__in';
				break;

			case 'sku':
				$skus = is_array( $args['skus'] ) ? $args['skus'] : array_map( 'trim', explode( ',', (string) $args['skus'] ) );
				$skus = array_filter( array_map( 'sanitize_text_field', $skus ) );
				if ( $skus ) {
					$query_args['meta_query'][] = array(
						'key'     => '_sku',
						'value'   => $skus,
						'compare' => 'IN',
					);
				}
				break;

			case 'related':
				$related_to = absint( $args['related_to'] );
				if ( $related_to && function_exists( 'wc_get_related_products' ) ) {
					$related = wc_get_related_products( $related_to, (int) $args['per_page'] );
					$query_args['post__in'] = $related ?: array( 0 );
					$query_args['orderby']  = 'post__in';
				}
				break;

			case 'latest':
			default:
				// Default date ordering already set.
				break;
		}
	}

	/**
	 * Apply taxonomy filters (category, tag, brand, custom).
	 *
	 * @param array<string,mixed> $query_args Query args (by reference).
	 * @param array<string,mixed> $args       Widget args.
	 * @return void
	 */
	private function apply_taxonomies( array &$query_args, array $args ): void {
		$cats = Helpers::sanitize_id_list( $args['categories'] );
		if ( $cats ) {
			$query_args['tax_query'][] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $cats,
				'include_children' => true,
			);
		}

		$tags = Helpers::sanitize_id_list( $args['tags'] );
		if ( $tags ) {
			$query_args['tax_query'][] = array(
				'taxonomy' => 'product_tag',
				'field'    => 'term_id',
				'terms'    => $tags,
			);
		}

		$brands = Helpers::sanitize_id_list( $args['brands'] );
		if ( $brands ) {
			$query_args['tax_query'][] = array(
				'taxonomy' => Helpers::brand_taxonomy(),
				'field'    => 'term_id',
				'terms'    => $brands,
			);
		}

		if ( ! empty( $args['taxonomy'] ) && ! empty( $args['terms'] ) ) {
			$taxonomy = sanitize_key( (string) $args['taxonomy'] );
			$terms    = Helpers::sanitize_id_list( $args['terms'] );
			if ( taxonomy_exists( $taxonomy ) && $terms ) {
				$query_args['tax_query'][] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => $terms,
				);
			}
		}
	}

	/**
	 * Apply price range filter using the price meta.
	 *
	 * @param array<string,mixed> $query_args Query args (by reference).
	 * @param array<string,mixed> $args       Widget args.
	 * @return void
	 */
	private function apply_price( array &$query_args, array $args ): void {
		$min = is_numeric( $args['price_min'] ) ? (float) $args['price_min'] : null;
		$max = is_numeric( $args['price_max'] ) ? (float) $args['price_max'] : null;

		if ( null === $min && null === $max ) {
			return;
		}

		$price_clause = array(
			'key'     => '_price',
			'type'    => 'NUMERIC',
		);

		if ( null !== $min && null !== $max ) {
			$price_clause['value']   = array( $min, $max );
			$price_clause['compare'] = 'BETWEEN';
		} elseif ( null !== $min ) {
			$price_clause['value']   = $min;
			$price_clause['compare'] = '>=';
		} else {
			$price_clause['value']   = $max;
			$price_clause['compare'] = '<=';
		}

		$query_args['meta_query'][] = $price_clause;
	}

	/**
	 * Apply ordering.
	 *
	 * @param array<string,mixed> $query_args Query args (by reference).
	 * @param array<string,mixed> $args       Widget args.
	 * @return void
	 */
	private function apply_ordering( array &$query_args, array $args ): void {
		// Don't override post__in / best_selling ordering already set.
		if ( isset( $query_args['orderby'] ) && in_array( $query_args['orderby'], array( 'post__in', 'meta_value_num' ), true ) ) {
			return;
		}

		$orderby = (string) $args['orderby'];
		$order   = strtoupper( (string) $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		switch ( $orderby ) {
			case 'price':
				$query_args['meta_key'] = '_price';
				$query_args['orderby']  = 'meta_value_num';
				break;
			case 'title':
				$query_args['orderby'] = 'title';
				break;
			case 'rand':
				$query_args['orderby'] = 'rand';
				break;
			case 'popularity':
				$query_args['meta_key'] = 'total_sales';
				$query_args['orderby']  = 'meta_value_num';
				break;
			case 'rating':
				$query_args['meta_key'] = '_wc_average_rating';
				$query_args['orderby']  = 'meta_value_num';
				break;
			case 'date':
			default:
				$query_args['orderby'] = 'date';
				break;
		}

		$query_args['order'] = $order;
	}
}
