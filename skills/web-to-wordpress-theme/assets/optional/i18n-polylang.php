<?php
/**
 * MÓDULO OPCIONAL: varios idiomas con el plugin gratuito Polylang.
 * Se copia a inc/i18n.php y se activa con `require __PFX___DIR . '/inc/i18n.php';` en functions.php,
 * ANTES de inc/helpers.php. Guía completa: references/multi-idioma-polylang.md.
 *
 * Sin Polylang el sitio funciona solo en el idioma por defecto: todas las funciones tienen respaldo.
 *
 * - Textos fijos del tema: __( 'texto', '__THEME_SLUG__' ) con el idioma por defecto como texto fuente;
 *   las demás lenguas en languages/<locale>.po/.mo.
 * - Contenido (páginas, tipos propios, entradas, menús): se traduce en Polylang; cada contenido del
 *   idioma por defecto tiene su versión vinculada.
 * - Ajustes del tema que cambian por idioma: un campo extra por idioma (tagline_en) con respaldo al
 *   idioma por defecto (ver __pfx___translatable_options()).
 * - Detección del idioma del navegador: se hace en el navegador (JS), así funciona con caché de página.
 *   Solo en la primera visita, solo si entra por la portada del idioma por defecto, nunca para bots,
 *   y recuerda la elección en la cookie __pfx___lang (el selector la actualiza).
 * - Importador: asigna idioma a cada contenido del seed (campo "lang") y vincula las traducciones
 *   (campo "group": mismo valor en todas las versiones de un contenido). Ver references/multi-idioma-polylang.md.
 */

defined( 'ABSPATH' ) || exit;

use Carbon_Fields\Field;

function __pfx___has_languages() {
	return function_exists( 'pll_languages_list' ) && count( (array) pll_languages_list() ) > 1;
}

function __pfx___default_lang() {
	$lang = function_exists( 'pll_default_language' ) ? pll_default_language() : '';
	return $lang ?: 'es';
}

/** Idioma actual (es, en…). */
function __pfx___lang() {
	$lang = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	return $lang ?: __pfx___default_lang();
}

/** URL de la portada del idioma actual (o del indicado). */
function __pfx___home_url( $lang = '' ) {
	return function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
}

/** Ajustes que tienen un valor por idioma. */
function __pfx___translatable_options() {
	return array( '__pfx___tagline', '__pfx___seo_description' );
}

/** Clave del ajuste para el idioma actual: __pfx___tagline → __pfx___tagline_en en las páginas en inglés. */
add_filter( '__pfx___opt_key', function ( $key ) {
	$lang = __pfx___lang();
	return ( $lang !== __pfx___default_lang() && in_array( $key, __pfx___translatable_options(), true ) ) ? "{$key}_{$lang}" : $key;
} );

/** Idiomas distintos al por defecto: slug => nombre. */
function __pfx___extra_languages() {
	if ( ! __pfx___has_languages() ) {
		return array();
	}
	$out = array();
	foreach ( pll_languages_list( array( 'fields' => '' ) ) as $l ) {
		if ( $l->slug !== __pfx___default_lang() ) {
			$out[ $l->slug ] = $l->name;
		}
	}
	return $out;
}

// Una pestaña por idioma extra en "Ajustes del tema" con los textos que cambian por idioma.
add_action( '__pfx___settings_container', function ( $settings ) {
	foreach ( __pfx___extra_languages() as $slug => $name ) {
		$settings->add_tab( $name, array(
			Field::make( 'html', "__pfx___lang_note_{$slug}", '' )->set_html( '<p>Textos de los ajustes en <strong>' . esc_html( $name ) . '</strong>. Teléfonos, correos y logos son los mismos en todos los idiomas. Si un campo queda vacío, se usa el texto del idioma por defecto.</p>' ),
			Field::make( 'text', "__pfx___tagline_{$slug}", 'Lema corto' ),
			Field::make( 'textarea', "__pfx___seo_description_{$slug}", 'Descripción SEO por defecto' )->set_rows( 3 ),
		) );
	}
} );

