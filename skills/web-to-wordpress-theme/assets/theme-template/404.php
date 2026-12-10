<?php
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="wrap prose">
	<h1><?php esc_html_e( 'Página no encontrada', '__THEME_SLUG__' ); ?></h1>
	<p><?php esc_html_e( 'La dirección no existe o cambió de lugar.', '__THEME_SLUG__' ); ?></p>
	<p><?php echo __pfx___button( __( 'Volver al inicio', '__THEME_SLUG__' ), home_url( '/' ) ); // phpcs:ignore ?></p>
</main>
<?php
get_footer();
