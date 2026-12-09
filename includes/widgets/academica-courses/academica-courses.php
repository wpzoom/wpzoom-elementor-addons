<?php
/**
 * Academica: Courses. Prints [academica_courses] from Academica PRO, which renders the Course List block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Courses extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-courses';
	}

	public function get_title() {
		return esc_html__( 'Courses', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-post-list';
	}

	protected function shortcode() {
		return 'academica_courses';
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
			'level'      => array(
				'att'     => 'level',
				'label'   => esc_html__( 'Level', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => self::term_options( 'academica_course_level', esc_html__( 'All levels', 'wpzoom-elementor-addons' ) ),
			),
			'count'      => array(
				'att'     => 'count',
				'label'   => esc_html__( 'Number of courses', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 6,
				'min'     => 1,
				'max'     => 50,
			),
			'excerpt'    => self::switch_field( 'excerpt', esc_html__( 'Show the summary', 'wpzoom-elementor-addons' ), true ),
			'heading'    => self::heading_field( 3 ),
		);
	}
}
