<?php
/**
 * STC Product Filter widget (AJAX filtering, drives a Product Grid).
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Controls_Manager;
use STCWB\Core\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX product filter (category, brand, tags, price, custom taxonomy).
 */
class Product_Filter extends Base_Widget {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-filter';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Filter', 'stc-woo-builder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-filter';
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'stcwb-frontend' );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_filter',
			array(
				'label' => __( 'Filter', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'target',
			array(
				'label'       => __( 'Target Grid ID', 'stc-woo-builder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'The Elementor widget ID of the Product Grid to filter. Leave empty to target the first grid on the page.', 'stc-woo-builder' ),
			)
		);

		$filters = array(
			'category' => __( 'Category', 'stc-woo-builder' ),
			'brand'    => __( 'Brand', 'stc-woo-builder' ),
			'tag'      => __( 'Tags', 'stc-woo-builder' ),
			'price'    => __( 'Price Range', 'stc-woo-builder' ),
		);

		foreach ( $filters as $key => $label ) {
			$this->add_control(
				'enable_' . $key,
				array(
					/* translators: %s: filter name */
					'label'        => sprintf( __( 'Enable %s Filter', 'stc-woo-builder' ), $label ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => in_array( $key, array( 'category', 'price' ), true ) ? 'yes' : '',
				)
			);
		}

		$this->add_control(
			'custom_taxonomy',
			array(
				'label'       => __( 'Custom Taxonomy Slug', 'stc-woo-builder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Adds a filter group for this taxonomy.', 'stc-woo-builder' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$target   = sanitize_text_field( (string) ( $settings['target'] ?? '' ) );
		?>
		<form class="stcwb-filter" data-stcwb-filter="1" data-target="<?php echo esc_attr( $target ); ?>">

			<?php if ( 'yes' === ( $settings['enable_category'] ?? '' ) ) : ?>
				<?php $this->render_term_group( 'product_cat', __( 'Category', 'stc-woo-builder' ), 'categories' ); ?>
			<?php endif; ?>

			<?php if ( 'yes' === ( $settings['enable_brand'] ?? '' ) ) : ?>
				<?php $this->render_term_group( Helpers::brand_taxonomy(), __( 'Brand', 'stc-woo-builder' ), 'brands' ); ?>
			<?php endif; ?>

			<?php if ( 'yes' === ( $settings['enable_tag'] ?? '' ) ) : ?>
				<?php $this->render_term_group( 'product_tag', __( 'Tags', 'stc-woo-builder' ), 'tags' ); ?>
			<?php endif; ?>

			<?php
			$custom_tax = sanitize_key( (string) ( $settings['custom_taxonomy'] ?? '' ) );
			if ( $custom_tax && taxonomy_exists( $custom_tax ) ) {
				$tax_obj = get_taxonomy( $custom_tax );
				$this->render_term_group( $custom_tax, $tax_obj ? $tax_obj->labels->singular_name : $custom_tax, 'tax_' . $custom_tax );
			}
			?>

			<?php if ( 'yes' === ( $settings['enable_price'] ?? '' ) ) : ?>
				<div class="stcwb-filter__group stcwb-filter__group--price">
					<h4 class="stcwb-filter__title"><?php esc_html_e( 'Price', 'stc-woo-builder' ); ?></h4>
					<div class="stcwb-filter__price-inputs">
						<input type="number" class="stcwb-filter__price-min" name="price_min" placeholder="<?php esc_attr_e( 'Min', 'stc-woo-builder' ); ?>" min="0" />
						<span>&ndash;</span>
						<input type="number" class="stcwb-filter__price-max" name="price_max" placeholder="<?php esc_attr_e( 'Max', 'stc-woo-builder' ); ?>" min="0" />
					</div>
				</div>
			<?php endif; ?>

			<div class="stcwb-filter__actions">
				<button type="submit" class="stcwb-filter__apply"><?php esc_html_e( 'Apply Filters', 'stc-woo-builder' ); ?></button>
				<button type="reset" class="stcwb-filter__reset"><?php esc_html_e( 'Reset', 'stc-woo-builder' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render a checkbox group for a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @param string $title    Group title.
	 * @param string $field    Field name (data key).
	 * @return void
	 */
	private function render_term_group( string $taxonomy, string $title, string $field ): void {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => 100,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}

		echo '<div class="stcwb-filter__group" data-filter-field="' . esc_attr( $field ) . '" data-taxonomy="' . esc_attr( $taxonomy ) . '">';
		echo '<h4 class="stcwb-filter__title">' . esc_html( $title ) . '</h4>';
		echo '<ul class="stcwb-filter__list">';
		foreach ( $terms as $term ) {
			printf(
				'<li><label><input type="checkbox" class="stcwb-filter__checkbox" value="%1$d" /> %2$s <span class="stcwb-filter__count">(%3$s)</span></label></li>',
				(int) $term->term_id,
				esc_html( $term->name ),
				esc_html( (string) $term->count )
			);
		}
		echo '</ul></div>';
	}
}
