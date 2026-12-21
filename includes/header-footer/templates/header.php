<?php
/**
 * Page head and header, in place of the header.php of a theme without builder support.
 *
 * @package WPZOOM_Elementor_Addons
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="wpz-hf-skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'wpzoom-elementor-addons' ); ?></a>
<div id="page" class="site wpz-hf-site">
<?php \WPZOOM_Elementor_Addons\Header_Footer::instance()->render( 'header' ); ?>
