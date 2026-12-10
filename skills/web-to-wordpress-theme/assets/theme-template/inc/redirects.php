<?php
/**
 * 301 desde las URL del sitio anterior (p. ej. /empresa.html) a las páginas nuevas, para no
 * perder posicionamiento. Complete el mapa con las URL reales del sitio original; las rutas
 * van sin barra inicial y en minúsculas.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = strtolower( trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ) ); // phpcs:ignore
	$map  = apply_filters( '__pfx___redirects', array(
		'index.html' => '/',
		// 'sobre-nosotros.html' => '/empresa/',
	) );
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
} );
