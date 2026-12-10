<?php
/**
 * Utilidades de plantilla. El marcado que producen debe coincidir con el del sitio original
 * para que su CSS se aplique sin cambios.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajuste global (Ajustes del tema) con valor de respaldo.
 * El filtro __pfx___opt_key lo usa el módulo multi-idioma (assets/optional/i18n-polylang.php) para leer
 * la variante por idioma (tagline_en); si está vacía se usa el valor del idioma por defecto.
 */
function __pfx___opt( $key, $fallback = '' ) {
	if ( ! function_exists( 'carbon_get_theme_option' ) ) {
		return $fallback;
	}
	$lang_key = apply_filters( '__pfx___opt_key', $key );
	$v        = carbon_get_theme_option( $lang_key );
	if ( $lang_key !== $key && ( '' === $v || null === $v ) ) {
		$v = carbon_get_theme_option( $key );
	}
	return ( '' === $v || null === $v || array() === $v ) ? $fallback : $v;
}

/** Campo de un post con valor de respaldo. */
function __pfx___meta( $post_id, $key, $fallback = '' ) {
	$v = function_exists( 'carbon_get_post_meta' ) ? carbon_get_post_meta( $post_id, $key ) : '';
	return ( '' === $v || null === $v || array() === $v ) ? $fallback : $v;
}

/** Valor de los datos de un bloque. */
function __pfx___f( $fields, $key, $fallback = '' ) {
	return isset( $fields[ $key ] ) && '' !== $fields[ $key ] && null !== $fields[ $key ] ? $fields[ $key ] : $fallback;
}

/** Textarea → líneas no vacías. */
function __pfx___lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
}

/** Enlace del editor: las rutas relativas (/contacto/) se resuelven contra el sitio. */
function __pfx___url( $url ) {
	$url = trim( (string) $url );
	return ( $url && '/' === $url[0] && 0 !== strpos( $url, '//' ) ) ? home_url( $url ) : $url;
}

/** Texto enriquecido del editor, saneado. */
function __pfx___rich( $html ) {
	return wp_kses_post( wpautop( (string) $html ) );
}

function __pfx___email() {
	return sanitize_email( __pfx___opt( '__pfx___email', get_option( 'admin_email' ) ) );
}

/** Enlace tel: a partir de un teléfono en formato internacional. */
function __pfx___tel( $e164 ) {
	return 'tel:' . preg_replace( '/[^0-9+,]/', '', (string) $e164 );
}

/** Identificador único por petición para los encabezados de sección (aria-labelledby). */
function __pfx___id( $base ) {
	static $seen = array();
	$id = sanitize_title( $base ) ?: 'seccion';
	$n  = isset( $seen[ $id ] ) ? ++$seen[ $id ] : ( $seen[ $id ] = 1 );
	return $n > 1 ? "{$id}-{$n}" : $id;
}

/**
 * Si el archivo del adjunto existe en disco. Un registro sin archivo imprime una imagen rota
 * (pasa tras importar un XML de WordPress o copiar la base de datos sin wp-content/uploads).
 */
function __pfx___media_ok( $id ) {
	static $cache = array();
	$id = (int) $id;
	if ( ! isset( $cache[ $id ] ) ) {
		$file         = $id ? get_attached_file( $id ) : '';
		$cache[ $id ] = $file && is_file( $file );
	}
	return $cache[ $id ];
}

/**
 * <img> responsive a partir del ID de un adjunto.
 * $args: size, class, sizes, loading ('lazy'; 'eager' en la primera pantalla), alt (null = el del medio).
 */
