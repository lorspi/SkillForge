# Módulo: varios idiomas con Polylang

Use este módulo cuando el sitio fuente tiene **la misma estructura en varios idiomas** (`/empresa/` y
`/en/company/`). Si lo que cambia entre versiones es el contenido por país (catálogo, contacto, moneda),
use [multi-pais.md](multi-pais.md); se pueden combinar.

**Polylang** (gratuito) vincula cada página con su traducción, imprime los `hreflang` y gestiona los prefijos
de URL. Sin él, el sitio funciona solo en el idioma por defecto (todas las funciones tienen respaldo).
Requisitos: la versión actual de Polylang pide una versión reciente de WordPress; indíquelo en el LEEME.

## Activarlo

1. Copie `assets/optional/i18n-polylang.php` a `inc/i18n.php` y sustituya los tokens.
2. En `functions.php`: `require __PFX___DIR . '/inc/i18n.php';` **antes** de `inc/helpers.php`.
3. En `header.php`: `<?php echo __pfx___lang_switcher(); ?>` donde el diseño ponga el selector (ES | EN).
4. Use `__pfx___home_url()` en el enlace del logo y `__pfx___lang()` donde necesite el idioma actual.

El módulo aporta: selector, idioma actual y por defecto, una pestaña por idioma en Ajustes del tema
(`tagline_en`…), tipos de contenido propios traducibles, detección del idioma del navegador y la parte de
Polylang del importador.

## Qué se traduce y cómo

| Qué | Cómo |
|---|---|
| Textos fijos del tema (botones, etiquetas, mensajes) | `__( 'Texto en el idioma por defecto', '<slug>' )`. Las demás lenguas en `languages/<locale>.po` y `.mo` (Poedit los genera). El idioma por defecto es el texto fuente |
| Páginas, CPT, entradas, menús | Una versión por idioma, **vinculadas** en Polylang. Las secciones (bloques) de cada página se editan por idioma |
| Ajustes del tema que cambian por idioma | Variante `<clave>_<idioma>` (la lista está en `__pfx___translatable_options()`); `__pfx___opt()` la lee y cae al idioma por defecto si está vacía. Teléfonos, correos y logos son comunes |
| Imágenes | Una sola biblioteca. Alt por idioma en el meta `_alt_<idioma>` (el filtro `__pfx___img_alt` lo usa) |
| Slugs | Cada idioma tiene los suyos (`/empresa/` · `/en/company/`) |
| `hreflang`, `og:locale` | Polylang imprime los `hreflang`; el tema, canonical y `og:locale` |

Marque como traducible todo texto fijo nuevo con `__()` y añada su traducción al `.po`.

## Detección del idioma del navegador

Del lado del navegador (script en línea en `wp_head`), así funciona con **caché de página**. Reglas:
solo en la **primera visita**, solo si entra por la portada del idioma por defecto, **nunca** para bots,
y guarda la elección en una cookie (el selector la actualiza). Desactive la detección propia de Polylang
(`browser => false`; el importador ya lo hace).

## Seed y importador

En `content.json`:

```jsonc
"settings": { "languages": [
  { "slug": "es", "name": "Español", "locale": "es_ES", "flag": "es" },     // el primero es el idioma por defecto
  { "slug": "en", "name": "English", "locale": "en_US", "flag": "us" } ] },
"options": { "tagline": "Lema", "tagline@en": "Tagline" },                    // variantes por idioma con @
"media_alt": { "en": { "foto.jpg": "Photo description" } },
"pages": [
  { "key": "about",    "lang": "es", "group": "about", "slug": "empresa", "title": "Empresa", "blocks": [ … ] },
  { "key": "about-en", "lang": "en", "group": "about", "slug": "company", "title": "Company", "blocks": [ … ] } ],
"menus": { "primary": [ { "page": "about" } ], "primary@en": [ { "page": "about-en" } ] }
```

- **`key`** es único por contenido y por idioma (`about`, `about-en`); **`group`** une las versiones
  de un mismo contenido: todas comparten el mismo valor y el módulo las vincula con `pll_save_post_translations()`.
- Lo mismo para los elementos de los CPT y las entradas (`lang` + `group`). Las páginas hijas llevan como
  `parent` la clave de la página padre **de su idioma**.
- El módulo, al arrancar la importación, crea los idiomas en Polylang y fija: directorio por idioma
  (`/en/`), idioma por defecto sin prefijo, portada de cada idioma en `/en/` (`redirect_lang`), sin detección
  propia ni traducción de medios.
- Menús: `primary@en` se asigna a la ubicación `primary` del idioma `en`.
- Al terminar, limpia la caché de idiomas de Polylang: sin esto `/en/` muestra el blog en lugar de la portada.

## Detalles que muerden

- Las reglas de URL dependen de los idiomas que Polylang registra en `init`; el importador ya borra
  `rewrite_rules`, pero tras importar hay que **cargar el sitio una vez** (o guardar los enlaces permanentes)
  antes de comprobar las páginas internas.
- Si el sitio responde en más de un dominio (local y un túnel de vista previa), añada
  `define( 'PLL_CACHE_HOME_URL', false );` a `wp-config.php` para que Polylang no fije la URL del primer dominio.
- Los campos de Ajustes de un idioma creado **en la misma petición** que el importador no existen aún en
  Carbon: por eso el importador los guarda con `update_option( '_<clave>_<idioma>' )`.
- Un tipo de contenido nuevo es traducible solo si está en el filtro `pll_get_post_types` (ya lo hace el
  módulo para los tipos de `__pfx___content_types()`).
- En el editor de bloques cada idioma se edita aparte: dígaselo al cliente en el LEEME.
