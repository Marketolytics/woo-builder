<?php
/**
 * Admin view: single enquiry detail.
 *
 * Expects $enquiry (object|null) and $id (int) in scope.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var object|null $enquiry */
$back_url = menu_page_url( 'stcwb-enquiries', false );

if ( empty( $enquiry ) ) {
	echo '<div class="wrap"><h1>' . esc_html__( 'Enquiry', 'stc-woo-builder' ) . '</h1>';
	echo '<p>' . esc_html__( 'Enquiry not found.', 'stc-woo-builder' ) . '</p>';
	echo '<a href="' . esc_url( $back_url ) . '" class="button">' . esc_html__( 'Back', 'stc-woo-builder' ) . '</a></div>';
	return;
}

$ts        = strtotime( (string) $enquiry->created_at );
$date_disp = $ts ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) : '';

$status_action = add_query_arg(
	array( 'page' => 'stcwb-enquiries', 'action' => 'set_status', 'enquiry' => (int) $enquiry->id ),
	admin_url( 'admin.php' )
);

$rows = array(
	__( 'Product', 'stc-woo-builder' )       => $enquiry->product_name,
	__( 'SKU', 'stc-woo-builder' )           => $enquiry->sku,
	__( 'Product URL', 'stc-woo-builder' )   => $enquiry->product_url,
	__( 'Customer Name', 'stc-woo-builder' ) => $enquiry->customer_name,
	__( 'Mobile', 'stc-woo-builder' )        => $enquiry->mobile,
	__( 'Email', 'stc-woo-builder' )         => $enquiry->email,
	__( 'Message', 'stc-woo-builder' )       => $enquiry->message,
	__( 'IP Address', 'stc-woo-builder' )    => $enquiry->ip_address,
	__( 'Date', 'stc-woo-builder' )          => $date_disp,
);
?>
<div class="wrap stcwb-wrap">
	<h1 class="wp-heading-inline">
		<?php
		/* translators: %d: enquiry id */
		printf( esc_html__( 'Enquiry #%d', 'stc-woo-builder' ), (int) $enquiry->id );
		?>
	</h1>
	<a href="<?php echo esc_url( $back_url ); ?>" class="page-title-action"><?php esc_html_e( 'Back to list', 'stc-woo-builder' ); ?></a>
	<hr class="wp-header-end" />

	<div class="stcwb-detail">
		<table class="form-table" role="presentation">
			<tbody>
			<?php foreach ( $rows as $label => $value ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( (string) $label ); ?></th>
					<td>
						<?php
						$value = (string) $value;
						if ( '' === $value ) {
							echo '&mdash;';
						} elseif ( filter_var( $value, FILTER_VALIDATE_URL ) ) {
							echo '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html( $value ) . '</a>';
						} elseif ( is_email( $value ) ) {
							echo '<a href="mailto:' . esc_attr( $value ) . '">' . esc_html( $value ) . '</a>';
						} else {
							echo nl2br( esc_html( $value ) );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'stc-woo-builder' ); ?></th>
				<td>
					<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="stcwb-status-form">
						<input type="hidden" name="page" value="stcwb-enquiries" />
						<input type="hidden" name="action" value="set_status" />
						<input type="hidden" name="enquiry" value="<?php echo esc_attr( (string) $enquiry->id ); ?>" />
						<?php wp_nonce_field( 'stcwb_status_' . (int) $enquiry->id, '_wpnonce' ); ?>
						<select name="new_status">
							<?php
							$statuses = array(
								'new'       => __( 'New', 'stc-woo-builder' ),
								'read'      => __( 'Read', 'stc-woo-builder' ),
								'contacted' => __( 'Contacted', 'stc-woo-builder' ),
								'closed'    => __( 'Closed', 'stc-woo-builder' ),
							);
							foreach ( $statuses as $key => $label ) {
								printf(
									'<option value="%s"%s>%s</option>',
									esc_attr( $key ),
									selected( $enquiry->status, $key, false ),
									esc_html( $label )
								);
							}
							?>
						</select>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Update Status', 'stc-woo-builder' ); ?></button>
					</form>
				</td>
			</tr>
			</tbody>
		</table>

		<?php if ( $enquiry->mobile ) : ?>
			<p>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) $enquiry->mobile ) ); ?>" class="button">
					<?php esc_html_e( 'Call Customer', 'stc-woo-builder' ); ?>
				</a>
				<a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^0-9]/', '', (string) $enquiry->mobile ) ); ?>" target="_blank" rel="noopener" class="button">
					<?php esc_html_e( 'WhatsApp', 'stc-woo-builder' ); ?>
				</a>
			</p>
		<?php endif; ?>
	</div>
</div>
