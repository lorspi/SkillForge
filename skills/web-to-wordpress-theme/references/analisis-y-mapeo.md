# 1. Análisis del sitio fuente y mapeo a WordPress

Antes de escribir PHP, decida qué pieza del sitio fuente se convierte en qué pieza de WordPress. Un mapeo
malo (secciones demasiado específicas, datos repetidos escritos a mano en bloques) se paga en cada cambio del
cliente. Escriba el resultado en `docs/wordpress.md` del proyecto (ver [entrega-y-wordpress-local.md](entrega-y-wordpress-local.md)).

## Paso 1. Inventario

Recorra el código fuente (y el sitio publicado, si existe) y liste:

| Qué | Dónde mirar según la tecnología | Resultado |
|---|---|---|
| Páginas y rutas | Astro: `src/pages`; React/Vite: el router; Node/Express: rutas y vistas; HTML estático: los `.html` | Árbol de páginas con su URL final |
| Secciones por página | Los componentes que cada página compone en orden | Lista ordenada de secciones |
| Datos globales | Header, footer, contacto, redes, logos, textos legales de pie | Ajustes del tema |
| Colecciones repetidas | Listas que se pintan con `map`/`for`: equipo, sedes, productos, servicios, documentos, testimonios | Tipos de contenido (CPT) |
| Entradas con fecha | Blog, novedades, noticias | Entradas nativas (`post`) |
| Menús | Navegación del header y de las columnas del footer | Menús de WordPress |
| Medios | Imágenes, logos, PDF, fuentes, favicon | `seed/media/` y `assets/` |
| Formularios | Contacto, cotización, newsletter | Formulario del tema o Contact Form 7 |
| Comportamiento JS | Menú móvil, carruseles, acordeones, animaciones, detección de país o idioma | `assets/js/theme.js` |
| SEO | Title, description, OG por página, JSON-LD, sitemap, redirecciones desde URL viejas | `inc/seo.php`, `inc/redirects.php` |
| Idiomas y países | Prefijos de URL, textos traducidos, `hreflang` | Módulos [multi-idioma](multi-idioma-polylang.md) y [multi-país](multi-pais.md) |

## Paso 2. Decidir el destino de cada cosa

| Si es… | Entonces… |
|---|---|
| Una sección con marcado propio que aparece en una página (aunque sea solo una vez) | **Bloque** Gutenberg |
| Dos secciones casi iguales (mismo HTML, otra disposición o color) | **Un solo bloque** con un campo `select` de variante, no dos bloques |
| Un dato que se repite en muchas partes (teléfono, correo, logo, dirección) | **Ajuste del tema**, leído con `__pfx___opt()` |
| Una lista de elementos con los mismos campos que varias secciones muestran (equipo, sedes, productos) | **Tipo de contenido** (CPT) + bloque que lo lista solo |
| Una lista corta que solo vive dentro de una sección (3 tarjetas, preguntas frecuentes) | Campo **`complex`** del bloque |
| Una lista de palabras o puntos sin más estructura | Campo **`textarea`** "un elemento por línea" (`__pfx___lines()`) |
| Un texto largo con formato (política legal, artículo) | Bloque **Texto** (`rich_text`) o entrada nativa |
| Contenido con fecha que crece (novedades) | **Entradas** nativas con imagen destacada y categoría |
| Una página con un diseño único irrepetible | Igual un **bloque**: un bloque puede usarse una sola vez |
| Un texto fijo de interfaz (botones, etiquetas, mensajes del formulario) | `__( 'texto', 'dominio' )` en el tema, no un campo |

Regla de granularidad: un bloque por **diseño de sección distinto**, no por página. Si el editor puede querer
la misma sección en otra página, el bloque debe servir sin tocar código.

## Paso 3. Nombrar

- Elija un **prefijo corto en minúsculas** (2 a 6 letras, sin guiones) para funciones, constantes, tipos de
  contenido, campos de ajustes, claves de seed y categoría de bloques. Es lo que evita choques con plugins.
- El **slug del tema** (carpeta y text domain) va en minúsculas con guiones.
- Tipos de contenido: `<prefijo>_<singular>` (`acme_service`). Máximo 20 caracteres.
- Campos de ajustes y de posts: `<prefijo>_<nombre>`. Campos **dentro de un bloque**: sin prefijo.

## Paso 4. Diseñar los campos de cada bloque

- Todo texto visible es un campo; nada de textos del cliente escritos en PHP.
- Campo adecuado: `text` (una línea), `textarea` (varias líneas sin formato), `rich_text` (con formato),
  `image`, `media_gallery`, `file` (PDF), `select` (variantes), `checkbox`, `complex` (filas),
  `association` (elegir contenido existente). Detalle y límites en [bloques.md](bloques.md).
- Enlaces: dos campos, `<nombre>_label` y `<nombre>_href`. El botón no se imprime si falta alguno.
- Defina valores por defecto razonables en el **render**, no solo en el campo: un bloque recién añadido
  debe verse bien.
- Ponga `set_width()` a los campos cortos y `set_help_text()` a todo lo que no sea obvio (formatos, límites).
- Si el diseño pide un máximo de elementos (4 categorías, 6 productos), refléjelo con `set_max()`.

## Paso 5. Plan de contenido semilla

Decida qué se importa (casi siempre **todo** el contenido del sitio fuente) y de dónde sale:

| Origen | Cómo extraerlo |
|---|---|
| Datos en el código (`site.ts`, JSON, Markdown, colecciones de Astro) | Script que lee esos archivos y emite `seed/content.json` |
| HTML ya renderizado (sitio publicado) | Script que descarga y extrae por selector, o transcripción manual si son pocas páginas |
| WordPress headless / API REST existente | Script de descarga con reintentos (ver [seed-e-importador.md](seed-e-importador.md)) |
| Medios | Copiar o descargar a `seed/media/`; nombres de archivo estables y sin espacios |

El seed **no depende de IDs**: imágenes por nombre de archivo, contenidos por clave. Así se importa igual en
cualquier WordPress.

## Entregable de esta fase

Un documento corto con: árbol de páginas, tabla *sección fuente → bloque → campos*, lista de ajustes, lista
de tipos de contenido, menús, formularios, módulos opcionales necesarios y orígenes del contenido. Si algo
es ambiguo (qué es editable, qué idiomas, qué plugins se permiten), **pregunte al usuario antes de seguir**.