/** Selector de idioma (ES | EN): enlaza a la traducción de la página actual o a la portada del otro idioma. */
function __pfx___lang_switcher() {
	if ( ! __pfx___has_languages() ) {
		return '';
	}
	$items = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0, 'force_home' => 0 ) );
	if ( ! $items ) {
		return '';
	}
	$out = '<nav class="lang" aria-label="' . esc_attr__( 'Idioma', '__THEME_SLUG__' ) . '"><ul class="lang__list">';
	foreach ( $items as $l ) {
		$out .= sprintf(
			'<li><a class="lang__link" href="%1$s" hreflang="%2$s" lang="%2$s" data-lang-switch="%2$s"%4$s><span aria-hidden="true">%5$s</span><span class="sr-only">%3$s</span></a></li>',
			esc_url( $l['url'] ),
			esc_attr( $l['slug'] ),
			esc_html( $l['name'] ),
			$l['current_lang'] ? ' aria-current="true"' : '',
			esc_html( strtoupper( $l['slug'] ) )
		);
	}
	return $out . '</ul></nav>';
}

// Los tipos de contenido propios son siempre traducibles (sin marcarlos en los ajustes de Polylang).
add_filter( 'pll_get_post_types', function ( $types ) {
	foreach ( array_keys( __pfx___content_types() ) as $type ) {
		$types[ $type ] = $type;
	}
	return $types;
}, 10 );

// Detección del idioma del navegador y recuerdo de la elección (ver cabecera).
add_action( 'wp_head', function () {
	if ( ! __pfx___has_languages() ) {
		return;
	}
	$homes = array();
	foreach ( pll_languages_list() as $slug ) {
		$homes[ $slug ] = pll_home_url( $slug );
	}
	$config = array(
		'current' => __pfx___lang(),
		'default' => __pfx___default_lang(),
		'detect'  => is_front_page() && __pfx___lang() === __pfx___default_lang(),
		'homes'   => $homes,
	);
	?>
<script>(function(c){try{var d=document,m=d.cookie.match(/(?:^|; )__pfx___lang=([a-z-]+)/);if(m)return;var set=function(l){d.cookie='__pfx___lang='+l+';path=/;max-age=31536000;samesite=lax'};if(!c.detect||/bot|crawl|spider|slurp|preview|lighthouse/i.test(navigator.userAgent)){set(c.current);return}var ls=navigator.languages&&navigator.languages.length?navigator.languages:[navigator.language||''];for(var i=0;i<ls.length;i++){var l=String(ls[i]).slice(0,2).toLowerCase();if(c.homes[l]){set(l);if(l!==c.current)location.replace(c.homes[l]);return}}set(c.current)}catch(e){}})(<?php echo wp_json_encode( $config ); ?>);</script>
	<?php
}, 0 );

// Imágenes: una sola biblioteca para todos los idiomas. El texto alternativo de los demás idiomas
// va en el meta _alt_<idioma> del adjunto; __pfx___img() lo usa si no se indica un alt.
add_filter( '__pfx___img_alt', function ( $alt, $id ) {
	if ( __pfx___lang() !== __pfx___default_lang() ) {
		$translated = (string) get_post_meta( (int) $id, '_alt_' . __pfx___lang(), true );
		if ( '' !== $translated ) {
			return $translated;
		}
	}
	return $alt;
}, 10, 2 );

// ---------------------------------------------------------------------------------------------
// Importador (inc/importer.php): idiomas, traducciones vinculadas y menús por idioma.
//
// En seed/content.json:
//   "settings": { "languages": [ {"slug":"es","name":"Español","locale":"es_ES","flag":"es"}, {"slug":"en","name":"English","locale":"en_US","flag":"us"} ] }
//   cada página / elemento / entrada: "lang": "en", "group": "home"   (misma "group" en todas las versiones)
//   "menus": { "primary": [...], "primary@en": [...] }
//   "options": { "tagline": "...", "tagline@en": "..." }
//   "media": el alt en otros idiomas: "media_alt": { "en": { "foto.jpg": "Description" } }
// ---------------------------------------------------------------------------------------------

