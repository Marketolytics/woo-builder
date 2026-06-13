<?php
/**
 * Admin view: widgets overview.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$widgets = array(
	array( 'eicon-products-archive', __( 'STC Product Grid', 'stc-woo-builder' ), __( 'Queryable, fully customizable product grid with 8 layout presets, element toggles, pagination, load more and infinite scroll.', 'stc-woo-builder' ) ),
	array( 'eicon-media-carousel', __( 'STC Product Carousel', 'stc-woo-builder' ), __( 'Responsive Swiper carousel with autoplay, loop, arrows, dots, touch and RTL support.', 'stc-woo-builder' ) ),
	array( 'eicon-product-categories', __( 'STC Product Categories', 'stc-woo-builder' ), __( 'Display product categories as grid, masonry or carousel with category images.', 'stc-woo-builder' ) ),
	array( 'eicon-search', __( 'STC Product Search', 'stc-woo-builder' ), __( 'AJAX live search across product name, SKU, brand and category — no page reload.', 'stc-woo-builder' ) ),
	array( 'eicon-filter', __( 'STC Product Filter', 'stc-woo-builder' ), __( 'AJAX filtering by category, brand, tags, custom taxonomy and price. Drives any Product Grid.', 'stc-woo-builder' ) ),
	array( 'eicon-preview-medium', __( 'STC Product Quick View', 'stc-woo-builder' ), __( 'AJAX-powered popup preview showing image, description, features and the enquiry button.', 'stc-woo-builder' ) ),
	array( 'eicon-mail', __( 'STC Product Enquiry', 'stc-woo-builder' ), __( 'The “Enquire Now” button that replaces Add To Cart and opens the enquiry popup.', 'stc-woo-builder' ) ),
);

$elementor_active = did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
?>
<div class="wrap stcwb-wrap">
	<h1><?php esc_html_e( 'Ganexa Woo Builder — Widgets', 'stc-woo-builder' ); ?></h1>

	<?php if ( ! $elementor_active ) : ?>
		<div class="notice notice-warning"><p><?php esc_html_e( 'Elementor is not active. Activate Elementor to use these widgets.', 'stc-woo-builder' ); ?></p></div>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Edit any page with Elementor and look for the “Ganexa Woo Builder” category in the widget panel.', 'stc-woo-builder' ); ?></p>
	<?php endif; ?>

	<div class="stcwb-widget-grid">
		<?php foreach ( $widgets as $w ) : ?>
			<div class="stcwb-widget-card">
				<span class="stcwb-widget-card__icon"><i class="<?php echo esc_attr( $w[0] ); ?>" aria-hidden="true"></i></span>
				<h3><?php echo esc_html( $w[1] ); ?></h3>
				<p><?php echo esc_html( $w[2] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
</div>
