<?php
/**
 * Header & Footer builder: loader and the function themes call.
 *
 * @package WPZOOM_Elementor_Addons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-header-footer.php';

\WPZOOM_Elementor_Addons\Header_Footer::instance();

if ( ! function_exists( 'wpzoom_elementor_hf_render' ) ) {
	/**
	 * Print the header or footer built with WPZOOM Elementor Addons, when one applies to the page.
	 *
	 * Themes that declare `add_theme_support( 'wpzoom-elementor-header-footer' )` call this in
	 * header.php and footer.php and print their own header or footer when it returns false.
	 *
	 * @param string $location header|footer.
	 * @return bool Whether a header or footer was printed.
	 */
	function wpzoom_elementor_hf_render( $location ) {
		return \WPZOOM_Elementor_Addons\Header_Footer::instance()->render( $location );
	}
}