function __pfx___img( $id, $args = array() ) {
	$id = (int) $id;
	if ( ! $id || ! __pfx___media_ok( $id ) ) {
		return '';
	}
	$args  = wp_parse_args( $args, array( 'size' => 'large', 'class' => '', 'sizes' => '(max-width: 767px) 100vw, 50vw', 'loading' => 'lazy', 'alt' => null ) );
	if ( null === $args['alt'] ) {
		// Los módulos opcionales (multi-idioma) pueden aportar el texto alternativo del idioma actual.
		$translated = (string) apply_filters( '__pfx___img_alt', '', $id );
		if ( '' !== $translated ) {
			$args['alt'] = $translated;
		}
	}
	$attrs = array(
		'class'    => $args['class'],
		'sizes'    => $args['sizes'],
		'loading'  => $args['loading'],
		'decoding' => 'async',
	);
	if ( null !== $args['alt'] ) {
		$attrs['alt'] = $args['alt'];
	}
	if ( 'eager' === $args['loading'] ) {
		$attrs['fetchpriority'] = 'high'; // imagen de la primera pantalla (LCP)
	}
	$html = wp_get_attachment_image( $id, $args['size'], false, array_filter( $attrs, fn( $v ) => '' !== $v ) );
	if ( ! $html ) {
		// SVG u otro archivo sin metadatos de imagen.
		$url  = wp_get_attachment_url( $id );
		$alt  = null !== $args['alt'] ? $args['alt'] : (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$html = $url ? sprintf( '<img src="%s" alt="%s" class="%s" loading="%s" decoding="async">', esc_url( $url ), esc_attr( $alt ), esc_attr( $args['class'] ), esc_attr( $args['loading'] ) ) : '';
	}
	return $html;
}

/** URL del archivo de un adjunto (PDF, SVG…), o cadena vacía si falta. */
function __pfx___file_url( $id ) {
	$id = (int) $id;
	return ( $id && __pfx___media_ok( $id ) ) ? (string) wp_get_attachment_url( $id ) : '';
}

/** Logo de Ajustes, o el que viene en assets/img/logo.svg. */
function __pfx___logo( $attrs = array() ) {
	$id = (int) __pfx___opt( '__pfx___logo' );
	if ( $id && __pfx___media_ok( $id ) ) {
		return __pfx___img( $id, array( 'size' => 'medium', 'loading' => 'eager', 'alt' => $attrs['alt'] ?? get_bloginfo( 'name' ), 'sizes' => '160px' ) );
	}
	$file = __PFX___DIR . '/assets/img/logo.svg';
	if ( is_file( $file ) ) {
		return sprintf( '<img src="%s" alt="%s">', esc_url( __PFX___URI . '/assets/img/logo.svg' ), esc_attr( $attrs['alt'] ?? get_bloginfo( 'name' ) ) );
	}
	return '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
}

/** Flecha de los botones. Cambie el SVG por el del diseño. */
function __pfx___arrow( $class = 'arrow' ) {
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 20 12" width="20" height="12" aria-hidden="true" focusable="false"><path d="M0 6h18M13 1l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
}

/** Botón. Variantes: solid, line… las que defina el CSS. Sin texto o sin enlace no imprime nada. */
function __pfx___button( $label, $url, $variant = 'solid', $extra = '' ) {
	if ( ! $label || ! $url ) {
		return '';
	}
	return sprintf(
		'<a class="btn btn--%1$s" href="%2$s"%5$s><span class="btn__label">%3$s</span>%4$s</a>',
		esc_attr( $variant ),
		esc_url( $url ),
		esc_html( $label ),
		__pfx___arrow(),
		$extra
	);
}

/** URL del primer elemento de un campo `association` de Carbon, o un respaldo. */
function __pfx___assoc_url( $assoc, $fallback = '' ) {
	if ( is_array( $assoc ) && ! empty( $assoc[0]['id'] ) ) {
		return get_permalink( (int) $assoc[0]['id'] );
	}
	return $fallback;
}

/** Menú de WordPress como árbol [title, url, current, ancestor, children], para cabeceras con submenús propios. */
function __pfx___menu_tree( $location ) {
	$locations = get_nav_menu_locations();
	if ( empty( $locations[ $location ] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locations[ $location ] );
	if ( ! $items ) {
		return array();
	}
	$by_parent = array();
	foreach ( $items as $item ) {
		$by_parent[ (int) $item->menu_item_parent ][] = $item;
	}
	$build = function ( $parent ) use ( &$build, $by_parent ) {
		$out = array();
		foreach ( $by_parent[ $parent ] ?? array() as $item ) {
			$children = $build( (int) $item->ID );
			$out[]    = array(
				'title'    => $item->title,
				'url'      => $item->url,
				'current'  => (bool) $item->current,
				'ancestor' => (bool) $item->current_item_ancestor || (bool) $item->current_item_parent,
				'children' => $children,
			);
		}
		return $out;
	};
	return $build( 0 );
}
