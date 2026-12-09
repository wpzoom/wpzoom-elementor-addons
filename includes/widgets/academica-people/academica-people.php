<?php
/**
 * Academica: People Directory. Prints [academica_people] from the free Academica Companion plugin, which renders the People Directory block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_People extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-people';
	}

	public function get_title() {
		return esc_html__( 'People Directory', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-person';
	}

	protected function shortcode() {
		return 'academica_people';
	}

	protected function plugin() {
		return 'companion';
	}

	protected function fields() {
		return array(
			'department' => array(
				'att'     => 'department',
				'label'   => esc_html__( 'Department', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => self::term_options( 'academica_department', esc_html__( 'All departments', 'wpzoom-elementor-addons' ) ),
			),
			'columns'    => array(
				'att'     => 'columns',
				'label'   => esc_html__( 'Columns', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
			),
			'search'     => self::switch_field( 'search', esc_html__( 'Show search', 'wpzoom-elementor-addons' ), true ),
			'filter'     => self::switch_field( 'filter', esc_html__( 'Show department filter', 'wpzoom-elementor-addons' ), true ),
		);
	}
}
