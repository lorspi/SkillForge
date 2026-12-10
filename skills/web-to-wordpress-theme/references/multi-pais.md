# Módulo: varios países con catálogo propio

Para sitios donde cada país es casi un sitio dentro del sitio: `/co/` en español y `/us/` en inglés, con
su catálogo, contacto, logos, menús y textos legales propios, y la raíz `/` como selector de país. No hay
plantilla lista para copiar (el modelo cambia mucho de un proyecto a otro); esta guía describe el patrón que
funciona y los fragmentos que no conviene reinventar. Si solo cambia el idioma, use
[multi-idioma-polylang.md](multi-idioma-polylang.md).

## Modelo de contenido

| Pieza | Cómo |
|---|---|
| **País** | Término de una taxonomía `<prefijo>_country` (jerárquica para que salga con casillas). Su **slug es el código de la URL** (`co`, `us`). Los ajustes viven en campos del término: *locale* (`es-CO`, `en-US`), idioma, logos, botón de cabecera, textos del footer, datos de contacto, formulario, página de privacidad |
| **Portada del país** | La página raíz con slug = código (`/co/`). Las demás páginas del país **cuelgan de ella** (`/co/contacto/`): WordPress resuelve esas URLs sin reglas propias. El país de una página es su página raíz |
| **Tipo de página** | Campo de la página: `home`, `product-index` (catálogo), `about`, `contact`, `faq`, `legal`, `generic`. Decide plantilla, JSON-LD y qué página es el catálogo |
| **Grupo de traducción** | Campo de la página que une las versiones de una misma página en cada país (`page:contact`; legales: `legal:privacy`). Alimenta el selector de país y el `hreflang` |
| **Productos** | CPT con `rewrite => false`: **un post por país** (término de país asignado). Las versiones de un mismo producto se unen por slug |
| **Categorías** | Taxonomía global con **nombre y descripción por país** en campos del término; su slug es el ancla |
| **Textos de interfaz** | `__pfx___dictionaries()`: arrays por idioma (`es`, `en`) con claves (`form.submit`) y `__pfx___t( 'clave' )`, según el idioma del país |
| **Menús** | Ubicaciones **por país** registradas dinámicamente (`primary_co`, `footer1_co`…) |

## URLs de productos: `/{país}/{catálogo}/{producto}/`

`{catálogo}` es el slug de la página de tipo `product-index` de ese país (`productos` en `/co/`, `products` en
`/us/`). El mismo slug de producto puede repetirse entre países.

```php
// Reglas de reescritura por país, a partir de la página catálogo de cada uno.
add_action( 'init', function () {
	$paths = array();                                   // código => 'co/productos'
	foreach ( acme_countries() as $code => $country ) {
		if ( $index = acme_country_page_by_type( $code, 'product-index' ) ) {
			$paths[ $code ] = trim( str_replace( home_url(), '', get_permalink( $index ) ), '/' );
		}
	}
	foreach ( $paths as $code => $path ) {
		add_rewrite_rule( '^' . preg_quote( $path, '#' ) . '/([^/]+)/?$', 'index.php?acme_product=$matches[1]&acme_cc=' . $code, 'top' );
	}
	// Regenera las reglas guardadas solo si cambió algún catálogo.
	$signature = md5( wp_json_encode( $paths ) );
	if ( get_option( 'acme_rewrite_signature' ) !== $signature ) {
		update_option( 'acme_rewrite_signature', $signature, true );
		flush_rewrite_rules( false );
	}
}, 30 );
add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'acme_cc' ) ) );
add_action( 'save_post_page', fn() => delete_option( 'acme_rewrite_signature' ) );   // un catálogo pudo cambiar de slug

// /co/productos/<slug>/ → el producto DE ESE PAÍS (el slug se repite entre países).
add_filter( 'request', function ( $vars ) {
	if ( empty( $vars['acme_cc'] ) || empty( $vars['acme_product'] ) ) { return $vars; }
	$found = get_posts( array(
		'post_type' => 'acme_product', 'post_name__in' => array( $vars['acme_product'] ),   // con 'name' WP ignora tax_query
		'posts_per_page' => 1, 'fields' => 'ids',
		'tax_query' => array( array( 'taxonomy' => 'acme_country', 'field' => 'slug', 'terms' => $vars['acme_cc'] ) ),
	) );
	return $found ? array( 'p' => $found[0], 'post_type' => 'acme_product' ) : array( 'error' => '404' );
} );

// get_permalink() de un producto debe devolver la URL por país.
add_filter( 'post_type_link', function ( $link, $post ) {
	return 'acme_product' === $post->post_type ? acme_product_url( $post ) : $link;
}, 10, 2 );
```

