<?php
/**
 * STC Product Search widget (AJAX live search).
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX live search for products (name, SKU, brand, category).
 */
class Product_Search extends Base_Widget {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-search';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Search', 'stc-woo-builder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-search';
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
			'section_search',
			array(
				'label' => __( 'Search', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'placeholder',
			array(
				'label'   => __( 'Placeholder', 'stc-woo-builder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Search products…', 'stc-woo-builder' ),
			)
		);

		$this->add_control(
			'min_chars',
			array(
				'label'   => __( 'Minimum Characters', 'stc-woo-builder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 6,
			)
		);

		$this->add_control(
			'max_results',
			array(
				'label'   => __( 'Max Results', 'stc-woo-builder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 20,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_search_style',
			array(
				'label' => __( 'Style', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'input_bg',
			array(
				'label'     => __( 'Input Background', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .stcwb-search__input' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'input_radius',
			array(
				'label'      => __( 'Border Radius', 'stc-woo-builder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .stcwb-search__input' => 'border-radius: {{SIZE}}{{UNIT}};' ),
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
		$config   = array(
			'minChars'   => (int) ( $settings['min_chars'] ?? 3 ),
			'maxResults' => (int) ( $settings['max_results'] ?? 8 ),
		);
		?>
		<div class="stcwb-search" data-stcwb-search="1" data-config="<?php echo esc_attr( (string) wp_json_encode( $config ) ); ?>">
			<form class="stcwb-search__form" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
				<input type="search" name="s" class="stcwb-search__input"
					placeholder="<?php echo esc_attr( (string) ( $settings['placeholder'] ?? '' ) ); ?>"
					autocomplete="off" />
				<input type="hidden" name="post_type" value="product" />
				<button type="submit" class="stcwb-search__submit" aria-label="<?php esc_attr_e( 'Search', 'stc-woo-builder' ); ?>">
					<span class="dashicons dashicons-search"></span>
				</button>
			</form>
			<div class="stcwb-search__results" hidden></div>
		</div>
		<?php
	}
}