/** Estado del importador entre hooks. */
function __pfx___seed_state( $key = null, $value = null ) {
	static $state = array( 'languages' => array(), 'groups' => array(), 'menus' => array() );
	if ( null === $key ) {
		return $state;
	}
	if ( null !== $value ) {
		$state[ $key ] = $value;
	}
	return $state[ $key ];
}

function __pfx___pll_ready() {
	return function_exists( 'PLL' ) && function_exists( 'pll_set_post_language' ) && ! empty( PLL()->model );
}

add_action( '__pfx___import_start', function ( $data ) {
	$languages = $data['settings']['languages'] ?? array();
	__pfx___seed_state( 'languages', $languages );
	if ( ! $languages || ! __pfx___pll_ready() ) {
		return;
	}
	$model = PLL()->model;
	foreach ( array_values( $languages ) as $i => $l ) {
		$exists = isset( $model->languages ) ? $model->languages->get( $l['slug'] ) : $model->get_language( $l['slug'] );
		if ( $exists ) {
			continue;
		}
		$args = array( 'name' => $l['name'], 'slug' => $l['slug'], 'locale' => $l['locale'], 'flag' => $l['flag'] ?? $l['slug'], 'term_group' => $i );
		$r    = isset( $model->languages ) ? $model->languages->add( $args ) : $model->add_language( $args );
		if ( is_wp_error( $r ) ) {
			throw new RuntimeException( "Polylang no pudo crear el idioma {$l['slug']}: " . $r->get_error_message() );
		}
	}
	if ( isset( $model->languages ) ) {
		$model->languages->update_default( $languages[0]['slug'] );
	}
	// Directorio por idioma (/en/), el idioma por defecto sin prefijo, y la portada de cada idioma en su código.
	// Sin detección propia de Polylang: la hace el tema en el navegador.
	foreach ( array( 'force_lang' => 1, 'hide_default' => true, 'rewrite' => true, 'browser' => false, 'redirect_lang' => true, 'media_support' => false ) as $k => $v ) {
		PLL()->options->set( $k, $v );
	}
	PLL()->options->save();
} );

add_action( '__pfx___seed_item', function ( $id, $type, $def ) {
	$lang = $def['lang'] ?? ( __pfx___seed_state( 'languages' )[0]['slug'] ?? '' );
	if ( ! $lang || ! __pfx___pll_ready() ) {
		return;
	}
	pll_set_post_language( $id, $lang );
	if ( ! empty( $def['group'] ) ) {
		$groups                                    = __pfx___seed_state( 'groups' );
		$groups[ "{$type}:{$def['group']}" ][ $lang ] = (int) $id;
		__pfx___seed_state( 'groups', $groups );
	}
}, 10, 3 );

add_action( '__pfx___seed_menu', function ( $location, $lang, $menu_id ) {
	if ( ! __pfx___pll_ready() ) {
		return;
	}
	$lang  = $lang ?: ( __pfx___seed_state( 'languages' )[0]['slug'] ?? '' );
	$theme = get_option( 'stylesheet' );
	$nav   = (array) PLL()->options->get( 'nav_menus' );
	$nav[ $theme ][ $location ][ $lang ] = $menu_id;
	PLL()->options->set( 'nav_menus', $nav );
	PLL()->options->save();
}, 10, 3 );

add_action( '__pfx___import_after', function () {
	if ( ! __pfx___pll_ready() ) {
		return;
	}
	foreach ( __pfx___seed_state( 'groups' ) as $ids ) {
		if ( count( $ids ) > 1 ) {
			pll_save_post_translations( $ids );
		}
	}
	// Polylang guarda en caché la portada y la página de entradas de cada idioma: se reconstruye ahora
	// que existen los ajustes de lectura y las traducciones (si no, /en/ muestra el blog).
	if ( isset( PLL()->model->languages ) ) {
		PLL()->model->languages->clean_cache();
	}
} );
