<?php
/**
 * Frontend output: global enquiry popup + quick view modal markup.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Frontend;

use STCWB\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Injects the shared modal containers into the footer once per page.
 */
class Frontend {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_footer', array( $this, 'render_modals' ) );
	}

	/**
	 * Render the enquiry popup + quick view modal shells.
	 *
	 * @return void
	 */
	public function render_modals(): void {
		$popup_title  = Settings::get( 'popup_title', __( 'Product Enquiry', 'stc-woo-builder' ) );
		$submit_text  = Settings::get( 'submit_text', __( 'Send Enquiry', 'stc-woo-builder' ) );
		?>
		<!-- STC Enquiry Popup -->
		<div class="stcwb-modal" id="stcwb-enquiry-modal" role="dialog" aria-modal="true" aria-labelledby="stcwb-enquiry-title" hidden>
			<div class="stcwb-modal__overlay" data-stcwb-close="1"></div>
			<div class="stcwb-modal__dialog stcwb-modal__dialog--enquiry">
				<button type="button" class="stcwb-modal__close" data-stcwb-close="1" aria-label="<?php esc_attr_e( 'Close', 'stc-woo-builder' ); ?>">&times;</button>
				<h2 class="stcwb-modal__title" id="stcwb-enquiry-title"><?php echo esc_html( (string) $popup_title ); ?></h2>

				<div class="stcwb-enquiry-product">
					<span class="stcwb-enquiry-product__name"></span>
					<span class="stcwb-enquiry-product__sku"></span>
				</div>

				<form class="stcwb-enquiry-form" novalidate>
					<?php // Hidden product context fields. ?>
					<input type="hidden" name="product_id" value="" />
					<input type="hidden" name="product_name" value="" />
					<input type="hidden" name="product_sku" value="" />
					<input type="hidden" name="product_url" value="" />
					<?php // Honeypot (hidden from real users). ?>
					<input type="text" name="stcwb_hp" class="stcwb-hp" tabindex="-1" autocomplete="off" aria-hidden="true" />

					<div class="stcwb-field">
						<label for="stcwb-name"><?php esc_html_e( 'Name', 'stc-woo-builder' ); ?> <span class="stcwb-req">*</span></label>
						<input type="text" id="stcwb-name" name="customer_name" required />
					</div>

					<div class="stcwb-field">
						<label for="stcwb-mobile"><?php esc_html_e( 'Mobile Number', 'stc-woo-builder' ); ?> <span class="stcwb-req">*</span></label>
						<input type="tel" id="stcwb-mobile" name="mobile" required />
					</div>

					<div class="stcwb-field">
						<label for="stcwb-email"><?php esc_html_e( 'Email (optional)', 'stc-woo-builder' ); ?></label>
						<input type="email" id="stcwb-email" name="email" />
					</div>

					<div class="stcwb-field">
						<label for="stcwb-message"><?php esc_html_e( 'Message (optional)', 'stc-woo-builder' ); ?></label>
						<textarea id="stcwb-message" name="message" rows="3"></textarea>
					</div>

					<div class="stcwb-form__feedback" role="alert" aria-live="polite"></div>

					<button type="submit" class="stcwb-submit-btn"><?php echo esc_html( (string) $submit_text ); ?></button>
				</form>
			</div>
		</div>

		<!-- STC Quick View Modal -->
		<div class="stcwb-modal" id="stcwb-quickview-modal" role="dialog" aria-modal="true" hidden>
			<div class="stcwb-modal__overlay" data-stcwb-close="1"></div>
			<div class="stcwb-modal__dialog stcwb-modal__dialog--qv">
				<button type="button" class="stcwb-modal__close" data-stcwb-close="1" aria-label="<?php esc_attr_e( 'Close', 'stc-woo-builder' ); ?>">&times;</button>
				<div class="stcwb-modal__body"><span class="stcwb-spinner"></span></div>
			</div>
		</div>
		<?php
	}
}
