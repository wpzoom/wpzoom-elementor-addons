<?php
/**
 * Academica: Events Calendar. Prints [academica_calendar] from the free Academica Companion plugin, which renders the Events Calendar block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Calendar extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-calendar';
	}

	public function get_title() {
		return esc_html__( 'Events Calendar', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-calendar';
	}

	protected function shortcode() {
		return 'academica_calendar';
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
			'heading'  => self::heading_field( 2 ),
		);
	}
}
