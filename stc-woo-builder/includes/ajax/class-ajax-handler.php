<?php
/**
 * Central AJAX router for frontend actions.
 *
 * All handlers verify the shared nonce and sanitize input before use.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Ajax;

use STCWB\Core\Helpers;
use STCWB\Core\Mailer;
use STCWB\Core\Product_Query;
use STCWB\Core\Settings;
use STCWB\Database\Enquiry_Repository;
use STCWB\Integrations\Woo_Integration;
use STCWB\Templates\Card_Renderer;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles all wp_ajax_* endpoints.
 */
class Ajax_Handler {

	/**
	 * Register AJAX actions (both logged-in and guest).
	 *
	 * @return void
	 */
	public function register(): void {
		$actions = array(
			'stcwb_submit_enquiry' => 'submit_enquiry',
			'stcwb_search'         => 'search',
			'stcwb_filter'         => 'filter',
			'stcwb_quick_view'     => 'quick_view',
			'stcwb_load_more'      => 'load_more',
		);

		foreach ( $actions as $action => $method ) {
			add_action( "wp_ajax_{$action}", array( $this, $method ) );
			add_action( "wp_ajax_nopriv_{$action}", array( $this, $method ) );
		}
	}

	/**
	 * Guard: verify nonce or bail with JSON error.
	 *
	 * @return void
	 */
	private function verify(): void {
		if ( ! Helpers::verify_ajax_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'stc-woo-builder' ) ), 403 );
		}
	}

	/* ---------------------------------------------------------------------
	 * ENQUIRY SUBMISSION.
	 * ------------------------------------------------------------------ */

	/**
	 * Handle an enquiry form submission.
	 *
	 * @return void
	 */
	public function submit_enquiry(): void {
		$this->verify();

		$ip = Helpers::get_client_ip();

		// Rate limiting: cap submissions per IP to curb spam / abuse.
		if ( $this->is_rate_limited( $ip ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many enquiries from your network. Please try again later.', 'stc-woo-builder' ) ), 429 );
		}

		// Honeypot: if the hidden field is filled, treat as spam (silent success).
		if ( ! empty( $_POST['stcwb_hp'] ) ) {
			wp_send_json_success( array( 'message' => (string) Settings::get( 'success_message', __( 'Thank you!', 'stc-woo-builder' ) ) ) );
		}

		// Timing check: forms submitted in under 2 seconds are almost certainly bots.
		$ts = isset( $_POST['stcwb_ts'] ) ? absint( wp_unslash( $_POST['stcwb_ts'] ) ) : 0;
		if ( $ts > 0 && ( time() - $ts ) < 2 ) {
			wp_send_json_success( array( 'message' => (string) Settings::get( 'success_message', __( 'Thank you!', 'stc-woo-builder' ) ) ) );
		}

		$product_id    = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$customer_name = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['customer_name'] ) ) : '';
		$mobile        = isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['mobile'] ) ) : '';
		$email         = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$message       = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['message'] ) ) : '';
		$consent       = ! empty( $_POST['consent'] );

		// Field configuration (mirrors the admin Settings → Enquiry Form Fields).
		$show_email   = 'yes' === Settings::get( 'form_show_email', 'yes' );
		$req_email    = 'yes' === Settings::get( 'form_require_email', 'no' );
		$show_message = 'yes' === Settings::get( 'form_show_message', 'yes' );
		$req_message  = 'yes' === Settings::get( 'form_require_message', 'no' );
		$show_consent = 'yes' === Settings::get( 'form_show_consent', 'no' );

		// Validation (always: name + mobile; conditionally: email/message/consent).
		$errors = array();
		if ( '' === $customer_name ) {
			$errors[] = __( 'Please enter your name.', 'stc-woo-builder' );
		}
		if ( ! Helpers::is_valid_mobile( $mobile ) ) {
			$errors[] = __( 'Please enter a valid mobile number.', 'stc-woo-builder' );
		}
		if ( $show_email && '' !== $email && ! is_email( $email ) ) {
			$errors[] = __( 'Please enter a valid email address.', 'stc-woo-builder' );
		}
		if ( $show_email && $req_email && '' === $email ) {
			$errors[] = __( 'Please enter your email address.', 'stc-woo-builder' );
		}
		if ( $show_message && $req_message && '' === $message ) {
			$errors[] = __( 'Please enter a message.', 'stc-woo-builder' );
		}
		if ( $show_consent && ! $consent ) {
			$errors[] = __( 'Please accept the consent checkbox to continue.', 'stc-woo-builder' );
		}

		if ( $errors ) {
			wp_send_json_error( array( 'message' => implode( ' ', $errors ) ), 422 );
		}

		// Discard values for hidden fields so disabled fields can't be injected.
		if ( ! $show_email ) {
			$email = '';
		}
		if ( ! $show_message ) {
			$message = '';
		}

		// Resolve product details server-side (don't trust posted name/sku).
		$product_name = '';
		$sku          = '';
		$product_url  = '';

		if ( $product_id ) {
			$product = wc_get_product( $product_id );
			if ( $product instanceof WC_Product ) {
				$product_name = $product->get_name();
				$sku          = (string) $product->get_sku();
				$product_url  = (string) get_permalink( $product_id );
			}
		}

		$enquiry = array(
			'product_id'    => $product_id,
			'product_name'  => $product_name,
			'sku'           => $sku,
			'product_url'   => $product_url,
			'customer_name' => $customer_name,
			'mobile'        => $mobile,
			'email'         => $email,
			'message'       => $message,
			'ip_address'    => $ip,
		);

		$repo        = new Enquiry_Repository();
		$enquiry_id  = $repo->create( $enquiry );

		if ( ! $enquiry_id ) {
			wp_send_json_error( array( 'message' => __( 'Could not save your enquiry. Please try again.', 'stc-woo-builder' ) ), 500 );
		}

		// Record this submission against the IP for rate limiting.
		$this->record_submission( $ip );

		// Notify admin (failure to email should not block the success response).
		( new Mailer() )->send_admin_notification( $enquiry );

		/**
		 * Fires after an enquiry has been stored and emailed.
		 *
		 * @param int   $enquiry_id Inserted enquiry ID.
		 * @param array $enquiry    Enquiry data.
		 */
		do_action( 'stcwb_enquiry_created', $enquiry_id, $enquiry );

		wp_send_json_success(
			array(
				'message' => (string) Settings::get( 'success_message', __( 'Thank you! Your enquiry has been sent.', 'stc-woo-builder' ) ),
				'id'      => $enquiry_id,
			)
		);
	}

	/**
	 * Whether the given IP has exceeded the allowed enquiry rate.
	 *
	 * Defaults to 5 submissions per 10 minutes; both values are filterable.
	 *
	 * @param string $ip Client IP.
	 * @return bool
	 */
	private function is_rate_limited( string $ip ): bool {
		if ( '' === $ip ) {
			return false;
		}

		/** Maximum submissions allowed within the window. */
		$max = (int) apply_filters( 'stcwb_enquiry_rate_limit_max', 5 );
		if ( $max <= 0 ) {
			return false;
		}

		$count = (int) get_transient( $this->rate_key( $ip ) );

		return $count >= $max;
	}

	/**
	 * Increment the submission counter for an IP within the rate window.
	 *
	 * @param string $ip Client IP.
	 * @return void
	 */
	private function record_submission( string $ip ): void {
		if ( '' === $ip ) {
			return;
		}

		/** Rate window in seconds. */
		$window = (int) apply_filters( 'stcwb_enquiry_rate_limit_window', 10 * MINUTE_IN_SECONDS );
		$key    = $this->rate_key( $ip );
		$count  = (int) get_transient( $key );

		set_transient( $key, $count + 1, $window );
	}

	/**
	 * Build the transient key for an IP's rate counter.
	 *
	 * @param string $ip Client IP.
	 * @return string
	 */
	private function rate_key( string $ip ): string {
		return 'stcwb_rl_' . md5( $ip );
	}

	/* ---------------------------------------------------------------------
	 * LIVE SEARCH.
	 * ------------------------------------------------------------------ */

	/**
	 * AJAX live product search (name, SKU, brand, category).
	 *
	 * @return void
	 */
	public function search(): void {
		$this->verify();

		$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['term'] ) ) : '';
		$max  = isset( $_POST['max'] ) ? min( 20, absint( wp_unslash( $_POST['max'] ) ) ) : 8;

		if ( strlen( $term ) < 2 ) {
			wp_send_json_success( array( 'results' => array() ) );
		}

		// Search by SKU / title via WP_Query, plus by brand & category term match.
		$ids = array();

		// 1) Title + SKU search.
		$by_text = new \WP_Query(
			array(
				'post_type'           => 'product',
				'post_status'         => 'publish',
				'posts_per_page'      => $max,
				's'                   => $term,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$ids = array_merge( $ids, $by_text->posts );

		// 2) SKU LIKE search via meta.
		$by_sku = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => $max,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => '_sku',
						'value'   => $term,
						'compare' => 'LIKE',
					),
				),
			)
		);
		$ids = array_merge( $ids, $by_sku->posts );

		$ids = array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), 0, $max );

		$results = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$results[] = array(
				'id'        => $id,
				'name'      => $product->get_name(),
				'sku'       => (string) $product->get_sku(),
				'price'     => $product->get_price_html(),
				'url'       => get_permalink( $id ),
				'thumbnail' => get_the_post_thumbnail_url( $id, 'thumbnail' ) ?: wc_placeholder_img_src( 'thumbnail' ),
			);
		}

		wp_send_json_success( array( 'results' => $results ) );
	}

	/* ---------------------------------------------------------------------
	 * FILTER + LOAD MORE (shared grid renderer).
	 * ------------------------------------------------------------------ */

	/**
	 * AJAX filter — re-query products and return rendered cards.
	 *
	 * @return void
	 */
	public function filter(): void {
		$this->verify();
		$this->render_grid_response();
	}

	/**
	 * AJAX load more / infinite scroll — next page of cards.
	 *
	 * @return void
	 */
	public function load_more(): void {
		$this->verify();
		$this->render_grid_response();
	}

	/**
	 * Shared: read config + filters from request, query, render cards, return JSON.
	 *
	 * @return void
	 */
	private function render_grid_response(): void {
		$config = $this->read_json_param( 'config' );
		$paged  = isset( $_POST['page'] ) ? max( 1, absint( wp_unslash( $_POST['page'] ) ) ) : 1;

		$query_args = isset( $config['query'] ) && is_array( $config['query'] ) ? $config['query'] : array();
		$card       = isset( $config['card'] ) && is_array( $config['card'] ) ? $config['card'] : array();

		$query_args['paged'] = $paged;

		// Merge live filter selections (sanitized).
		$filters = $this->read_json_param( 'filters' );
		if ( $filters ) {
			$query_args = $this->merge_filters( $query_args, $filters );
		}

		$query = ( new Product_Query() )->build( $this->sanitize_query_args( $query_args ) );

		$html = '';
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$product = wc_get_product( get_the_ID() );
				if ( $product instanceof WC_Product ) {
					$html .= Card_Renderer::render( $product, $this->sanitize_card_settings( $card ) );
				}
			}
			wp_reset_postdata();
		}

		wp_send_json_success(
			array(
				'html'     => $html,
				'page'     => $paged,
				'maxPages' => (int) $query->max_num_pages,
				'found'    => (int) $query->found_posts,
			)
		);
	}

	/**
	 * Merge sanitized filter selections into query args.
	 *
	 * @param array<string,mixed> $query_args Base args.
	 * @param array<string,mixed> $filters    Filter selections.
	 * @return array<string,mixed>
	 */
	private function merge_filters( array $query_args, array $filters ): array {
		if ( ! empty( $filters['categories'] ) ) {
			$query_args['source']     = 'category';
			$query_args['categories'] = Helpers::sanitize_id_list( $filters['categories'] );
		}
		if ( ! empty( $filters['brands'] ) ) {
			$query_args['brands'] = Helpers::sanitize_id_list( $filters['brands'] );
		}
		if ( ! empty( $filters['tags'] ) ) {
			$query_args['tags'] = Helpers::sanitize_id_list( $filters['tags'] );
		}
		if ( isset( $filters['price_min'] ) && '' !== $filters['price_min'] ) {
			$query_args['price_min'] = (float) $filters['price_min'];
		}
		if ( isset( $filters['price_max'] ) && '' !== $filters['price_max'] ) {
			$query_args['price_max'] = (float) $filters['price_max'];
		}
		// Custom taxonomy filters arrive as tax_<slug>.
		foreach ( $filters as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'tax_' ) && $value ) {
				$query_args['taxonomy'] = sanitize_key( substr( (string) $key, 4 ) );
				$query_args['terms']    = Helpers::sanitize_id_list( $value );
			}
		}
		return $query_args;
	}

	/* ---------------------------------------------------------------------
	 * QUICK VIEW.
	 * ------------------------------------------------------------------ */

	/**
	 * AJAX quick view — return product preview HTML.
	 *
	 * @return void
	 */
	public function quick_view(): void {
		$this->verify();

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product instanceof WC_Product ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'stc-woo-builder' ) ), 404 );
		}

		$data = Woo_Integration::get_product_data( $product );

		ob_start();
		?>
		<div class="stcwb-qv">
			<div class="stcwb-qv__media">
				<?php
				if ( $data['image_id'] ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo wp_get_attachment_image( (int) $data['image_id'], 'large', false, array( 'class' => 'stcwb-qv__image' ) );
				} else {
					echo '<img class="stcwb-qv__image" src="' . esc_url( wc_placeholder_img_src( 'large' ) ) . '" alt="" />';
				}
				?>
			</div>
			<div class="stcwb-qv__content">
				<h2 class="stcwb-qv__title"><?php echo esc_html( (string) $data['name'] ); ?></h2>
				<?php if ( $data['sku'] ) : ?>
					<div class="stcwb-qv__sku"><?php esc_html_e( 'SKU:', 'stc-woo-builder' ); ?> <?php echo esc_html( (string) $data['sku'] ); ?></div>
				<?php endif; ?>
				<?php echo Helpers::rating_html( (float) $data['rating'], (int) $data['review_count'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div class="stcwb-qv__price"><?php echo wp_kses_post( (string) $data['price_html'] ); ?></div>
				<div class="stcwb-qv__desc"><?php echo wp_kses_post( (string) $data['short_description'] ); ?></div>
				<?php if ( ! empty( $data['features'] ) ) : ?>
					<ul class="stcwb-qv__features">
						<?php foreach ( $data['features'] as $feature ) : ?>
							<li><?php echo esc_html( (string) $feature ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo Woo_Integration::enquiry_button_html( $product );
				?>
			</div>
		</div>
		<?php
		$html = (string) ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}

	/* ---------------------------------------------------------------------
	 * SANITIZERS / HELPERS.
	 * ------------------------------------------------------------------ */

	/**
	 * Read a JSON-encoded request param into an array.
	 *
	 * @param string $key Param name.
	 * @return array<string,mixed>
	 */
	private function read_json_param( string $key ): array {
		if ( empty( $_POST[ $key ] ) ) {
			return array();
		}
		$raw     = wp_unslash( (string) $_POST[ $key ] );
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Sanitize query args coming from the client config.
	 *
	 * @param array<string,mixed> $args Raw args.
	 * @return array<string,mixed>
	 */
	private function sanitize_query_args( array $args ): array {
		return array(
			'source'      => isset( $args['source'] ) ? sanitize_key( (string) $args['source'] ) : 'latest',
			'per_page'    => isset( $args['per_page'] ) ? max( 1, min( 100, (int) $args['per_page'] ) ) : 8,
			'paged'       => isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1,
			'orderby'     => isset( $args['orderby'] ) ? sanitize_key( (string) $args['orderby'] ) : 'date',
			'order'       => isset( $args['order'] ) && 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC',
			'categories'  => Helpers::sanitize_id_list( $args['categories'] ?? array() ),
			'tags'        => Helpers::sanitize_id_list( $args['tags'] ?? array() ),
			'brands'      => Helpers::sanitize_id_list( $args['brands'] ?? array() ),
			'skus'        => isset( $args['skus'] ) ? sanitize_text_field( (string) $args['skus'] ) : '',
			'taxonomy'    => isset( $args['taxonomy'] ) ? sanitize_key( (string) $args['taxonomy'] ) : '',
			'terms'       => Helpers::sanitize_id_list( $args['terms'] ?? array() ),
			'product_ids' => isset( $args['product_ids'] ) ? sanitize_text_field( (string) $args['product_ids'] ) : '',
			'related_to'  => isset( $args['related_to'] ) ? absint( $args['related_to'] ) : 0,
			'price_min'   => isset( $args['price_min'] ) && is_numeric( $args['price_min'] ) ? (float) $args['price_min'] : '',
			'price_max'   => isset( $args['price_max'] ) && is_numeric( $args['price_max'] ) ? (float) $args['price_max'] : '',
		);
	}

	/**
	 * Sanitize card settings from the client config.
	 *
	 * @param array<string,mixed> $card Raw card config.
	 * @return array<string,mixed>
	 */
	private function sanitize_card_settings( array $card ): array {
		$clean = array(
			'layout'     => isset( $card['layout'] ) ? sanitize_html_class( (string) $card['layout'] ) : 'layout-1',
			'image_size' => isset( $card['image_size'] ) ? sanitize_key( (string) $card['image_size'] ) : 'woocommerce_thumbnail',
		);

		foreach ( Card_Renderer::ELEMENTS as $el ) {
			$key           = 'show_' . $el;
			$clean[ $key ] = ( isset( $card[ $key ] ) && 'yes' === $card[ $key ] ) ? 'yes' : '';
		}

		if ( ! empty( $card['element_order'] ) && is_array( $card['element_order'] ) ) {
			$clean['element_order'] = array_map( 'sanitize_key', $card['element_order'] );
		}

		return $clean;
	}
}
