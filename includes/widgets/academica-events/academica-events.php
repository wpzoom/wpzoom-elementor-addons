<?php
/**
 * Academica: Upcoming Events. Prints [academica_events] from the free Academica Companion plugin, which renders the Upcoming Events block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Events extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-events';
	}

	public function get_title() {
		return esc_html__( 'Upcoming Events', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-posts-ticker';
	}

	protected function shortcode() {
		return 'academica_events';
	}

	protected function plugin() {
		return 'companion';
	}

	protected function fields() {
		return array(
			'category' => array(
				'att'     => 'category',
				'label'   => esc_html__( 'Category', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => self::term_options( 'academica_event_category', esc_html__( 'All categories', 'wpzoom-elementor-addons' ) ),
			),
			'count'    => array(
				'att'     => 'count',
				'label'   => esc_html__( 'Number of events', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 24,
			),
			'layout'   => array(
				'att'     => 'layout',
				'label'   => esc_html__( 'Layout', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'list',
				'options' => array(
					'list' => esc_html__( 'List', 'wpzoom-elementor-addons' ),
					'grid' => esc_html__( 'Grid', 'wpzoom-elementor-addons' ),
				),
			),
			'excerpt'  => self::switch_field( 'excerpt', esc_html__( 'Show the summary', 'wpzoom-elementor-addons' ), false ),
			'view_all' => self::switch_field( 'view_all', esc_html__( 'Show "View all events"', 'wpzoom-elementor-addons' ), true ),
		);
	}
}
