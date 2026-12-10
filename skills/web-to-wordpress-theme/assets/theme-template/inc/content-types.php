<?php
/**
 * Datos que los bloques listan solos (servicios, equipo, sedes, documentos, testimonios…).
 * Estos tipos no tienen páginas públicas propias: el editor los administra en wp-admin y las
 * secciones (bloques) los muestran. El orden es "Orden" en Atributos (menu_order).
 *
 * Declare aquí un tipo por cada colección repetida que encuentre en el sitio original.
 * Los campos de cada tipo van en inc/fields.php.
 */

defined( 'ABSPATH' ) || exit;

/** slug => [ plural, singular, dashicon, descripción ]. */
function __pfx___content_types() {
	return array(
		'__pfx___service' => array( 'Servicios', 'Servicio', 'dashicons-star-filled', 'Elementos de la lista de servicios.' ),
	);
}

add_action( 'init', function () {
	$types = __pfx___content_types();
	$first = array_key_first( $types );
	foreach ( $types as $type => [ $plural, $singular, $icon, $description ] ) {
		register_post_type( $type, array(
			'labels'       => array(
				'name'               => $plural,
				'singular_name'      => $singular,
				'add_new'            => 'Añadir',
				'add_new_item'       => "Añadir {$singular}",
				'edit_item'          => "Editar {$singular}",
				'new_item'           => $singular,
				'view_item'          => "Ver {$singular}",
				'search_items'       => 'Buscar',
				'not_found'          => 'No hay elementos',
				'not_found_in_trash' => 'No hay elementos en la papelera',
				'all_items'          => $plural,
				'menu_name'          => $plural,
			),
			'description'  => $description,
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => "edit.php?post_type={$first}",
			'show_in_rest' => false, // pantalla clásica con los campos de Carbon
			'supports'     => array( 'title', 'page-attributes' ),
			'menu_icon'    => $icon,
			'hierarchical' => false,
			'has_archive'  => false,
			'rewrite'      => false,
		) );
	}
} );

// Un solo menú "Contenido" agrupa todos los tipos (abre en el primero).
add_action( 'admin_menu', function () {
	$types = __pfx___content_types();
	if ( $types ) {
		add_menu_page( 'Contenido', 'Contenido', 'edit_posts', 'edit.php?post_type=' . array_key_first( $types ), '', 'dashicons-database', 21 );
	}
} );

// Listados ordenados por "Orden" y con la columna visible.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && isset( __pfx___content_types()[ $q->get( 'post_type' ) ] ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order title' );
		$q->set( 'order', 'ASC' );
	}
} );
foreach ( array_keys( __pfx___content_types() ) as $__pfx___type ) {
	add_filter( "manage_{$__pfx___type}_posts_columns", function ( $cols ) {
		return array_slice( $cols, 0, 2, true ) + array( '__pfx___order' => 'Orden' ) + $cols;
	} );
	add_action( "manage_{$__pfx___type}_posts_custom_column", function ( $col, $id ) {
		if ( '__pfx___order' === $col ) {
			echo (int) get_post_field( 'menu_order', $id );
		}
	}, 10, 2 );
}

/** Elementos publicados de un tipo, en el orden del editor. */
function __pfx___items( $type, $args = array() ) {
	return get_posts( array_merge( array(
		'post_type'      => $type,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	), $args ) );
}
