# 7. SEO, URLs y redirecciones

`inc/seo.php` de la plantilla imprime, sin plugin: `<title>`, meta description, canonical, Open Graph,
`twitter:card`, `og:locale` y JSON-LD `Organization` en la portada. Se aparta solo si **Yoast SEO o Rank
Math** están activos (`defined( 'WPSEO_VERSION' )` / `RANK_MATH_VERSION`).

## Lo que el tema decide

| Dato | Origen (en orden) |
|---|---|
| Título | campo SEO de la página → título de WordPress (+ lema en la portada) |
| Descripción | campo SEO de la página → extracto de la entrada → descripción por defecto de Ajustes |
| Imagen al compartir | campo SEO de la página → imagen destacada → imagen por defecto de Ajustes |
| Canonical | el permalink (y un solo `<link rel="canonical">`: se quita el del núcleo) |

Si una página no tiene descripción escrita, puede generarse a partir de su contenido (primer texto del
primer bloque, recortado a ~155 caracteres). Hágalo si el sitio tiene muchas páginas.

## Fuera de producción: noindex

Con `WP_ENVIRONMENT_TYPE` en `local`, `development` o `staging`, el tema envía `noindex,nofollow` y
`robots.txt` bloquea todo. **Es a propósito**: un sitio de pruebas nunca debe indexarse. Consecuencia que
hay que decirle al instalador: **no definir `WP_ENVIRONMENT_TYPE` en el servidor final** (por defecto es
`production`). Esto va en el LEEME de entrega.

## Datos estructurados (JSON-LD)

La plantilla trae `Organization` desde Ajustes. Añada según el sitio:

- `BreadcrumbList` en páginas internas.
- `FAQPage` en páginas con preguntas frecuentes (un bloque FAQ puede alimentarlo).
- `Product` / `ItemList` en catálogos; `LocalBusiness` si hay sede física; `Article` en entradas.
- Con un plugin SEO activo, conserve del tema solo lo que el plugin gratuito no genere, o no imprima el
  del tema para evitar duplicados.

Imprima siempre con `wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )` y filtre los
valores vacíos.

## Sitemap

WordPress genera `/wp-sitemap.xml`. Limite los tipos que entran (`wp_sitemaps_post_types`) a los que tienen
URL pública; los CPT sin página propia no deben aparecer. Con Yoast/Rank Math el sitemap pasa a
`/sitemap_index.xml`: en esos casos redirija el antiguo y avise para reenviarlo a Search Console.

## Redirecciones desde las URL del sitio anterior

`inc/redirects.php`: mapa `ruta antigua → ruta nueva` con 301 en `template_redirect` solo cuando la
petición sería un 404. Complételo con **todas** las URL públicas del sitio fuente (extensión `.html`,
rutas con barra final distinta, `/sitemap-index.xml`, PDF que cambian de carpeta). Si el sitio tenía un
WordPress headless en `/cms`, redirija `/cms/…` a la raíz.

## Idiomas y países

`hreflang` entre versiones y `x-default`: lo imprime Polylang en sitios multi-idioma
([multi-idioma-polylang.md](multi-idioma-polylang.md)); en multi-país lo imprime el tema
([multi-pais.md](multi-pais.md)). `og:locale` sigue al idioma de cada página.

## Analítica y consentimiento

No incluya IDs inventados. Si el cliente usa GA4/GTM: campo en Ajustes, carga **solo en producción y tras
el consentimiento** (banner de cookies + Google Consent Mode v2 con todo denegado por defecto). Si usa Site
Kit, que Site Kit ponga las etiquetas y el tema solo el banner/consentimiento; avise en el admin si ambos
están activos (se contaría doble).
