<?php
/**
 * Academica: Member Account. Prints [academica_account] from Academica PRO, which renders the Account block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Account extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-account';
	}

	public function get_title() {
		return esc_html__( 'Member Account', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-user-circle-o';
	}

	protected function shortcode() {
		return 'academica_account';
	}
}
