<?php
/**
 * Title, meta description, canonical, robots, Open Graph y JSON-LD de la organización.
 * Se aparta solo si Yoast SEO o Rank Math están activos.
 *
 * Fuera de producción (WP_ENVIRONMENT_TYPE = local, development o staging) todo el sitio sale
 * con noindex,nofollow y robots.txt bloquea el rastreo: un sitio de pruebas nunca se indexa.
 */

defined( 'ABSPATH' ) || exit;

function __pfx___seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}

function __pfx___is_production() {
	return 'production' === wp_get_environment_type();
}

add_filter( 'document_title_parts', function ( $parts ) {
	if ( __pfx___seo_plugin_active() || ! is_singular() ) {
		return $parts;
	}
	$custom = __pfx___meta( get_queried_object_id(), '__pfx___seo_title' );
	if ( $custom ) {
		return array( 'title' => $custom );
	}
	if ( is_front_page() ) {
		$tagline = __pfx___opt( '__pfx___tagline', get_bloginfo( 'description' ) );
		return $tagline ? array( 'title' => get_bloginfo( 'name' ), 'tagline' => $tagline ) : array( 'title' => get_bloginfo( 'name' ) );
	}
	return $parts;
} );

add_filter( 'document_title_separator', fn() => '|' );

add_filter( 'wp_robots', function ( $robots ) {
	if ( ! __pfx___is_production() ) {
		return array( 'noindex' => true, 'nofollow' => true );
	}
	return $robots;
} );

add_filter( 'robots_txt', function ( $output, $public ) {
	if ( ! __pfx___is_production() ) {
		return "User-agent: *\nDisallow: /\n";
	}
	return $output;
}, 10, 2 );

add_action( 'wp_head', function () {
	if ( __pfx___seo_plugin_active() ) {
		return;
	}
	$id   = is_singular() ? get_queried_object_id() : 0;
	$desc = $id ? __pfx___meta( $id, '__pfx___seo_desc' ) : '';
	if ( ! $desc && is_singular( 'post' ) ) {
		$desc = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $id ) ), 28, '…' );
	}
	$desc = $desc ?: __pfx___opt( '__pfx___seo_description' );
	$img  = (int) ( $id ? __pfx___meta( $id, '__pfx___seo_img' ) : 0 ) ?: (int) ( $id ? get_post_thumbnail_id( $id ) : 0 ) ?: (int) __pfx___opt( '__pfx___seo_image' );
	$url  = $id ? get_permalink( $id ) : home_url( add_query_arg( array() ) );

	if ( $desc ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
	}
	if ( $id ) {
		printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
	}
	printf( "<meta property=\"og:type\" content=\"%s\">\n", is_singular( 'post' ) ? 'article' : 'website' );
	printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( wp_get_document_title() ) );
	if ( $desc ) {
		printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $desc ) );
	}
	printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $url ) );
	printf( "<meta property=\"og:locale\" content=\"%s\">\n", esc_attr( get_locale() ) );
	if ( $img && __pfx___media_ok( $img ) ) {
		$src = wp_get_attachment_image_src( $img, '__pfx__-wide' );
		if ( $src ) {
			printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $src[0] ) );
			echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
		}
	}
}, 3 );

// Un solo canonical: el del tema (el núcleo imprime otro en páginas individuales).
add_action( 'wp', function () {
	if ( ! __pfx___seo_plugin_active() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
} );

// JSON-LD de la organización en la portada.
add_action( 'wp_head', function () {
	if ( ! is_front_page() || __pfx___seo_plugin_active() ) {
		return;
	}
	$logo = (int) __pfx___opt( '__pfx___logo' );
	$data = array(
		'@context'  => 'https://schema.org',
		'@type'     => 'Organization',
		'name'      => get_bloginfo( 'name' ),
		'url'       => home_url( '/' ),
		'email'     => __pfx___email(),
		'telephone' => __pfx___opt( '__pfx___phone_e164' ),
		'address'   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => __pfx___opt( '__pfx___org_street' ),
			'addressLocality' => __pfx___opt( '__pfx___org_city' ),
			'addressRegion'   => __pfx___opt( '__pfx___org_region' ),
			'postalCode'      => __pfx___opt( '__pfx___org_zip' ),
			'addressCountry'  => __pfx___opt( '__pfx___org_country' ),
		),
	);
	if ( $logo && __pfx___media_ok( $logo ) ) {
		$data['logo'] = wp_get_attachment_url( $logo );
	}
	$data = array_filter( $data, fn( $v ) => '' !== $v && null !== $v );
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 4 );
