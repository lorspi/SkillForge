<?php
/**
 * Soportes del tema, menús, assets del front, reglas del editor y favicon.
 * assets/css/theme.css y assets/js/theme.js son los del diseño (copiados o generados desde el
 * proyecto fuente; ver references/frontend-css-js.md).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( '__THEME_SLUG__', __PFX___DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/theme.css', 'assets/css/editor.css' ) );
	remove_theme_support( 'core-block-patterns' );

	register_nav_menus( array(
		'primary' => 'Menú principal',
		'footer'  => 'Menú del pie',
	) );

	add_image_size( '__pfx__-wide', 1600, 0 );
} );

// Miniaturas en WebP: pesan mucho menos que las de PNG/JPEG. El original se conserva.
// Solo si el servidor puede crear WebP (GD o Imagick con soporte).
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/png']  = 'image/webp';
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
} );

/** Versión de un asset por fecha del archivo: un archivo nuevo rompe la caché. */
function __pfx___asset_ver( $rel ) {
	$path = __PFX___DIR . '/' . $rel;
	return is_file( $path ) ? (string) filemtime( $path ) : __PFX___VERSION;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( '__pfx__', __PFX___URI . '/assets/css/theme.css', array(), __pfx___asset_ver( 'assets/css/theme.css' ) );
	wp_enqueue_script( '__pfx__', __PFX___URI . '/assets/js/theme.js', array(), __pfx___asset_ver( 'assets/js/theme.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );

	// Las páginas se arman solo con las secciones del tema: el CSS de bloques del núcleo sobra.
	if ( ! is_singular( 'post' ) ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	}
}, 20 );

// Antes del primer pintado: marca "js" para el CSS que lo necesite.
add_action( 'wp_head', function () {
	echo '<script>document.documentElement.classList.add("js");</script>' . "\n";
}, 1 );

// Precarga de la fuente principal (el texto del hero suele ser el LCP). Ajuste el nombre del archivo.
add_action( 'wp_head', function () {
	$font = 'assets/fonts/main.woff2';
	if ( is_file( __PFX___DIR . '/' . $font ) ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( __PFX___URI . '/' . $font ) );
	}
}, 2 );

// Favicon incluido en el tema. Si el editor fija un Icono del sitio (Personalizar), WordPress imprime ese.
add_action( 'wp_head', '__pfx___favicons', 5 );
add_action( 'admin_head', '__pfx___favicons' );
add_action( 'login_head', '__pfx___favicons' );
function __pfx___favicons() {
	if ( has_site_icon() ) {
		return;
	}
	$base = __PFX___URI . '/assets/favicon/';
	if ( is_file( __PFX___DIR . '/assets/favicon/favicon.ico' ) ) {
		printf( '<link rel="icon" href="%s" sizes="48x48">' . "\n", esc_url( $base . 'favicon.ico' ) );
	}
	if ( is_file( __PFX___DIR . '/assets/favicon/favicon.svg' ) ) {
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( $base . 'favicon.svg' ) );
	}
	if ( is_file( __PFX___DIR . '/assets/favicon/apple-touch-icon.png' ) ) {
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . 'apple-touch-icon.png' ) );
	}
}

// Cabecera limpia.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );

// El sitio no tiene comentarios.
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );

// SVG: solo administradores pueden subirlos (logos). Ver references/problemas-conocidos.md para limpiarlos.
add_filter( 'upload_mimes', function ( $mimes ) {
	if ( current_user_can( 'manage_options' ) ) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
} );

// ---------- Editor ----------

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, array( 'slug' => '__pfx__', 'title' => 'Secciones de __THEME_NAME__', 'icon' => null ) );
	return $cats;
} );

// Páginas: solo las secciones del tema (el editor las reordena, añade y quita).
// Entradas: bloques de texto normales.
add_filter( 'allowed_block_types_all', function ( $allowed, $ctx ) {
	if ( empty( $ctx->post ) ) {
		return $allowed;
	}
	if ( 'page' === $ctx->post->post_type ) {
		return __pfx___block_names();
	}
	if ( 'post' === $ctx->post->post_type ) {
		return array( 'core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/image', 'core/quote', 'core/separator', 'core/embed' );
	}
	return $allowed;
}, 10, 2 );

// Sin patrones remotos: el insertador queda solo con las secciones del tema.
add_filter( 'should_load_remote_block_patterns', '__return_false' );
