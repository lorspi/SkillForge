# 3. Bloques (secciones de página)

Cada sección del diseño es un **bloque Gutenberg creado con Carbon Fields**. El editor lo añade, quita y
reordena en cualquier página; sus campos se editan en el panel del bloque. El render PHP produce el **mismo
HTML que la sección del sitio fuente**, así su CSS y su JS se aplican sin cambios.

## Anatomía de un bloque

Tres sitios, siempre en este orden:

1. **`__pfx___block_defs()`** en `inc/blocks.php`: `'<prefijo>_<id>' => array( título, dashicon, descripción )`.
2. **`__pfx___block_fields( $id )`** en `inc/blocks.php`: un `case` con los campos.
3. **`__pfx___render_<id>( $f, $pid )`** en `inc/blocks-render.php`: devuelve el HTML con `ob_start()`/`ob_get_clean()`.

La función de render se localiza sola: `'__pfx___render_' . substr( $id, strlen( '__pfx___' ) )`.
El nombre del bloque en el editor y en el contenido es `carbon-fields/<id con guiones>`
(`acme_hero` → `carbon-fields/acme-hero`). `__pfx___block_names()` los lista para restringir el editor.

```php
// 1. defs
'acme_quote' => array( 'Cita', 'format-quote', 'Una cita destacada con autor.' ),

// 2. campos
case 'acme_quote':
	return array(
		Field::make( 'textarea', 'text', 'Cita' )->set_rows( 3 ),
		Field::make( 'text', 'author', 'Autor' )->set_width( 50 ),
		Field::make( 'select', 'variant', 'Estilo' )->set_options( array( 'light' => 'Claro', 'dark' => 'Oscuro' ) )->set_width( 50 ),
	);

// 3. render
function acme_render_quote( $f, $pid ) {
	ob_start();
	?>
	<blockquote class="quote quote--<?php echo esc_attr( acme_f( $f, 'variant', 'light' ) ); ?> wrap">
		<p><?php echo esc_html( acme_f( $f, 'text' ) ); ?></p>
		<?php if ( $a = acme_f( $f, 'author' ) ) : ?><cite><?php echo esc_html( $a ); ?></cite><?php endif; ?>
	</blockquote>
	<?php
	return ob_get_clean();
}
```

Después: su CSS en `theme.css` y, si lo tiene, su comportamiento en `theme.js`.

## Tipos de campo y cómo se guardan

| Campo | Valor en `$f` | Notas |
|---|---|---|
| `text`, `textarea`, `select` | string | `set_attribute('type','number')` para números |
| `rich_text` | HTML | imprimir con `__pfx___rich()` (wpautop + `wp_kses_post`) |
| `checkbox` | `'yes'` o vacío | en el seed: `"yes"` |
| `image`, `file` | ID del adjunto (int) | `__pfx___img( $id )`, `__pfx___file_url( $id )` |
| `media_gallery` | array de IDs | `->set_type( array( 'image' ) )` |
| `complex` | array de filas (arrays) | `->set_header_template( '<%- title %>' )`, `set_min/max`, `set_layout( 'tabbed-horizontal' )` |
| `association` | array de `{value,type,subtype,id}` | elegir páginas, posts o términos existentes |
| `separator`, `html` | — | solo etiqueta o ayuda en el editor |

## Restricciones de Carbon Fields (aprendidas a golpes)

- **Subcampos de `complex` prohibidos: `value` y `_type`.** Carbon descarta el grupo entero sin avisar (solo
  se ve con `WP_DEBUG`). Para cifras use `number`; para etiquetas, `label`.
- **No hay `association` dentro de un `complex` en bloques.** Alternativa: un `select` con
  `->add_options( 'funcion_que_devuelve_opciones' )`, donde la función devuelve `[ id => "Título" ]` de los
  posts elegibles.
- Los campos de un bloque **no llevan prefijo** (viven dentro del bloque); los de ajustes y posts **sí**.
- Cambiar el **nombre** de un campo ya usado deja el contenido existente sin ese valor: renombre y vuelva
  a importar, o migre.
- `set_mode( 'both' )` muestra la vista previa renderizada y permite editar los campos: es lo que el
  cliente espera (ve el diseño real).
- El render recibe los datos tal cual; **escape siempre** (`esc_html`, `esc_attr`, `esc_url`,
  `wp_kses_post` para HTML del editor). Un campo vacío no debe dejar marcado huérfano (envuelva en `if`).

## Reglas de buen render

- **Paridad de marcado**: copie el HTML del componente fuente con sus clases y atributos `data-*`; sustituya
  solo los textos por campos. Si un cambio de CSS en el origen sigue funcionando en el tema, el mapeo es bueno.
- **Primer bloque = h1**: el título de la portada es el `<h1>`; en el resto de secciones, `<h2>`.
  Los bloques que no son la primera sección no deben imprimir otro `<h1>`.
- **Imágenes**: `__pfx___img()` (srcset, `loading`, `fetchpriority`); la imagen de la primera pantalla con
  `'loading' => 'eager'`. Nunca imprime una imagen rota si falta el archivo.
- **Listas desde CPT**: `__pfx___items( '<tipo>' )` en el render; el bloque solo lleva título e introducción.
- **Anclas y `aria-labelledby`**: `__pfx___id( $titulo )` da ids únicos por petición.
- **Enlaces**: `__pfx___url()` resuelve rutas relativas (`/contacto/`); en sitios con idioma o país las rutas
  del editor ya incluyen el prefijo (`/en/contact/`).
- **Sin lógica de diseño en PHP**: variantes visuales = clases CSS, no estilos en línea.
- Los bloques de **vista previa** del editor cargan `theme.css`; si una sección depende de JS para verse
  (animaciones de entrada ocultas con `opacity:0`), el CSS debe mostrarla cuando falta la clase `js`/`motion`
  o dentro de `.editor-styles-wrapper`, o el editor la verá vacía.

## Bloques que combinan contenido de otros tipos

- **Lista de un CPT** (servicios, equipo, sedes): ver `__pfx___render_services`.
- **Últimas entradas**: `new WP_Query( array( 'posts_per_page' => $n, 'no_found_rows' => true ) )` y reset.
- **Formulario**: `__pfx___contact_form()` ([formulario-contacto.md](formulario-contacto.md)).
- **Datos globales dentro de una sección** (teléfono, correo, sedes): lea de Ajustes o del CPT, no los
  duplique en campos del bloque.
