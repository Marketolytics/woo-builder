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
		$popup_title = Settings::get( 'popup_title', __( 'Product Enquiry', 'stc-woo-builder' ) );
		$submit_text = Settings::get( 'submit_text', __( 'Send Enquiry', 'stc-woo-builder' ) );

		// Field configuration.
		$name_label    = Settings::get( 'name_label', __( 'Name', 'stc-woo-builder' ) );
		$mobile_label  = Settings::get( 'mobile_label', __( 'Mobile Number', 'stc-woo-builder' ) );
		$email_label   = Settings::get( 'email_label', __( 'Email', 'stc-woo-builder' ) );
		$message_label = Settings::get( 'message_label', __( 'Message', 'stc-woo-builder' ) );

		$show_product  = 'yes' === Settings::get( 'form_show_product', 'yes' );
		$show_email    = 'yes' === Settings::get( 'form_show_email', 'yes' );
		$req_email     = 'yes' === Settings::get( 'form_require_email', 'no' );
		$show_message  = 'yes' === Settings::get( 'form_show_message', 'yes' );
		$req_message   = 'yes' === Settings::get( 'form_require_message', 'no' );
		$show_consent  = 'yes' === Settings::get( 'form_show_consent', 'no' );
		$consent_text  = Settings::get( 'form_consent_text', __( 'I agree to be contacted regarding this enquiry.', 'stc-woo-builder' ) );

		$optional = ' <span class="stcwb-optional">' . esc_html__( '(optional)', 'stc-woo-builder' ) . '</span>';
		$required = ' <span class="stcwb-req">*</span>';
		?>
		<!-- STC Enquiry Popup -->
		<div class="stcwb-modal" id="stcwb-enquiry-modal" role="dialog" aria-modal="true" aria-labelledby="stcwb-enquiry-title" hidden>
			<div class="stcwb-modal__overlay" data-stcwb-close="1"></div>
			<div class="stcwb-modal__dialog stcwb-modal__dialog--enquiry">
				<button type="button" class="stcwb-modal__close" data-stcwb-close="1" aria-label="<?php esc_attr_e( 'Close', 'stc-woo-builder' ); ?>">&times;</button>
				<h2 class="stcwb-modal__title" id="stcwb-enquiry-title"><?php echo esc_html( (string) $popup_title ); ?></h2>

				<?php if ( $show_product ) : ?>
					<div class="stcwb-enquiry-product">
						<span class="stcwb-enquiry-product__name"></span>
						<span class="stcwb-enquiry-product__sku"></span>
					</div>
				<?php endif; ?>

				<form class="stcwb-enquiry-form" novalidate>
					<?php // Hidden product context fields (auto-filled, never user-editable). ?>
					<input type="hidden" name="product_id" value="" />
					<input type="hidden" name="product_name" value="" />
					<input type="hidden" name="product_sku" value="" />
					<input type="hidden" name="product_url" value="" />
					<?php // Honeypot (hidden from real users) + render timestamp for bot timing check. ?>
					<input type="text" name="stcwb_hp" class="stcwb-hp" tabindex="-1" autocomplete="off" aria-hidden="true" />
					<input type="hidden" name="stcwb_ts" value="<?php echo esc_attr( (string) time() ); ?>" />

					<div class="stcwb-field">
						<label for="stcwb-name"><?php echo esc_html( (string) $name_label ); ?><?php echo $required; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
						<input type="text" id="stcwb-name" name="customer_name" autocomplete="name" required />
					</div>

					<div class="stcwb-field">
						<label for="stcwb-mobile"><?php echo esc_html( (string) $mobile_label ); ?><?php echo $required; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
						<input type="tel" id="stcwb-mobile" name="mobile" autocomplete="tel" inputmode="tel" required />
					</div>

					<?php if ( $show_email ) : ?>
						<div class="stcwb-field">
							<label for="stcwb-email"><?php echo esc_html( (string) $email_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $req_email ? $required : $optional; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
							<input type="email" id="stcwb-email" name="email" autocomplete="email" <?php echo $req_email ? 'required' : ''; ?> />
						</div>
					<?php endif; ?>

					<?php if ( $show_message ) : ?>
						<div class="stcwb-field">
							<label for="stcwb-message"><?php echo esc_html( (string) $message_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $req_message ? $required : $optional; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
							<textarea id="stcwb-message" name="message" rows="3" <?php echo $req_message ? 'required' : ''; ?>></textarea>
						</div>
					<?php endif; ?>

					<?php if ( $show_consent ) : ?>
						<div class="stcwb-field stcwb-field--consent">
							<label class="stcwb-consent">
								<input type="checkbox" name="consent" value="yes" required />
								<span><?php echo esc_html( (string) $consent_text ); ?><?php echo $required; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							</label>
						</div>
					<?php endif; ?>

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
