<?php
/**
 * Search widget (Header & Footer builder).
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * A search form, or a search icon that opens a full-screen search.
 */
class Header_Search extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wpzoom-elementor-addons-header-search';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Search', 'wpzoom-elementor-addons' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'wpzoom-elementor-addons-header-footer' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'search', 'form', 'header', 'find' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'wpzoom-elementor-hf' );
	}

	/**
	 * Script dependencies.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'wpzoom-elementor-hf' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_search',
			array(
				'label' => esc_html__( 'Search', 'wpzoom-elementor-addons' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Layout', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'toggle',
				'options' => array(
					'toggle' => esc_html__( 'Icon, opens a full-screen search', 'wpzoom-elementor-addons' ),
					'form'   => esc_html__( 'Search field', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_control(
			'placeholder',
			array(
				'label'   => esc_html__( 'Placeholder', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Search…', 'wpzoom-elementor-addons' ),
			)
		);

		$this->add_control(
			'products_only',
			array(
				'label'       => esc_html__( 'Search Products Only', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Needs WooCommerce.', 'wpzoom-elementor-addons' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => esc_html__( 'Left', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'Right', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .wpz-search' => '--wpz-search-justify: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icon',
			array(
				'label'     => esc_html__( 'Icon', 'wpzoom-elementor-addons' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'toggle' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search__toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_color_hover',
			array(
				'label'     => esc_html__( 'Hover Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search__toggle:hover, {{WRAPPER}} .wpz-search__toggle:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Size', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 48,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-search__toggle' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'icon_bg',
			array(
				'label'     => esc_html__( 'Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search__toggle' => 'background-color: {{VALUE}}; border-radius: 50%; width: var(--wpz-search-box, 2.2em); height: var(--wpz-search-box, 2.2em); padding: 0;',
				),
			)
		);

		$this->add_control(
			'icon_bg_hover',
			array(
				'label'     => esc_html__( 'Hover Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search__toggle:hover, {{WRAPPER}} .wpz-search__toggle:focus-visible' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'icon_bg!' => '' ),
			)
		);

		$this->add_responsive_control(
			'icon_box',
			array(
				'label'      => esc_html__( 'Background Size', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-search' => '--wpz-search-box: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'icon_bg!' => '' ),
			)
		);

		$this->add_control(
			'overlay_bg',
			array(
				'label'     => esc_html__( 'Full-Screen Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .wpz-search__overlay' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => esc_html__( 'Full-Screen Text Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search__overlay .wpz-search__input, {{WRAPPER}} .wpz-search__overlay .wpz-search__submit, {{WRAPPER}} .wpz-search__close' => 'color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_form',
			array(
				'label'     => esc_html__( 'Search Field', 'wpzoom-elementor-addons' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'form' ),
			)
		);

		$this->add_responsive_control(
			'form_width',
			array(
				'label'      => esc_html__( 'Width', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 800,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'form_height',
			array(
				'label'      => esc_html__( 'Height', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 30,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__input, {{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__submit' => 'height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__submit' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'input_typography',
				'selector' => '{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__input',
			)
		);

		$this->add_control(
			'input_bg',
			array(
				'label'     => esc_html__( 'Field Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__input' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_color',
			array(
				'label'     => esc_html__( 'Field Text Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__input' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_border',
			array(
				'label'     => esc_html__( 'Border Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__input' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => esc_html__( 'Button Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__submit' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => esc_html__( 'Button Icon Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__submit' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'form_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__input' => 'border-radius: {{SIZE}}{{UNIT}} 0 0 {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .wpz-search > .wpz-search__form .wpz-search__submit' => 'border-radius: 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0;',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Search icon.
	 *
	 * @return string
	 */
	private static function search_icon() {
		return '<svg class="wpz-hf-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>';
	}

	/**
	 * The search form.
	 *
	 * @param array  $settings Settings.
	 * @param string $input_id Input ID.
	 * @return string
	 */
	private function form_html( $settings, $input_id ) {
		$products = ! empty( $settings['products_only'] ) && 'yes' === $settings['products_only'] && class_exists( 'WooCommerce' );

		return sprintf(
			'<form role="search" method="get" class="wpz-search__form" action="%1$s">
				<label class="wpz-hf-sr-only" for="%2$s">%3$s</label>
				<input type="search" id="%2$s" class="wpz-search__input" name="s" value="%4$s" placeholder="%5$s">
				%6$s
				<button type="submit" class="wpz-search__submit wpz-hf-button-reset">%7$s<span class="wpz-hf-sr-only">%8$s</span></button>
			</form>',
			esc_url( home_url( '/' ) ),
			esc_attr( $input_id ),
			esc_html__( 'Search for:', 'wpzoom-elementor-addons' ),
			esc_attr( get_search_query() ),
			esc_attr( isset( $settings['placeholder'] ) ? $settings['placeholder'] : '' ),
			$products ? '<input type="hidden" name="post_type" value="product">' : '',
			self::search_icon(),
			esc_html__( 'Search', 'wpzoom-elementor-addons' )
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$layout   = isset( $settings['layout'] ) && 'form' === $settings['layout'] ? 'form' : 'toggle';
		$input_id = 'wpz-search-' . $this->get_id();

		if ( 'form' === $layout ) {
			echo '<div class="wpz-search wpz-search--form">' . $this->form_html( $settings, $input_id ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in form_html().
			return;
		}

		$overlay_id = 'wpz-search-overlay-' . $this->get_id();
		?>
		<div class="wpz-search wpz-search--toggle">
			<button type="button" class="wpz-search__toggle wpz-hf-button-reset" aria-expanded="false" aria-controls="<?php echo esc_attr( $overlay_id ); ?>">
				<?php echo self::search_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="wpz-hf-sr-only"><?php esc_html_e( 'Open search', 'wpzoom-elementor-addons' ); ?></span>
			</button>
			<div class="wpz-search__overlay" id="<?php echo esc_attr( $overlay_id ); ?>" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search', 'wpzoom-elementor-addons' ); ?>" hidden>
				<button type="button" class="wpz-search__close wpz-hf-button-reset">
					<?php echo Nav_Menu::icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="wpz-hf-sr-only"><?php esc_html_e( 'Close search', 'wpzoom-elementor-addons' ); ?></span>
				</button>
				<?php echo $this->form_html( $settings, $input_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in form_html(). ?>
			</div>
		</div>
		<?php
	}
}
