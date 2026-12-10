<?php
/**
 * Carbon Fields incluido en el tema (inc/vendor/carbon-fields, v3.6.x, GPL-2.0).
 * Sin Composer ni plugin: un autoloader PSR-4 mínimo lo carga.
 *
 * Cómo obtener la carpeta vendor (una sola vez, ver references/arquitectura-tema.md):
 *   composer require htmlburger/carbon-fields   (en una carpeta temporal)
 *   copiar vendor/htmlburger/carbon-fields → inc/vendor/carbon-fields  (core, build, assets, templates, languages, config.php, license.txt)
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register( function ( $class ) {
	$prefix = 'Carbon_Fields\\';
	if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
		return;
	}
	$file = __PFX___DIR . '/inc/vendor/carbon-fields/core/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
	if ( is_file( $file ) ) {
		require $file;
	}
} );

// URL explícita: Carbon Fields no puede adivinarla si la carpeta del tema es un enlace simbólico/junction.
if ( ! defined( 'Carbon_Fields\URL' ) ) {
	define( 'Carbon_Fields\URL', __PFX___URI . '/inc/vendor/carbon-fields' );
}
// Solo se incluye el build minificado: SCRIPT_DEBUG debe quedar desactivado.

// boot() carga config.php por sí mismo (cargarlo antes hace que boot() lo tome por una versión duplicada).
add_action( 'after_setup_theme', function () {
	\Carbon_Fields\Carbon_Fields::boot();
} );
