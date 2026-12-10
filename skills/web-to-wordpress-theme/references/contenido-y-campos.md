# 4. Tipos de contenido, ajustes y campos

## Ajustes del tema (datos globales)

Un contenedor `theme_options` de Carbon ("Ajustes del tema") con pestañas: Contacto, Marca, Footer, Empresa
y SEO… Qué entra: teléfono (visible y `+E.164` para `tel:`), correos (público y destino del formulario),
logos, lema, textos del footer, dirección de la organización (JSON-LD), descripción e imagen SEO por defecto,
redes sociales, IDs de analítica. Se leen con `__pfx___opt( 'clave', $respaldo )`.

- Todo con valor de respaldo: el sitio no debe romperse si el cliente vacía un campo.
- Los logos se suben a la biblioteca; si el campo está vacío, `__pfx___logo()` usa `assets/img/logo.svg`.
- Textos que cambian por idioma: ver [multi-idioma-polylang.md](multi-idioma-polylang.md).

## Tipos de contenido propios (CPT)

Uno por cada colección repetida detectada en el análisis. En `inc/content-types.php` se añaden a
`__pfx___content_types()`: `slug => [ plural, singular, dashicon, descripción ]`. La plantilla ya:

- los registra **sin URL pública** (`public => false`, `show_ui => true`): el editor los administra en wp-admin y los
  bloques los muestran;
- los agrupa bajo un solo menú "Contenido";
- los ordena por "Orden" (`menu_order`) con la columna visible;
- pantalla clásica (`show_in_rest => false`) con los campos de Carbon.

Para cada tipo, un contenedor `post_meta` en `inc/fields.php` con `->where( 'post_type', '=', '<tipo>' )`.

### CPT con página pública (catálogo, fichas)

Cuando cada elemento necesita su propia URL (producto, caso de éxito):

```php
register_post_type( 'acme_product', array(
	'public'       => true,
	'show_in_rest' => true,
	'has_archive'  => false,
	'rewrite'      => array( 'slug' => 'productos', 'with_front' => false ),
	'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
) );
```

más `single-acme_product.php`. Tras añadir un tipo con `rewrite`, hay que regenerar los enlaces
permanentes (el importador ya borra `rewrite_rules`; en el sitio, *Ajustes → Enlaces permanentes → Guardar*).
Si el sitio es multi-país, las URLs se construyen distinto: [multi-pais.md](multi-pais.md).

Si el CPT tiene muchos campos `complex`/`association`/galería, pase a la lectura rápida (abajo).

### Taxonomías

Categorías propias del catálogo: `register_taxonomy( '<prefijo>_category', array( '<tipo>' ), array( 'public' => false, 'show_ui' => true, 'hierarchical' => true, 'show_admin_column' => true, 'show_in_rest' => true ) )`.
El **slug** de la categoría puede servir de ancla (`/productos/#audio`). Campos extra de un término
(imagen, orden): contenedor `term_meta`.

## Campos de página y entradas

- **SEO** (título, descripción, imagen) en la barra lateral de páginas y entradas. Ya incluido.
- Campos extra por página, si el diseño los necesita (tipo de página, grupo de traducción, H1 distinto):
  un contenedor `post_meta` para `page`. Mantenga el **cuerpo de la página en bloques**, no en campos.

## Menús

`register_nav_menus` en `setup.php`: `primary`, `footer`… (más columnas si el footer las tiene). Se editan
en *Apariencia → Menús*; el importador los crea con las páginas. Submenús: elementos hijos. Si el header
tiene un marcado especial para submenús, use `__pfx___menu_tree( 'primary' )` en `header.php`.

## Leer campos en el front: rendimiento

`carbon_get_post_meta()` hace **una consulta SQL por cada campo `complex`, `association` o galería** y no
usa la caché de metadatos de WordPress. En un listado de 30 elementos con varios campos complejos son
cientos de consultas (en un catálogo de unas decenas de productos puede pasar de 600 consultas y de 500 ms por página). Si el sitio tiene
colecciones grandes, lea los campos desde la caché de metadatos:

```php
/** Valor de un campo Carbon a partir de todas las claves de un post/término/opciones. */
function acme_carbon_value( $all, $key ) {
	$simple = '_' . $key;
	if ( array_key_exists( $simple, $all ) ) {
		return $all[ $simple ];                                   // valor simple
	}
	$prefix = $simple . '|';
	$list = $rows = array();
	foreach ( $all as $name => $value ) {
		if ( 0 !== strpos( $name, $prefix ) ) { continue; }
		$parts = explode( '|', substr( $name, strlen( $prefix ) ) ); // [sub, i, depth, prop] o ['', '', i, prop]
		if ( '' === $parts[0] && isset( $parts[2], $parts[3] ) ) {     // lista (galería) o association
			if ( '_empty' !== $parts[3] && '_' !== $value ) { $list[ (int) $parts[2] ][ $parts[3] ] = $value; }
			elseif ( '_' === $value ) { $rows[ (int) $parts[2] ] = $rows[ (int) $parts[2] ] ?? array(); }
		} elseif ( '' !== $parts[0] && isset( $parts[1] ) ) {          // fila de un complex
			$rows[ (int) $parts[1] ][ $parts[0] ] = $value;
		}
	}
	if ( $rows ) { ksort( $rows ); return array_values( $rows ); }
	if ( $list ) {
		ksort( $list );
		return array_values( array_map( fn( $r ) => isset( $r['id'] ) ? $r : ( $r['value'] ?? '' ), $list ) );
	}
	return '';
}

function acme_meta_fast( $post_id, $key ) {
	$meta = get_metadata( 'post', (int) $post_id ) ?: array();           // una consulta por lista de posts, cacheada
	$all  = array_map( fn( $v ) => is_array( $v ) ? ( $v[0] ?? '' ) : $v, $meta );
	return acme_carbon_value( $all, $key );
}
```

Formato de Carbon en la base de datos: `_campo` (simple) · `_campo|||<i>|value` (lista/galería; association
añade `|type`, `|subtype`, `|id`) · `_campo|<sub>|<i>|0|value` (fila `<i>` del complex). Carbon se sigue usando
para **guardar** y en el admin. Complemente con:

- Precargar metadatos y términos en bloque antes de un bucle: `update_meta_cache( 'post', $ids )`,
  `update_object_term_cache( $ids, $tipo )`, `_prime_post_caches( $ids )`.
- Ajustes: una sola consulta `SELECT option_name, option_value FROM wp_options WHERE option_name LIKE '\_<prefijo>\_%'` y `acme_carbon_value()` sobre ese array.
- Datos derivados caros (menús armados, estructuras por país): `set_transient()` con un **número de versión**
  que sube en `save_post`, `deleted_post`, `created_term`, `edited_term`, `wp_update_nav_menu` y al guardar ajustes;
  la clave incluye la versión y nunca hay que vaciar nada a mano.

Mida antes de optimizar (un `mu-plugin` local que imprima número de consultas y tiempo al final del HTML).
Con una lista corta (<10 elementos) no hace falta nada de esto.

## Imágenes

- WordPress genera los tamaños; el tema añade `__pfx__-wide` (1600 px) y miniaturas WebP.
- Pida en el diseño las proporciones reales: `aspect-ratio` en el CSS evita saltos de layout.
- Logos y favicons SVG: `upload_mimes` solo para administradores; limpie los scripts de los SVG al subirlos
  si el cliente va a subir los suyos (ver [problemas-conocidos.md](problemas-conocidos.md)).
