<?php
/**
 * Admin view: templates.
 *
 * Templates are powered by Elementor's native saved templates. This page
 * surfaces the relevant types and a quick link to the Elementor library.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$library_url = admin_url( 'edit.php?post_type=elementor_library' );
$elementor   = did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
?>
<div class="wrap stcwb-wrap">
	<h1><?php esc_html_e( 'Ganexa Woo Builder — Templates', 'stc-woo-builder' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Build reusable Product Card, Category and Popup templates with Elementor, then drop them anywhere on your site.', 'stc-woo-builder' ); ?>
	</p>

	<div class="stcwb-widget-grid">
		<div class="stcwb-widget-card">
			<span class="stcwb-widget-card__icon"><i class="eicon-products" aria-hidden="true"></i></span>
			<h3><?php esc_html_e( 'Product Card Templates', 'stc-woo-builder' ); ?></h3>
			<p><?php esc_html_e( 'Design a card with the STC Product Grid, save it as an Elementor template and reuse it across pages.', 'stc-woo-builder' ); ?></p>
		</div>
		<div class="stcwb-widget-card">
			<span class="stcwb-widget-card__icon"><i class="eicon-product-categories" aria-hidden="true"></i></span>
			<h3><?php esc_html_e( 'Category Templates', 'stc-woo-builder' ); ?></h3>
			<p><?php esc_html_e( 'Save category layouts built with the STC Product Categories widget.', 'stc-woo-builder' ); ?></p>
		</div>
		<div class="stcwb-widget-card">
			<span class="stcwb-widget-card__icon"><i class="eicon-popup" aria-hidden="true"></i></span>
			<h3><?php esc_html_e( 'Popup Templates', 'stc-woo-builder' ); ?></h3>
			<p><?php esc_html_e( 'Customize the enquiry and quick view popups, or build new popups with Elementor Pro.', 'stc-woo-builder' ); ?></p>
		</div>
	</div>

	<?php if ( $elementor ) : ?>
		<p style="margin-top:20px;">
			<a href="<?php echo esc_url( $library_url ); ?>" class="button button-primary"><?php esc_html_e( 'Open Elementor Templates Library', 'stc-woo-builder' ); ?></a>
		</p>
	<?php else : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Activate Elementor to manage templates.', 'stc-woo-builder' ); ?></p></div>
	<?php endif; ?>
</div>
