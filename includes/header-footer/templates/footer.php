<?php
/**
 * Footer and page end, in place of the footer.php of a theme without builder support.
 *
 * @package WPZOOM_Elementor_Addons
 */

defined( 'ABSPATH' ) || exit;

\WPZOOM_Elementor_Addons\Header_Footer::instance()->render( 'footer' );
?>
</div><!-- #page -->
<?php wp_footer(); ?>
</body>
</html>
