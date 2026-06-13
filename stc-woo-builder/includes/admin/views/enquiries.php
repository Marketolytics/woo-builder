<?php
/**
 * Admin view: enquiries list table.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

use STCWB\Admin\Enquiries_List_Table;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$table = new Enquiries_List_Table();
$table->prepare_items();

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['s'] ) ) : '';
$status = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['status'] ) ) : '';
$notice = isset( $_GET['stcwb_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['stcwb_notice'] ) ) : '';
// phpcs:enable

$export_url = wp_nonce_url(
	add_query_arg(
		array(
			'action' => 'stcwb_export_csv',
			's'      => $search,
			'status' => $status,
		),
		admin_url( 'admin-post.php' )
	),
	'stcwb_export_csv'
);
?>
<div class="wrap stcwb-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Product Enquiries', 'stc-woo-builder' ); ?></h1>
	<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action"><?php esc_html_e( 'Export CSV', 'stc-woo-builder' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( 'deleted' === $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Enquiry(ies) deleted.', 'stc-woo-builder' ); ?></p></div>
	<?php elseif ( 'updated' === $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Enquiry updated.', 'stc-woo-builder' ); ?></p></div>
	<?php endif; ?>

	<?php $table->views(); ?>

	<form method="get">
		<input type="hidden" name="page" value="stcwb-enquiries" />
		<?php if ( $status ) : ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
		<?php endif; ?>
		<?php $table->search_box( __( 'Search Enquiries', 'stc-woo-builder' ), 'stcwb-enquiry-search' ); ?>
	</form>

	<form method="post">
		<?php
		wp_nonce_field( 'bulk-enquiries' );
		$table->display();
		?>
	</form>
</div>
