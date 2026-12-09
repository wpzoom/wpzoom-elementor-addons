<?php
/**
 * Academica: Log In Box. Prints [academica_login] from Academica PRO, which renders the Log In Box block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Login extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-login';
	}

	public function get_title() {
		return esc_html__( 'Log In Box', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-lock-user';
	}

	protected function shortcode() {
		return 'academica_login';
	}

	protected function fields() {
		return array(
			'title'   => array(
				'att'         => 'title',
				'label'       => esc_html__( 'Title', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Log in', 'wpzoom-elementor-addons' ),
			),
			'heading' => self::heading_field( 3 ),
		);
	}
}
