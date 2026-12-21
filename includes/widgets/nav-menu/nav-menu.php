<?php
/**
 * Nav Menu widget (Header & Footer builder).
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * A WordPress menu with dropdowns, and a mobile menu below a breakpoint.
 */
class Nav_Menu extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wpzoom-elementor-addons-nav-menu';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Nav Menu', 'wpzoom-elementor-addons' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-nav-menu';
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
		return array( 'menu', 'nav', 'navigation', 'header', 'hamburger', 'mobile' );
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
	 * Menus to choose from.
	 *
	 * @return array term_id => name
	 */
	private function get_menus() {
		$options = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$options[ (string) $menu->term_id ] = $menu->name;
		}
		return $options;
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->register_menu_controls();
		$this->register_mobile_controls();
		$this->register_item_style_controls();
		$this->register_dropdown_style_controls();
		$this->register_mobile_style_controls();
	}

	/**
	 * Content: menu.
	 *
	 * @return void
	 */
	private function register_menu_controls() {
		$this->start_controls_section(
			'section_menu',
			array(
				'label' => esc_html__( 'Menu', 'wpzoom-elementor-addons' ),
			)
		);

		$menus     = $this->get_menus();
		$locations = get_registered_nav_menus();

		if ( $menus ) {
			$this->add_control(
				'menu',
				array(
					'label'       => esc_html__( 'Menu', 'wpzoom-elementor-addons' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => array( '' => esc_html__( 'The menu in a theme location', 'wpzoom-elementor-addons' ) ) + $menus,
					'default'     => '',
					'description' => sprintf(
						/* translators: %s: link to Appearance > Menus. */
						esc_html__( 'Edit your menus in %s.', 'wpzoom-elementor-addons' ),
						'<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank">' . esc_html__( 'Appearance > Menus', 'wpzoom-elementor-addons' ) . '</a>'
					),
				)
			);

			if ( $locations ) {
				$this->add_control(
					'location',
					array(
						'label'     => esc_html__( 'Theme Location', 'wpzoom-elementor-addons' ),
						'type'      => Controls_Manager::SELECT,
						'options'   => $locations,
						'default'   => isset( $locations['primary'] ) ? 'primary' : (string) array_key_first( $locations ),
						'condition' => array( 'menu' => '' ),
					)
				);
			}
		} else {
			$this->add_control(
				'menu_missing',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => sprintf(
						/* translators: %s: link to Appearance > Menus. */
						esc_html__( 'There are no menus yet. Create one in %s.', 'wpzoom-elementor-addons' ),
						'<a href="' . esc_url( admin_url( 'nav-menus.php?action=edit&menu=0' ) ) . '" target="_blank">' . esc_html__( 'Appearance > Menus', 'wpzoom-elementor-addons' ) . '</a>'
					),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				)
			);
		}

		$this->add_control(
			'layout',
			array(
				'label'     => esc_html__( 'Layout', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'horizontal',
				'separator' => 'before',
				'options'   => array(
					'horizontal' => esc_html__( 'Horizontal', 'wpzoom-elementor-addons' ),
					'vertical'   => esc_html__( 'Vertical', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => esc_html__( 'Alignment', 'wpzoom-elementor-addons' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'   => array(
						'title' => esc_html__( 'Left', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'  => array(
						'title' => esc_html__( 'Center', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'     => array(
						'title' => esc_html__( 'Right', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-right',
					),
					'between' => array(
						'title' => esc_html__( 'Spread', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors_dictionary' => array(
					'start'   => '--wpz-nav-justify: flex-start; --wpz-nav-align-items: flex-start;',
					'center'  => '--wpz-nav-justify: center; --wpz-nav-align-items: center;',
					'end'     => '--wpz-nav-justify: flex-end; --wpz-nav-align-items: flex-end;',
					'between' => '--wpz-nav-justify: space-between; --wpz-nav-align-items: stretch;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .wpz-nav-menu' => '{{VALUE}}',
				),
			)
		);

		$this->add_control(
			'pointer',
			array(
				'label'   => esc_html__( 'Hover Effect', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'underline',
				'options' => array(
					'underline' => esc_html__( 'Underline', 'wpzoom-elementor-addons' ),
					'none'      => esc_html__( 'Color only', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_control(
			'indicator',
			array(
				'label'       => esc_html__( 'Submenu Arrow', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'The arrow next to items with a submenu. The mobile menu always shows it.', 'wpzoom-elementor-addons' ),
				'condition'   => array( 'layout' => 'horizontal' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content: mobile menu.
	 *
	 * @return void
	 */
	private function register_mobile_controls() {
		$this->start_controls_section(
			'section_mobile',
			array(
				'label'     => esc_html__( 'Mobile Menu', 'wpzoom-elementor-addons' ),
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_control(
			'breakpoint',
			array(
				'label'   => esc_html__( 'Show the Menu Button On', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tablet',
				'options' => array(
					'tablet' => esc_html__( 'Tablets and phones', 'wpzoom-elementor-addons' ),
					'mobile' => esc_html__( 'Phones', 'wpzoom-elementor-addons' ),
					'always' => esc_html__( 'All screens', 'wpzoom-elementor-addons' ),
					'none'   => esc_html__( 'Never', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_control(
			'mobile_style',
			array(
				'label'     => esc_html__( 'Menu Opens As', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'offcanvas',
				'options'   => array(
					'offcanvas' => esc_html__( 'Side panel', 'wpzoom-elementor-addons' ),
					'dropdown'  => esc_html__( 'Dropdown', 'wpzoom-elementor-addons' ),
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'panel_side',
			array(
				'label'     => esc_html__( 'Panel Side', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => esc_html__( 'Right', 'wpzoom-elementor-addons' ),
					'left'  => esc_html__( 'Left', 'wpzoom-elementor-addons' ),
				),
				'condition' => array(
					'breakpoint!'  => 'none',
					'mobile_style' => 'offcanvas',
				),
			)
		);

		$this->add_control(
			'toggle_align',
			array(
				'label'     => esc_html__( 'Button Alignment', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'end',
				'options'   => array(
					'start'  => array(
						'title' => esc_html__( 'Left', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => esc_html__( 'Right', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'toggle_label',
			array(
				'label'       => esc_html__( 'Button Text', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Menu', 'wpzoom-elementor-addons' ),
				'description' => esc_html__( 'Optional text next to the menu icon.', 'wpzoom-elementor-addons' ),
				'condition'   => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: menu items.
	 *
	 * @return void
	 */
	private function register_item_style_controls() {
		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => esc_html__( 'Menu Items', 'wpzoom-elementor-addons' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$top = '{{WRAPPER}} .wpz-nav-menu:not(.wpz-nav-menu--collapsed) .wpz-nav-menu__list > li';
		// Submenus of a vertical menu (footer columns) look like the items above them.
		$vsub = '{{WRAPPER}} .wpz-nav-menu--vertical .sub-menu';

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typography',
				'selector' => $top . ' > a, ' . $vsub . ' a',
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => esc_html__( 'Space Between', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-nav-menu' => '--wpz-nav-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_padding_y',
			array(
				'label'      => esc_html__( 'Item Height (Padding)', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-nav-menu--horizontal:not(.wpz-nav-menu--collapsed) .wpz-nav-menu__list > li > a' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'horizontal' ),
			)
		);

		$this->start_controls_tabs( 'item_colors' );

		$this->start_controls_tab(
			'item_colors_normal',
			array( 'label' => esc_html__( 'Normal', 'wpzoom-elementor-addons' ) )
		);

		$this->add_control(
			'item_color',
			array(
				'label'     => esc_html__( 'Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$top . ' > a, ' . $top . ' > .wpz-nav-menu__sub-toggle, ' . $vsub . ' a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'item_colors_hover',
			array( 'label' => esc_html__( 'Hover', 'wpzoom-elementor-addons' ) )
		);

		$this->add_control(
			'item_color_hover',
			array(
				'label'     => esc_html__( 'Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$top . ' > a:hover, ' . $top . ' > a:focus-visible, ' . $top . ':hover > .wpz-nav-menu__sub-toggle, ' . $vsub . ' a:hover, ' . $vsub . ' a:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'item_colors_active',
			array( 'label' => esc_html__( 'Active', 'wpzoom-elementor-addons' ) )
		);

		$this->add_control(
			'item_color_active',
			array(
				'label'     => esc_html__( 'Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$top . '.current-menu-item > a, ' . $top . '.current-menu-ancestor > a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'pointer_color',
			array(
				'label'     => esc_html__( 'Underline Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .wpz-nav-menu--underline .wpz-nav-menu__list > li > a::after' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'pointer' => 'underline' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: dropdowns.
	 *
	 * @return void
	 */
	private function register_dropdown_style_controls() {
		$this->start_controls_section(
			'section_style_dropdown',
			array(
				'label'     => esc_html__( 'Dropdowns', 'wpzoom-elementor-addons' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$sub = '{{WRAPPER}} .wpz-nav-menu--horizontal:not(.wpz-nav-menu--collapsed) .sub-menu';

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'dropdown_typography',
				'selector' => $sub . ' a',
			)
		);

		$this->add_control(
			'dropdown_bg',
			array(
				'label'     => esc_html__( 'Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$sub => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_color',
			array(
				'label'     => esc_html__( 'Text Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$sub . ' a, ' . $sub . ' .wpz-nav-menu__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_color_hover',
			array(
				'label'     => esc_html__( 'Hover Text Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$sub . ' a:hover, ' . $sub . ' a:focus-visible, ' . $sub . ' .current-menu-item > a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_bg_hover',
			array(
				'label'     => esc_html__( 'Hover Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$sub . ' a:hover, ' . $sub . ' a:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_width',
			array(
				'label'      => esc_html__( 'Width', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 140,
						'max' => 400,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-nav-menu' => '--wpz-nav-sub-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'dropdown_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 24,
					),
				),
				'selectors'  => array(
					$sub => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'dropdown_shadow',
				'selector' => $sub,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: mobile menu.
	 *
	 * @return void
	 */
	private function register_mobile_style_controls() {
		$this->start_controls_section(
			'section_style_mobile',
			array(
				'label'     => esc_html__( 'Mobile Menu', 'wpzoom-elementor-addons' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout'      => 'horizontal',
					'breakpoint!' => 'none',
				),
			)
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => esc_html__( 'Menu Button Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-nav-menu__toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_size',
			array(
				'label'      => esc_html__( 'Menu Button Size', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 14,
						'max' => 60,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-nav-menu__toggle' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => esc_html__( 'Menu Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .wpz-nav-menu--collapsed .wpz-nav-menu__panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_color',
			array(
				'label'     => esc_html__( 'Menu Text Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-nav-menu' => '--wpz-nav-panel-color: {{VALUE}};',
					'{{WRAPPER}} .wpz-nav-menu--collapsed .wpz-nav-menu__close' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_divider',
			array(
				'label'     => esc_html__( 'Divider Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-nav-menu' => '--wpz-nav-divider: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'panel_typography',
				'selector' => '{{WRAPPER}} .wpz-nav-menu--collapsed .wpz-nav-menu__list > li > a',
			)
		);

		$this->add_control(
			'panel_width',
			array(
				'label'      => esc_html__( 'Menu Width', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 220,
						'max' => 600,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-nav-menu' => '--wpz-nav-panel-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Inline SVG icon.
	 *
	 * @param string $name menu|close|chevron.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'menu'    => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
			'close'   => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
			'chevron' => '<polyline points="6 9 12 15 18 9"/>',
		);
		return '<svg class="wpz-hf-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Add the submenu arrow button after the links of items with a submenu.
	 *
	 * @param string    $item_output Item HTML.
	 * @param \WP_Post  $item        Menu item.
	 * @param int       $depth       Depth.
	 * @param \stdClass $args        wp_nav_menu() arguments.
	 * @return string
	 */
	public function add_submenu_toggle( $item_output, $item, $depth, $args ) {
		if ( ! is_object( $args ) || empty( $args->menu_class ) || false === strpos( $args->menu_class, 'wpz-nav-menu__list' ) ) {
			return $item_output;
		}

		if ( in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
			$item_output .= sprintf(
				'<button type="button" class="wpz-nav-menu__sub-toggle wpz-hf-button-reset" aria-expanded="false"><span class="wpz-hf-sr-only">%1$s</span>%2$s</button>',
				/* translators: %s: menu item title. */
				esc_html( sprintf( __( 'Show submenu for %s', 'wpzoom-elementor-addons' ), wp_strip_all_tags( $item->title ) ) ),
				self::icon( 'chevron' )
			);
		}

		return $item_output;
	}

	/**
	 * Breakpoint width in pixels.
	 *
	 * @param string $breakpoint tablet|mobile.
	 * @return int
	 */
	private function breakpoint_width( $breakpoint ) {
		$default = 'mobile' === $breakpoint ? 767 : 1024;
		$manager = isset( Plugin::$instance->breakpoints ) ? Plugin::$instance->breakpoints : null;
		if ( $manager && method_exists( $manager, 'get_breakpoints' ) ) {
			$active = $manager->get_breakpoints( $breakpoint );
			if ( $active && method_exists( $active, 'get_value' ) ) {
				return (int) $active->get_value();
			}
		}
		return $default;
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$menus    = $this->get_menus();

		$menu_id = isset( $settings['menu'] ) ? (string) $settings['menu'] : '';
		if ( '' === $menu_id ) {
			// The menu assigned to a theme location (the default, also used by the library templates).
			$location  = isset( $settings['location'] ) && '' !== $settings['location'] ? $settings['location'] : 'primary';
			$assigned  = get_nav_menu_locations();
			$menu_id   = isset( $assigned[ $location ] ) ? (string) $assigned[ $location ] : '';
		}
		if ( ! isset( $menus[ $menu_id ] ) ) {
			// No menu there, or a menu that was deleted: the first menu, so the widget is never empty.
			$menu_id = $menus ? (string) array_key_first( $menus ) : '';
		}

		if ( '' === $menu_id ) {
			if ( Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'Create a menu in Appearance > Menus, then pick it here.', 'wpzoom-elementor-addons' ) . '</div>';
			}
			return;
		}

		$layout     = isset( $settings['layout'] ) && 'vertical' === $settings['layout'] ? 'vertical' : 'horizontal';
		$breakpoint = 'vertical' === $layout ? 'none' : ( isset( $settings['breakpoint'] ) ? $settings['breakpoint'] : 'tablet' );
		if ( ! in_array( $breakpoint, array( 'tablet', 'mobile', 'always', 'none' ), true ) ) {
			$breakpoint = 'tablet';
		}
		$mobile_style = isset( $settings['mobile_style'] ) && 'dropdown' === $settings['mobile_style'] ? 'dropdown' : 'offcanvas';
		$toggle_align = isset( $settings['toggle_align'] ) && in_array( $settings['toggle_align'], array( 'start', 'center', 'end' ), true ) ? $settings['toggle_align'] : 'end';

		add_filter( 'walker_nav_menu_start_el', array( $this, 'add_submenu_toggle' ), 10, 4 );
		$list = wp_nav_menu(
			array(
				'menu'        => (int) $menu_id,
				'container'   => false,
				'menu_class'  => 'wpz-nav-menu__list',
				'menu_id'     => 'wpz-nav-menu-list-' . $this->get_id(),
				'fallback_cb' => '__return_empty_string',
				'echo'        => false,
				'depth'       => 0,
			)
		);
		remove_filter( 'walker_nav_menu_start_el', array( $this, 'add_submenu_toggle' ), 10 );

		if ( ! $list ) {
			if ( Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'This menu has no items yet.', 'wpzoom-elementor-addons' ) . '</div>';
			}
			return;
		}

		$classes = array(
			'wpz-nav-menu',
			'wpz-nav-menu--' . $layout,
			'wpz-nav-menu--bp-' . $breakpoint,
			'wpz-nav-menu--' . $mobile_style,
			'wpz-nav-menu--toggle-' . $toggle_align,
		);
		if ( isset( $settings['pointer'] ) && 'underline' === $settings['pointer'] ) {
			$classes[] = 'wpz-nav-menu--underline';
		}
		// With an Active color, the current item keeps it over a transparent header.
		if ( ! empty( $settings['item_color_active'] ) ) {
			$classes[] = 'wpz-nav-menu--active-color';
		}
		if ( 'horizontal' === $layout && isset( $settings['indicator'] ) && 'yes' !== $settings['indicator'] ) {
			$classes[] = 'wpz-nav-menu--no-indicator';
		}
		if ( 'offcanvas' === $mobile_style && isset( $settings['panel_side'] ) && 'left' === $settings['panel_side'] ) {
			$classes[] = 'wpz-nav-menu--panel-left';
		}

		$width = in_array( $breakpoint, array( 'tablet', 'mobile' ), true ) ? $this->breakpoint_width( $breakpoint ) : 0;

		$toggle_justify = array(
			'start'  => 'flex-start',
			'center' => 'center',
			'end'    => 'flex-end',
		);

		$panel_id = 'wpz-nav-menu-panel-' . $this->get_id();
		$label    = isset( $settings['toggle_label'] ) ? trim( (string) $settings['toggle_label'] ) : '';
		$menu     = wp_get_nav_menu_object( (int) $menu_id );

		?>
		<nav class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-breakpoint="<?php echo esc_attr( $width ); ?>" style="--wpz-nav-toggle-justify: <?php echo esc_attr( $toggle_justify[ $toggle_align ] ); ?>;" aria-label="<?php echo esc_attr( $menu ? $menu->name : __( 'Menu', 'wpzoom-elementor-addons' ) ); ?>">
			<?php if ( 'none' !== $breakpoint ) : ?>
				<button type="button" class="wpz-nav-menu__toggle wpz-hf-button-reset" aria-expanded="false" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
					<?php echo self::icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( '' !== $label ) : ?>
						<span class="wpz-nav-menu__toggle-label"><?php echo esc_html( $label ); ?></span>
					<?php else : ?>
						<span class="wpz-hf-sr-only"><?php esc_html_e( 'Menu', 'wpzoom-elementor-addons' ); ?></span>
					<?php endif; ?>
				</button>
			<?php endif; ?>
			<div class="wpz-nav-menu__panel" id="<?php echo esc_attr( $panel_id ); ?>">
				<?php if ( 'none' !== $breakpoint && 'offcanvas' === $mobile_style ) : ?>
					<button type="button" class="wpz-nav-menu__close wpz-hf-button-reset">
						<?php echo self::icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="wpz-hf-sr-only"><?php esc_html_e( 'Close menu', 'wpzoom-elementor-addons' ); ?></span>
					</button>
				<?php endif; ?>
				<?php echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu() output. ?>
			</div>
			<?php if ( 'none' !== $breakpoint && 'offcanvas' === $mobile_style ) : ?>
				<div class="wpz-nav-menu__overlay"></div>
			<?php endif; ?>
		</nav>
		<?php
	}
}
