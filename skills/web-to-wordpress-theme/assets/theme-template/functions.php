<?php
/**
 * Arranque del tema __THEME_NAME__.
 *
 * inc/helpers.php        Utilidades de plantilla (campos, imágenes, enlaces, botones)
 * inc/carbon.php         Carbon Fields incluido en el tema (sin plugin ni Composer)
 * inc/content-types.php  Tipos de contenido propios (listas que los bloques muestran solos)
 * inc/fields.php         Ajustes del tema, campos de cada tipo y SEO por página
 * inc/blocks.php         Secciones de página como bloques Gutenberg (campos)
 * inc/setup.php          Soportes, assets, reglas del editor, favicon
 * inc/seo.php            Title, description, canonical, Open Graph, JSON-LD
 * inc/contact.php        Formulario de contacto (REST + respaldo sin JS)
 * inc/redirects.php      301 desde las URL del sitio anterior
 * inc/importer.php       Importa seed/content.json (solo admin y WP-CLI)
 */

defined( 'ABSPATH' ) || exit;

define( '__PFX___DIR', get_template_directory() );
define( '__PFX___URI', get_template_directory_uri() );
define( '__PFX___VERSION', '1.0.0' );

require __PFX___DIR . '/inc/helpers.php';
require __PFX___DIR . '/inc/carbon.php';
require __PFX___DIR . '/inc/content-types.php';
require __PFX___DIR . '/inc/fields.php';
require __PFX___DIR . '/inc/blocks.php';
require __PFX___DIR . '/inc/setup.php';
require __PFX___DIR . '/inc/seo.php';
require __PFX___DIR . '/inc/contact.php';
require __PFX___DIR . '/inc/redirects.php';

if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require __PFX___DIR . '/inc/importer.php';
	require __PFX___DIR . '/inc/admin-import.php';
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require __PFX___DIR . '/inc/cli.php';
}
