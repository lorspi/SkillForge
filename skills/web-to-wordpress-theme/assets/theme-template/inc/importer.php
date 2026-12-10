<?php
/**
 * Importador: carga en este WordPress el contenido original del sitio guardado en seed/
 * (seed/content.json + seed/media/). Formato y convenciones: references/seed-e-importador.md.
 *
 * Crea o actualiza: ajustes de lectura y enlaces permanentes, medios, ajustes del tema, contenido de
 * cada tipo, entradas del blog, páginas armadas con las secciones del tema y menús.
 *
 * Se puede ejecutar varias veces: lo que importó lo encuentra por la clave `___pfx___seed` y lo
 * actualiza, sin duplicar. --force borra antes todo lo importado.
 *
 * Referencias dentro del JSON (así el seed no depende de IDs de ninguna base de datos):
 *   "media:logo.svg"            → ID del adjunto importado desde seed/media/logo.svg
 *   ["media:a.jpg","media:b.jpg"] → lista de IDs (galería)
 *   ["post:page:contacto"]       → campo association con la página de clave "contacto"
 *   ["post:service:aereo"]       → association con el elemento "aereo" del tipo "service"
 *   ["term:category:noticias"]   → association con una categoría del blog
 * Los nombres de campos de ajustes y de posts pueden ir sin el prefijo del tema: se añade solo.
 *
 * Entradas: `wp __pfx__ seed [--force]` (inc/cli.php) y Herramientas → Importar contenido (inc/admin-import.php).
 */

defined( 'ABSPATH' ) || exit;

class __Pfx___Importer {

	const SEED_KEY = '___pfx___seed';

	private $data;
	private $media = array(); // "logo.svg" => ID
	private $ids   = array(); // "page:home" | "service:aereo" | "post:nota-1" => ID
	private $terms = array(); // "category:noticias" => term ID
	private $log   = array();