(`acme_product_url()` arma `{catálogo del país}/{slug}/`.) Guarde siempre el slug único **por país**: use
`wp_unique_post_slug` con el término o acepte la colisión y resuelva por taxonomía como arriba.

## Raíz `/`: selector de país

`front-page.php` de la raíz muestra el selector (una tarjeta por país con su logo y enlace a su portada).
Detección opcional del país del visitante **en el navegador** (así funciona con caché):

- Consulta a un servicio de geolocalización por IP con *timeout* corto; si responde un país activo, redirige a
  su portada; si no, deja el selector. Guarde la elección (cookie o `localStorage`) y no vuelva a redirigir.
- `?geo=co` fuerza un país; `?geo=none` fuerza el selector (para pruebas y soporte).
- **Privacidad**: el proveedor recibe la IP del visitante; hágalo configurable en Ajustes (o desactivable) y
  menciónelo en la política de privacidad. No redirija a bots (detecte `bot|crawl|spider` en el UA).

## SEO multi-país

- **`hreflang`** entre las versiones de una página (por grupo de traducción) + `x-default`. Cada país tiene su
  `locale` (`es-CO`); `hreflang` usa `es-CO`, `en-US`.
- `og:locale` y `<html lang>` siguen al país de la página.
- JSON-LD por país: `Organization` con los datos del país; `Product`/`ItemList` en el catálogo.
- Sitemap: solo páginas y productos publicados.
- Canonical **dentro del país**: no apunte la versión de un país a la de otro.

## Importador multi-país

Se amplía el formato del seed:

```jsonc
"countries": [ { "code": "co", "name": "Colombia", "locale": "es-CO", "language": "es",
                 "settings": { "logo": "media:logo-co.svg", "footer": {…}, "contact": {…} } } ],
"categories": [ { "slug": "audio", "order": 1, "image": "media:audio.jpg", "names": { "co": "Audio", "us": "Audio" } } ],
"products": [ { "country": "co", "slug": "x", "title": "…", "categories": ["audio"], "featuredImage": "media:x.jpg", … } ],
"pages": [ { "country": "co", "slug": "contacto", "pageType": "contact", "group": "page:contact", "parent": "co-home", "blocks": [ … ] } ]
```

Pasos extra del importador: crear los **países** (términos con sus campos) antes de las categorías; las
**páginas raíz** de cada país antes de las hijas; los **productos** con su término de país; el **formulario**
(CF7 por país) y asignarlo al país; los **menús** por país; y **vaciar la firma de reescritura**
(`delete_option( 'acme_rewrite_signature' )` + `flush_rewrite_rules( false )`) al terminar.

## Administración

- **Duplicar** (acción de fila en páginas y productos): crea un borrador con los mismos campos para preparar
  la versión de otro país (cambiar país o página padre y traducir). Es lo que hace práctico el flujo del cliente.
- **Añadir un país** = crear el término (slug = código y *locale*), su página raíz con ese slug, sus páginas
  hijas (una de tipo catálogo), sus menús y sus productos. Documéntelo en el LEEME.

## Rendimiento

Un catálogo con muchos campos `complex`/`association` por producto necesita la lectura desde la caché de
metadatos y la precarga en bloque ([contenido-y-campos.md](contenido-y-campos.md#leer-campos-en-el-front-rendimiento)).
Los menús y la estructura de páginas por país se cachean con un transient versionado.
