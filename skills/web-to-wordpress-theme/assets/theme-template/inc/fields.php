<?php
/**
 * Contenedores de Carbon Fields: ajustes globales ("Ajustes del tema"), campos de cada tipo de
 * contenido y SEO por página y entrada.
 * Se leen con __pfx___opt( 'clave' ) y __pfx___meta( $id, 'clave' ) (inc/helpers.php).
 *
 * Regla: los nombres de campos de ajustes y de posts llevan el prefijo del tema (__pfx___…) para no
 * chocar con plugins. Los campos DENTRO de un bloque no lo llevan (los datos viven en el bloque).
 */

defined( 'ABSPATH' ) || exit;

use Carbon_Fields\Container;
use Carbon_Fields\Field;

add_action( 'carbon_fields_register_fields', function () {

	// ---------- Ajustes globales ----------
	$settings = Container::make( 'theme_options', '__pfx___settings', 'Ajustes del tema' )
		->set_icon( 'dashicons-admin-settings' )
		->set_page_menu_position( 22 )
		->add_tab( 'Contacto', array(
			Field::make( 'text', '__pfx___phone', 'Teléfono visible' )->set_width( 50 ),
			Field::make( 'text', '__pfx___phone_e164', 'Teléfono para marcar' )->set_help_text( 'Formato internacional sin espacios, por ejemplo +15551234567.' )->set_width( 50 ),
			Field::make( 'text', '__pfx___email', 'Correo público' )->set_attribute( 'type', 'email' )->set_width( 50 ),
			Field::make( 'text', '__pfx___form_to', 'El formulario envía a' )->set_attribute( 'type', 'email' )->set_help_text( 'Si se deja vacío, usa el correo público.' )->set_width( 50 ),
		) )
		->add_tab( 'Marca', array(
			Field::make( 'image', '__pfx___logo', 'Logo' )->set_help_text( 'Vacío = logo incluido en el tema.' )->set_width( 50 ),
			Field::make( 'text', '__pfx___tagline', 'Lema corto' )->set_width( 50 ),
		) )
		->add_tab( 'Empresa y SEO', array(
			Field::make( 'textarea', '__pfx___seo_description', 'Descripción por defecto' )->set_rows( 3 ),
			Field::make( 'image', '__pfx___seo_image', 'Imagen para compartir por defecto' ),
			Field::make( 'text', '__pfx___org_street', 'Dirección' )->set_width( 50 ),
			Field::make( 'text', '__pfx___org_city', 'Ciudad' )->set_width( 25 ),
			Field::make( 'text', '__pfx___org_region', 'Estado o provincia' )->set_width( 25 ),
			Field::make( 'text', '__pfx___org_zip', 'Código postal' )->set_width( 50 ),
			Field::make( 'text', '__pfx___org_country', 'País (código ISO)' )->set_width( 50 ),
		) );

	// Los módulos opcionales (multi-idioma…) añaden aquí sus pestañas.
	do_action( '__pfx___settings_container', $settings );

	// ---------- Campos de cada tipo de contenido (un contenedor por tipo) ----------
	Container::make( 'post_meta', '__pfx___service_fields', 'Datos del servicio' )
		->where( 'post_type', '=', '__pfx___service' )
		->add_fields( array(
			Field::make( 'textarea', '__pfx___summary', 'Resumen' )->set_rows( 2 ),
			Field::make( 'image', '__pfx___image', 'Imagen' ),
			Field::make( 'association', '__pfx___page', 'Página del servicio' )->set_types( array( array( 'type' => 'post', 'post_type' => 'page' ) ) )->set_max( 1 ),
		) );

	// ---------- SEO por página y entrada ----------
	Container::make( 'post_meta', '__pfx___seo', 'SEO' )
		->where( 'post_type', 'IN', array( 'page', 'post' ) )
		->set_context( 'side' )
		->add_fields( array(
			Field::make( 'text', '__pfx___seo_title', 'Título en buscadores' )->set_help_text( 'Vacío = título de la página.' ),
			Field::make( 'textarea', '__pfx___seo_desc', 'Descripción' )->set_rows( 3 )->set_help_text( 'Entre 120 y 160 caracteres.' ),
			Field::make( 'image', '__pfx___seo_img', 'Imagen al compartir' ),
		) );
} );