	private function log( $line ) {
		$this->log[] = $line;
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::log( $line );
		}
	}

	public function get_log() {
		return $this->log;
	}

	/** Ejecuta toda la importación y devuelve el resumen. Lanza RuntimeException si falla. */
	public function run( $force = false ) {
		if ( ! function_exists( 'carbon_set_post_meta' ) ) {
			throw new RuntimeException( 'Carbon Fields no está cargado. Active primero el tema.' );
		}
		$file = __PFX___DIR . '/seed/content.json';
		if ( ! is_file( $file ) ) {
			throw new RuntimeException( 'Falta seed/content.json: suba el tema completo para importar el contenido.' );
		}
		$this->data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore
		if ( ! is_array( $this->data ) ) {
			throw new RuntimeException( 'seed/content.json no es un JSON válido: ' . json_last_error_msg() );
		}
		$this->data = apply_filters( '__pfx___seed_data', $this->data );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 600 ); // phpcs:ignore -- subida de medios en hostings lentos
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		if ( $force ) {
			$this->purge();
		}

		do_action( '__pfx___import_start', $this->data );

		$this->settings();
		$this->import_media();
		$this->options();
		$this->categories();
		$this->page_shells();   // 1. páginas vacías: así otros contenidos pueden apuntar a ellas
		$this->types();         // 2. contenido de cada tipo
		$this->blog_posts();    // 3. entradas
		$this->page_content();  // 4. secciones de cada página (pueden apuntar a lo anterior)
		$this->menus();
		$this->reading();

		do_action( '__pfx___import_after', $this );

		// Las reglas de URL dependen de los enlaces permanentes y de lo creado en esta misma petición:
		// se descartan para que se regeneren en la próxima carga (si no, las páginas internas dan 404).
		delete_option( 'rewrite_rules' );

		$summary = sprintf(
			'Contenido importado: %d páginas, %d elementos de contenido, %d entradas y %d archivos.',
			count( $this->data['pages'] ?? array() ),
			array_sum( array_map( 'count', $this->data['types'] ?? array() ) ),
			count( $this->data['posts'] ?? array() ),
			count( $this->media )
		);
		$this->log( $summary );
		return $summary;
	}

	// ---------- utilidades ----------

	/** Nombre con el prefijo del tema (si aún no lo lleva). */
	private function pfx( $name ) {
		return 0 === strpos( $name, '__pfx___' ) ? $name : '__pfx___' . $name;
	}

	/** Tipo de contenido: el nombre tal cual si existe, o con el prefijo del tema. */
	private function post_type( $name ) {
		return post_type_exists( $name ) ? $name : $this->pfx( $name );
	}

	private function find( $type, $key ) {
		$found = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'meta_key' => self::SEED_KEY, 'meta_value' => $key, 'posts_per_page' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );
		return $found ? (int) $found[0] : 0;
	}

	/** Crea o actualiza un post encontrado por su clave de seed. */
	private function upsert( $type, $key, $data ) {
		$id   = $this->find( $type, $key );
		$post = array_merge( array( 'post_type' => $type, 'post_status' => 'publish' ), $data );
		if ( $id ) {
			$post['ID'] = $id;
			wp_update_post( wp_slash( $post ) );
		} else {
			$id = wp_insert_post( wp_slash( $post ), true );
			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( $id->get_error_message() );
			}
			update_post_meta( $id, self::SEED_KEY, $key );
		}
		return (int) $id;
	}

	/**
	 * Convierte las referencias del JSON: "media:x" → ID; lista de "post:/term:" → association;
	 * filas de complex → con el tipo de grupo por defecto de Carbon ("_").
	 */
	private function prepare( $value ) {
		if ( is_string( $value ) ) {
			if ( 0 === strpos( $value, 'media:' ) ) {
				$name = substr( $value, 6 );
				if ( ! isset( $this->media[ $name ] ) ) {
					$this->log( "Aviso: falta el medio {$name}" );
				}
				return $this->media[ $name ] ?? 0;
			}
			return $value;
		}
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( $value && $this->is_list( $value ) && ! array_filter( $value, fn( $v ) => ! is_string( $v ) || ! preg_match( '/^(post|term):/', $v ) ) ) {
			return $this->association( $value );
		}
		$out = array();
		foreach ( $value as $k => $v ) {
			$out[ $k ] = $this->prepare( $v );
		}
		// Galería: lista solo de "media:…" → se descartan los que no existen.
		if ( $value && $this->is_list( $value ) && ! array_filter( $value, fn( $v ) => ! is_string( $v ) || 0 !== strpos( $v, 'media:' ) ) ) {
			return array_values( array_filter( $out ) );
		}
		// Filas de un complex: lista de arrays asociativos → cada fila con su tipo de grupo.
		if ( $out && $this->is_list( $out ) && is_array( $out[0] ) && ! isset( $out[0]['value'] ) ) {
			$out = array_map( fn( $row ) => array( '_type' => '_' ) + $row, $out );
		}
		return $out;
	}

	/** Lista con claves 0..n-1 (array_is_list necesita PHP 8.1). */
	private function is_list( $value ) {
		return is_array( $value ) && array_keys( $value ) === range( 0, count( $value ) - 1 );
	}

	/** ["post:page:contacto", "term:category:noticias"] → valor de un campo association de Carbon. */
	private function association( $refs ) {
		$items = array();
		foreach ( $refs as $ref ) {
			list( $kind, $subtype, $key ) = array_pad( explode( ':', $ref, 3 ), 3, '' );
			$id = 'term' === $kind ? ( $this->terms[ "{$subtype}:{$key}" ] ?? 0 ) : ( $this->ids[ "{$subtype}:{$key}" ] ?? 0 );
			if ( ! $id ) {
				$this->log( "Aviso: referencia sin resolver {$ref}" );
				continue;
			}
			$items[] = array( 'value' => "{$kind}:{$subtype}:{$id}", 'type' => $kind, 'subtype' => 'post' === $kind ? get_post_type( $id ) : $subtype, 'id' => (int) $id );
		}
		return $items;
	}

	/** Guarda campos de un post (Carbon). */
	private function meta( $id, $fields ) {
		foreach ( (array) $fields as $k => $v ) {
			carbon_set_post_meta( $id, $this->pfx( $k ), $this->prepare( $v ) );
		}
	}

	/** Bloque Carbon serializado. */
	private function block( $type, $data ) {
		return serialize_block( array(
			'blockName'    => 'carbon-fields/' . str_replace( '_', '-', $this->pfx( $type ) ),
			'attrs'        => array( 'data' => $this->prepare( $data ) ),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		) );
	}

	// ---------- pasos ----------

	private function purge() {
		$types = array_merge( array( 'page', 'post', 'attachment' ), array_keys( __pfx___content_types() ) );
		$ids   = get_posts( array( 'post_type' => $types, 'post_status' => 'any', 'meta_key' => self::SEED_KEY, 'posts_per_page' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );
		foreach ( $ids as $id ) {
			'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
		}
		foreach ( array_keys( $this->data['menus'] ?? array() ) as $location ) {
			$menu = wp_get_nav_menu_object( $this->menu_name( $location ) );
			if ( $menu ) {
				wp_delete_nav_menu( $menu->term_id );
			}
		}
		$this->log( sprintf( 'Eliminados %d elementos anteriores.', count( $ids ) ) );
	}

	/** Entrada y página de ejemplo de WordPress, solo mientras nadie las haya tocado. */
	private function remove_samples() {
		foreach ( array( array( 'post', array( 'hello-world', 'hola-mundo' ) ), array( 'page', array( 'sample-page', 'pagina-ejemplo' ) ) ) as [ $type, $slugs ] ) {
			foreach ( $slugs as $slug ) {
				$p = get_page_by_path( $slug, OBJECT, $type );
				if ( $p && ! get_post_meta( $p->ID, self::SEED_KEY, true ) && $p->post_modified_gmt === $p->post_date_gmt ) {
					wp_delete_post( $p->ID, true );
					$this->log( "Eliminado el contenido de ejemplo: {$slug}" );
				}
			}
		}
	}

	private function settings() {
		$this->remove_samples();
		$s = $this->data['settings'] ?? array();
		foreach ( array( 'blogname', 'blogdescription', 'timezone_string', 'date_format', 'time_format', 'WPLANG' ) as $option ) {
			if ( isset( $s[ $option ] ) ) {
				update_option( $option, $s[ $option ] );
			}
		}
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( $s['permalink_structure'] ?? '/%postname%/' ); // actualiza la opción y el objeto de esta petición
		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
	}

	private function import_media() {
		$alts     = (array) ( $this->data['media'] ?? array() );
		$files    = glob( __PFX___DIR . '/seed/media/*.*' ) ?: array();
		$repaired = 0;
		foreach ( $files as $path ) {
			$name = basename( $path );
			$key  = 'media:' . $name;
			$id   = $this->find( 'attachment', $key );
			// El registro existe pero su archivo no (contenido traído por un XML de WordPress, una copia de
			// la base sin wp-content/uploads, una migración interrumpida…): se devuelve el archivo bajo el
			// mismo ID para que todo lo que apunta a él siga funcionando.
			if ( $id && ! $this->has_file( $id ) ) {
				if ( $this->restore_file( $id, $path ) ) {
					$repaired++;
				} else {
					wp_delete_attachment( $id, true );
					$id = 0;
				}
			}
			if ( ! $id ) {
				$tmp = wp_tempnam( $name );
				copy( $path, $tmp );
				$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, null, array( 'post_title' => pathinfo( $name, PATHINFO_FILENAME ) ) );
				if ( is_wp_error( $id ) ) {
					$this->log( "Aviso: {$name}: " . $id->get_error_message() );
					@unlink( $tmp ); // phpcs:ignore
					continue;
				}
				update_post_meta( $id, self::SEED_KEY, $key );
			}
			if ( isset( $alts[ $name ] ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', $alts[ $name ] );
			}
			// Texto alternativo en otros idiomas: "media_alt": { "en": { "foto.jpg": "..." } } (módulo multi-idioma).
			foreach ( (array) ( $this->data['media_alt'] ?? array() ) as $lang => $list ) {
				if ( isset( $list[ $name ] ) ) {
					update_post_meta( $id, '_alt_' . $lang, $list[ $name ] );
				}
			}
			$this->media[ $name ] = (int) $id;
		}
		$this->log( sprintf( 'Medios: %d archivos.', count( $this->media ) ) );
		if ( $repaired ) {
			$this->log( sprintf( 'Medios reparados: %d archivos que faltaban en wp-content/uploads se restauraron desde el tema.', $repaired ) );
		}
	}

	private function has_file( $id ) {
		$file = get_attached_file( $id );
		return $file && is_file( $file );
	}

	/** Copia el archivo del seed a la ruta del adjunto y regenera sus tamaños. */
	private function restore_file( $id, $seed_path ) {
		$relative = (string) get_post_meta( $id, '_wp_attached_file', true );
		if ( ! $relative ) {
			return false;
		}
		$uploads = wp_get_upload_dir();
		$target  = trailingslashit( $uploads['basedir'] ) . $relative;
		if ( ! wp_mkdir_p( dirname( $target ) ) || ! copy( $seed_path, $target ) ) {
			return false;
		}
		$meta = wp_generate_attachment_metadata( $id, $target );
		if ( $meta ) {
			wp_update_attachment_metadata( $id, $meta );
		}
		return true;
	}

	/** Ajustes del tema (Ajustes del tema en wp-admin). */
	private function options() {
		foreach ( (array) ( $this->data['options'] ?? array() ) as $k => $v ) {
			if ( false !== strpos( $k, '@' ) ) {
				// "tagline@en": variante por idioma. Se guarda como Carbon guarda una opción (con "_" delante)
				// para que funcione aunque el campo de ese idioma se registre recién en la próxima petición.
				list( $base, $lang ) = explode( '@', $k, 2 );
				update_option( '_' . $this->pfx( $base ) . '_' . $lang, $this->prepare( $v ) );
				continue;
			}
			carbon_set_theme_option( $this->pfx( $k ), $this->prepare( $v ) );
		}
	}

	/** ID de WordPress de un contenido importado ("page:home", "service:aereo", "post:nota"). Para los módulos opcionales. */
	public function id( $ref ) {
		return (int) ( $this->ids[ $ref ] ?? 0 );
	}

	private function categories() {
		foreach ( (array) ( $this->data['categories'] ?? array() ) as $key => $name ) {
			$term = term_exists( $name, 'category' ) ?: wp_insert_term( $name, 'category', array( 'slug' => sanitize_title( $key ) ) );
			if ( ! is_wp_error( $term ) ) {
				$this->terms[ "category:{$key}" ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			}
		}
	}

	/** Páginas sin secciones todavía, para tener sus IDs y su jerarquía. */
	private function page_shells() {
		$order = 0;
		foreach ( (array) ( $this->data['pages'] ?? array() ) as $page ) {
			$parent = ! empty( $page['parent'] ) ? ( $this->ids[ 'page:' . $page['parent'] ] ?? 0 ) : 0;
			$id     = $this->upsert( 'page', 'page:' . $page['key'], array(
				'post_title'  => $page['title'],
				'post_name'   => $page['slug'] ?? sanitize_title( $page['title'] ),
				'post_parent' => $parent,
				'menu_order'  => ++$order,
			) );
			$this->ids[ 'page:' . $page['key'] ] = $id;
			do_action( '__pfx___seed_item', $id, 'page', $page );
		}
	}

	/** Contenido de cada tipo propio: "types": { "service": [ { key, title, order, meta } ] }. */
	private function types() {
		foreach ( (array) ( $this->data['types'] ?? array() ) as $name => $rows ) {
			$type = $this->post_type( $name );
			$i    = 0;
			foreach ( $rows as $row ) {
				$id = $this->upsert( $type, "{$name}:" . $row['key'], array( 'post_title' => $row['title'], 'menu_order' => $row['order'] ?? ++$i ) );
				$this->ids[ "{$name}:" . $row['key'] ] = $id;
				do_action( '__pfx___seed_item', $id, $type, $row );
			}
			// Los campos se guardan al final de cada tipo: pueden apuntar a páginas y a elementos anteriores.
			foreach ( $rows as $row ) {
				$this->meta( $this->ids[ "{$name}:" . $row['key'] ], $row['meta'] ?? array() );
			}
		}
	}

	private function blog_posts() {
		$i = 0;
		foreach ( (array) ( $this->data['posts'] ?? array() ) as $post ) {
			$cats = array();
			foreach ( (array) ( $post['categories'] ?? array() ) as $c ) {
				if ( isset( $this->terms[ "category:{$c}" ] ) ) {
					$cats[] = $this->terms[ "category:{$c}" ];
				}
			}
			$id = $this->upsert( 'post', 'post:' . $post['key'], array(
				'post_title'    => $post['title'],
				'post_name'     => $post['slug'] ?? sanitize_title( $post['title'] ),
				'post_excerpt'  => $post['excerpt'] ?? '',
				'post_content'  => $post['content'] ?? '',
				'post_category' => $cats,
				'post_date'     => ! empty( $post['date'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $post['date'] ) ) : gmdate( 'Y-m-d H:i:s', time() - ( ++$i ) * DAY_IN_SECONDS ),
			) );
			$this->ids[ 'post:' . $post['key'] ] = $id;
			do_action( '__pfx___seed_item', $id, 'post', $post );
			if ( ! empty( $post['image'] ) ) {
				set_post_thumbnail( $id, (int) $this->prepare( $post['image'] ) );
			}
		}
	}

	/** Secciones (bloques) y SEO de cada página. */
	private function page_content() {
		foreach ( (array) ( $this->data['pages'] ?? array() ) as $page ) {
			$id     = $this->ids[ 'page:' . $page['key'] ];
			$blocks = array_map( fn( $b ) => $this->block( $b['type'], $b['data'] ?? array() ), (array) ( $page['blocks'] ?? array() ) );
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => implode( "\n\n", $blocks ) ) ) );
			$this->meta( $id, array(
				'seo_title' => $page['seo']['title'] ?? '',
				'seo_desc'  => $page['seo']['desc'] ?? '',
				'seo_img'   => $page['seo']['image'] ?? '',
			) );
		}
	}

	private function menu_name( $location ) {
		return '__THEME_NAME__ – ' . $location;
	}

	/** "menus": { "primary": [ { "page": "clave", "children": [...] }, { "label": "Blog", "url": "/blog/" } ] }. */
	private function menus() {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		foreach ( (array) ( $this->data['menus'] ?? array() ) as $location_key => $tree ) {
			// "primary" = menú por defecto; "primary@en" = el de ese idioma (lo asigna el módulo multi-idioma).
			list( $location, $lang ) = array_pad( explode( '@', $location_key, 2 ), 2, '' );
			$name = $this->menu_name( $location_key );
			$old  = wp_get_nav_menu_object( $name );
			if ( $old ) {
				wp_delete_nav_menu( $old->term_id );
			}
			$menu_id = wp_create_nav_menu( $name );
			if ( is_wp_error( $menu_id ) ) {
				$this->log( "Aviso: no se pudo crear el menú {$location}." );
				continue;
			}
			$add = function ( $items, $parent = 0 ) use ( &$add, $menu_id ) {
				foreach ( $items as $item ) {
					if ( ! empty( $item['page'] ) ) {
						$page_id = $this->ids[ 'page:' . $item['page'] ] ?? 0;
						if ( ! $page_id ) {
							$this->log( 'Aviso: el menú apunta a una página que no existe: ' . $item['page'] );
							continue;
						}
						$args = array( 'menu-item-object-id' => $page_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type' );
						if ( ! empty( $item['label'] ) ) {
							$args['menu-item-title'] = $item['label'];
						}
					} else {
						$args = array( 'menu-item-type' => 'custom', 'menu-item-title' => $item['label'] ?? '', 'menu-item-url' => home_url( $item['url'] ?? '/' ) );
					}
					$id = wp_update_nav_menu_item( $menu_id, 0, $args + array( 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent ) );
					if ( ! is_wp_error( $id ) && ! empty( $item['children'] ) ) {
						$add( $item['children'], $id );
					}
				}
			};
			$add( (array) $tree );
			if ( '' === $lang ) {
				$locations[ $location ] = (int) $menu_id;
			}
			do_action( '__pfx___seed_menu', $location, $lang, (int) $menu_id );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/** Portada y página de entradas. */
	private function reading() {
		$s = $this->data['settings'] ?? array();
		if ( ! empty( $s['front_page'] ) && isset( $this->ids[ 'page:' . $s['front_page'] ] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $this->ids[ 'page:' . $s['front_page'] ] );
		}
		if ( ! empty( $s['posts_page'] ) && isset( $this->ids[ 'page:' . $s['posts_page'] ] ) ) {
			update_option( 'page_for_posts', $this->ids[ 'page:' . $s['posts_page'] ] );
		}
	}
}
