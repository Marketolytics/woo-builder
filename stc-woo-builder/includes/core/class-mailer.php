<?php
/**
 * Email notifications for enquiries (SMTP-compatible via phpmailer hook).
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends admin notification emails and optional customer confirmations.
 */
class Mailer {

	/**
	 * Whether the SMTP hook is registered.
	 *
	 * @var bool
	 */
	private static bool $smtp_hooked = false;

	/**
	 * Send the admin notification for a new enquiry.
	 *
	 * @param array<string,mixed> $enquiry Enquiry data (already sanitized).
	 * @return bool
	 */
	public function send_admin_notification( array $enquiry ): bool {
		$this->maybe_register_smtp();

		$to = Settings::get( 'enquiry_email', get_option( 'admin_email' ) );
		$to = is_email( $to ) ? $to : get_option( 'admin_email' );

		$product_name = (string) ( $enquiry['product_name'] ?? '' );

		/* translators: %s: product name */
		$subject = sprintf( __( 'New Product Enquiry - %s', 'stc-woo-builder' ), $product_name );

		$body    = $this->build_admin_body( $enquiry );
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		// Reply-To customer when an email is provided.
		if ( ! empty( $enquiry['email'] ) && is_email( $enquiry['email'] ) ) {
			$headers[] = 'Reply-To: ' . sanitize_text_field( (string) $enquiry['customer_name'] ) . ' <' . sanitize_email( (string) $enquiry['email'] ) . '>';
		}

		/**
		 * Filter the admin notification email arguments.
		 *
		 * @param array $args Email args.
		 */
		$args = apply_filters(
			'stcwb_admin_email_args',
			array(
				'to'      => $to,
				'subject' => $subject,
				'body'    => $body,
				'headers' => $headers,
			),
			$enquiry
		);

		return wp_mail( $args['to'], $args['subject'], $args['body'], $args['headers'] );
	}

	/**
	 * Build the HTML body for the admin notification.
	 *
	 * @param array<string,mixed> $enquiry Enquiry data.
	 * @return string
	 */
	private function build_admin_body( array $enquiry ): string {
		$rows = array(
			__( 'Product Name', 'stc-woo-builder' ) => (string) ( $enquiry['product_name'] ?? '' ),
			__( 'SKU', 'stc-woo-builder' )          => (string) ( $enquiry['sku'] ?? '' ),
			__( 'Product URL', 'stc-woo-builder' )  => (string) ( $enquiry['product_url'] ?? '' ),
			__( 'Customer Name', 'stc-woo-builder' )=> (string) ( $enquiry['customer_name'] ?? '' ),
			__( 'Mobile Number', 'stc-woo-builder' )=> (string) ( $enquiry['mobile'] ?? '' ),
			__( 'Email', 'stc-woo-builder' )        => (string) ( $enquiry['email'] ?? '' ),
			__( 'Message', 'stc-woo-builder' )      => (string) ( $enquiry['message'] ?? '' ),
			__( 'Date & Time', 'stc-woo-builder' )  => current_time( 'mysql' ),
		);

		$primary = esc_attr( Settings::get( 'primary_color', '#2563eb' ) );

		ob_start();
		?>
		<div style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:0 auto;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
			<div style="background:<?php echo $primary; ?>;color:#fff;padding:20px 24px;">
				<h2 style="margin:0;font-size:18px;"><?php esc_html_e( 'New Product Enquiry', 'stc-woo-builder' ); ?></h2>
			</div>
			<table style="width:100%;border-collapse:collapse;">
				<?php foreach ( $rows as $label => $value ) : ?>
					<?php if ( '' === $value ) { continue; } ?>
					<tr>
						<td style="padding:12px 24px;font-weight:bold;color:#1e293b;border-bottom:1px solid #f1f5f9;width:35%;"><?php echo esc_html( (string) $label ); ?></td>
						<td style="padding:12px 24px;color:#334155;border-bottom:1px solid #f1f5f9;">
							<?php
							if ( filter_var( $value, FILTER_VALIDATE_URL ) ) {
								echo '<a href="' . esc_url( $value ) . '" style="color:' . $primary . ';">' . esc_html( $value ) . '</a>';
							} else {
								echo esc_html( $value );
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<div style="padding:16px 24px;background:#f8fafc;color:#94a3b8;font-size:12px;">
				<?php echo esc_html( get_bloginfo( 'name' ) ); ?> &mdash; <?php esc_html_e( 'Ganexa WooCommerce Builder', 'stc-woo-builder' ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Register the PHPMailer SMTP configuration hook if enabled in settings.
	 *
	 * @return void
	 */
	private function maybe_register_smtp(): void {
		if ( self::$smtp_hooked || 'yes' !== Settings::get( 'smtp_enabled', 'no' ) ) {
			return;
		}

		self::$smtp_hooked = true;

		add_action(
			'phpmailer_init',
			static function ( $phpmailer ): void {
				$host = Settings::get( 'smtp_host', '' );
				if ( empty( $host ) ) {
					return;
				}

				$phpmailer->isSMTP();
				$phpmailer->Host       = (string) $host;
				$phpmailer->Port       = (int) Settings::get( 'smtp_port', '587' );
				$phpmailer->SMTPSecure = (string) Settings::get( 'smtp_secure', 'tls' );

				$user = (string) Settings::get( 'smtp_user', '' );
				$pass = (string) Settings::get( 'smtp_pass', '' );

				if ( '' !== $user ) {
					$phpmailer->SMTPAuth = true;
					$phpmailer->Username = $user;
					$phpmailer->Password = $pass;
				}

				$from_email = (string) Settings::get( 'smtp_from_email', get_option( 'admin_email' ) );
				$from_name  = (string) Settings::get( 'smtp_from_name', get_bloginfo( 'name' ) );

				if ( is_email( $from_email ) ) {
					$phpmailer->setFrom( $from_email, $from_name );
				}
			}
		);
	}
}
