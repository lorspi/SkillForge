<?php
/**
 * Secciones de página como bloques Gutenberg (Carbon Fields). El editor las añade, quita y
 * reordena en cualquier página. Cada una dibuja el mismo HTML que la sección del sitio original
 * (inc/blocks-render.php).
 *
 * Nombre del bloque = carbon-fields/<id con guiones>, p. ej. __pfx___hero → carbon-fields/__pfx__-hero.
 *
 * Para añadir una sección:
 *  1. Una línea en __pfx___block_defs()                 (título, icono, descripción)
 *  2. Un case en __pfx___block_fields()                 (campos editables)
 *  3. Una función __pfx___render_<id sin prefijo>()      (HTML) en inc/blocks-render.php
 *  4. Su CSS en assets/css/theme.css
 */

defined( 'ABSPATH' ) || exit;

use Carbon_Fields\Block;
use Carbon_Fields\Field;

require __PFX___DIR . '/inc/blocks-render.php';

/** id => [ título, dashicon, descripción ]. El orden es el del insertador. */
function __pfx___block_defs() {
	return array(
		'__pfx___hero'     => array( 'Portada', 'cover-image', 'Titular grande con texto, imagen y botones. Si es la primera sección de la página, su título es el h1.' ),
		'__pfx___text'     => array( 'Texto', 'editor-paragraph', 'Texto con formato, por ejemplo las políticas legales.' ),
		'__pfx___features' => array( 'Características', 'screenoptions', 'Rejilla de características con título y texto.' ),
		'__pfx___services' => array( 'Lista de servicios', 'list-view', 'Los Servicios (menú Contenido) en lista.' ),
		'__pfx___cta'      => array( 'Llamada a la acción', 'megaphone', 'Banda con título, texto y botones.' ),
		'__pfx___contact'  => array( 'Formulario de contacto', 'email', 'Formulario que envía al correo de Ajustes del tema.' ),
	);
}

/** Nombres completos de los bloques (para restringir el editor de páginas). */
function __pfx___block_names() {
	return array_map( fn( $id ) => 'carbon-fields/' . str_replace( '_', '-', $id ), array_keys( __pfx___block_defs() ) );
}

/** Campos de cada bloque. */
function __pfx___block_fields( $id ) {
	$text  = fn( $name, $label, $width = 100 ) => Field::make( 'text', $name, $label )->set_width( $width );
	$area  = fn( $name, $label, $rows = 3 ) => Field::make( 'textarea', $name, $label )->set_rows( $rows );
	$link  = fn( $prefix, $label ) => array(
		Field::make( 'text', "{$prefix}_label", "{$label}: texto" )->set_width( 50 ),
		Field::make( 'text', "{$prefix}_href", "{$label}: enlace" )->set_help_text( 'Ruta del sitio (/contacto/) o URL completa.' )->set_width( 50 ),
	);

	switch ( $id ) {
		case '__pfx___hero':
			return array_merge(
				array(
					$text( 'eyebrow', 'Antetítulo', 50 ),
					Field::make( 'select', 'variant', 'Estilo' )->set_options( array( 'light' => 'Claro', 'dark' => 'Oscuro' ) )->set_width( 50 ),
					$area( 'title', 'Título', 2 ),
					$area( 'text', 'Texto', 3 ),
					Field::make( 'image', 'image', 'Imagen' ),
				),
				$link( 'primary', 'Botón principal' ),
				$link( 'secondary', 'Botón secundario' )
			);
		case '__pfx___text':
			return array(
				$text( 'title', 'Título (opcional)' ),
				Field::make( 'rich_text', 'body', 'Texto' ),
			);
		case '__pfx___features':
			return array(
				$text( 'eyebrow', 'Antetítulo', 40 ),
				$text( 'title', 'Título', 60 ),
				// OJO: en un complex no use los nombres de subcampo "value" ni "_type": Carbon descarta el grupo entero.
				Field::make( 'complex', 'items', 'Elementos' )->set_layout( 'tabbed-horizontal' )->set_min( 1 )->set_max( 12 )
					->add_fields( array(
						$text( 'title', 'Título', 40 ),
						$area( 'text', 'Texto', 2 ),
						Field::make( 'image', 'image', 'Imagen (opcional)' ),
					) )
					->set_header_template( '<%- title %>' ),
			);
		case '__pfx___services':
			return array(
				$text( 'title', 'Título' ),
				$area( 'intro', 'Introducción', 2 ),
			);
		case '__pfx___cta':
			return array_merge(
				array(
					Field::make( 'select', 'variant', 'Estilo' )->set_options( array( 'dark' => 'Oscuro', 'accent' => 'Acento', 'outline' => 'Borde' ) ),
					$area( 'title', 'Título', 2 ),
					$area( 'text', 'Texto', 2 ),
				),
				$link( 'primary', 'Botón principal' ),
				$link( 'secondary', 'Botón secundario' )
			);
		case '__pfx___contact':
			return array(
				$text( 'title', 'Título' ),
				$area( 'text', 'Texto', 3 ),
			);
	}
	return array();
}

add_action( 'carbon_fields_register_fields', function () {
	foreach ( __pfx___block_defs() as $id => [ $title, $icon, $desc ] ) {
		Block::make( $id, $title )
			->add_fields( __pfx___block_fields( $id ) )
			->set_category( '__pfx__', 'Secciones de __THEME_NAME__' )
			->set_icon( $icon )
			->set_description( $desc )
			->set_mode( 'both' ) // vista previa renderizada y edición de campos
			->set_render_callback( function ( $fields, $attributes, $inner, $post_id ) use ( $id ) {
				$fn = '__pfx___render_' . substr( $id, strlen( '__pfx___' ) );
				if ( function_exists( $fn ) ) {
					echo $fn( (array) $fields, $post_id ? (int) $post_id : get_the_ID() ); // phpcs:ignore -- cada render escapa su salida
				}
			} );
	}
} );
