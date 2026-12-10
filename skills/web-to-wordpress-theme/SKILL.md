---
name: web-to-wordpress-theme
description: Convierte un sitio web hecho desde cero (Astro, React/Vite, Node, HTML estático o cualquier otro) en un tema de WordPress a medida con el contenido ya cargado, para entregarlo al cliente listo para instalar. Crea el tema (secciones como bloques Gutenberg con Carbon Fields incluido, ajustes y tipos de contenido administrables, SEO, formulario de contacto, redirecciones), la semilla de contenido (seed/content.json + medios) y un importador idempotente (WP-CLI y pantalla de admin), y entrega el ZIP con el LEEME de instalación. Cubre módulos opcionales de varios idiomas (Polylang) y varios países con catálogo. Úsala cuando pidan "pasar el sitio a WordPress", "crear el tema WordPress", "plantilla y contenido semilla", "importador de contenido", "bloques Gutenberg a medida", "que el cliente pueda editarlo desde WordPress" o "migrar de Astro/React a WordPress sin headless".
inclusion: manual
---

# De un sitio web a un tema de WordPress con su contenido (plantilla + semilla)

Patrón probado en producción para entregar un sitio diseñado desde cero (Astro, React, Node, HTML…) como
**tema de WordPress administrable**, sin page builders ni plugins de pago: cada sección del diseño es un
bloque del editor, los datos globales y las colecciones se administran desde wp-admin, y un **importador**
carga en cualquier WordPress limpio el mismo contenido del sitio original.

```
Sitio fuente (código + contenido)
      │  1. análisis y mapeo
      ▼
Tema WordPress ──── bloques (secciones) · ajustes · tipos de contenido · SEO · formulario
      │  2. seed/content.json + seed/media/   ◀── script de extracción (reejecutable)
      ▼
Importador idempotente  ──►  wp <prefijo> seed   |   Herramientas → Importar contenido
      │  3. verificación en un WordPress limpio
      ▼
<slug>-theme.zip + LEEME-IMPLEMENTACION.md   ──►  el cliente / quien instala en el servidor
```

## Reglas que no se negocian

1. **El cliente edita contenido, no código.** Todo texto, imagen, enlace, orden y lista visible es un campo.
   Nada del contenido del cliente escrito en PHP.
2. **Paridad de marcado.** El render PHP de cada bloque produce el mismo HTML (clases y atributos `data-*`)
   que el sitio fuente; así su CSS y su JS se reutilizan sin cambios.
3. **El seed nunca lleva IDs.** Imágenes por nombre de archivo (`media:foto.jpg`), contenidos por clave
   (`post:page:contacto`). Se importa igual en cualquier WordPress.
4. **El importador es idempotente** (clave `_<prefijo>_seed`) y es **la única vía** para cargar contenido.
   Nunca XML de WordPress ni copia de base de datos: los IDs de medios cambian y las imágenes se rompen.
5. **Sin dependencias en el servidor**: Carbon Fields va **dentro del tema**; sin Composer, sin Node, sin
   plugins de pago. Plugins gratuitos solo si el proyecto los pide (Contact Form 7, Polylang).
6. **Solo bloques del tema en las páginas** y paleta cerrada en el editor: el cliente no puede romper el diseño.
7. **Fuera de producción, `noindex`.** Un sitio de pruebas jamás se indexa.
8. **Compatible con PHP 7.4 y WordPress 6.5**; escapar toda salida; validar y sanear toda entrada.
9. **Nada de datos de un proyecto en otro.** Ejemplos, prefijos y textos de esta skill son genéricos; el
   contenido de cada cliente vive solo en su repositorio.

## Antes de empezar: pregunte

Si el usuario no lo indicó, pregunte (agrupado, con una recomendación por defecto):

- Dónde está el sitio fuente (ruta o URL) y de dónde sale el contenido (código, sitio publicado, CMS/API).
- Nombre del sitio, **prefijo** (2 a 6 letras), slug del tema, dominio y autor del tema.
- ¿Varios idiomas? ¿Varios países con catálogo propio? ([módulos](#módulos-opcionales))
- Formulario de contacto: sin plugin (por defecto) o Contact Form 7; destinatario del correo.
- Hosting y versión de PHP, ¿hay SSH/WP-CLI?, ¿plugins SEO o de caché ya decididos?
- ¿Se seguirá diseñando en el proyecto fuente y pasando cambios al tema? (decide el flujo de CSS/JS)
- Qué del sitio fuente **no** debe pasarse (paneles de administración propios, webhooks de despliegue, etc.).

## Flujo de trabajo

| Fase | Qué se hace | Referencia |
|---|---|---|
| **1. Análisis** | Inventario del sitio fuente; decidir qué es bloque, ajuste, tipo de contenido, menú, entrada; nombres; campos de cada bloque | [analisis-y-mapeo.md](references/analisis-y-mapeo.md) |
| **2. Esqueleto** | Copiar `assets/theme-template/` al proyecto (`wp-theme/<slug>/`), sustituir los tokens, incluir Carbon Fields | [arquitectura-tema.md](references/arquitectura-tema.md) |
| **3. Diseño** | CSS, fuentes, favicon y JS del sitio fuente al tema; `header.php` y `footer.php` con su marcado | [frontend-css-js.md](references/frontend-css-js.md) |
| **4. Bloques** | Un bloque por diseño de sección: definición, campos y render | [bloques.md](references/bloques.md) |
| **5. Contenido y ajustes** | Ajustes del tema, tipos de contenido, taxonomías, menús, rendimiento de lectura | [contenido-y-campos.md](references/contenido-y-campos.md) |
| **6. Seed e importador** | Script de extracción → `seed/content.json` + `seed/media/`; completar el importador | [seed-e-importador.md](references/seed-e-importador.md) |
| **7. SEO y redirecciones** | Título, descripción, OG, JSON-LD, sitemap, 301 desde las URL antiguas | [seo.md](references/seo.md) |
| **8. Formulario** | Variante sin plugin o Contact Form 7 | [formulario-contacto.md](references/formulario-contacto.md) |
| **9. Módulos** | Idiomas y/o países, si aplican | [multi-idioma-polylang.md](references/multi-idioma-polylang.md) · [multi-pais.md](references/multi-pais.md) |
| **10. Verificar** | Lista completa en un WordPress limpio, lado a lado con el original | [verificacion.md](references/verificacion.md) |
| **11. Entregar** | ZIP, LEEME de implementación, documentación del proyecto, WordPress local | [entrega-y-wordpress-local.md](references/entrega-y-wordpress-local.md) |

Trampas conocidas de todo el proceso: [problemas-conocidos.md](references/problemas-conocidos.md). **Léala
antes de la fase 4**: ahorra horas de depuración con Carbon Fields.

### Ritmo recomendado

1. Haga primero una **rebanada vertical**: portada + header + footer + 2 bloques + importador funcionando.
   Valide con el usuario que se ve igual y que el flujo de importación sirve.
2. Después, el resto de bloques y páginas, de más a menos reutilizados.
3. Deje el formulario, SEO, redirecciones, módulos y empaquetado para el final, sin olvidarlos.

## La plantilla (`assets/theme-template/`)

Esqueleto funcional, genérico, con tokens `__pfx__`, `__PFX__`, `__Pfx__`, `__THEME_SLUG__`,
`__THEME_NAME__`, `__SITE_DOMAIN__`, `__AUTHOR__`. Trae: arranque, Carbon Fields (autoloader), helpers,
tipo de contenido y campos de ejemplo, 6 bloques de ejemplo (portada, texto, características, lista de un
tipo de contenido, llamada a la acción, formulario), setup, SEO, formulario sin plugin con su JS,
redirecciones, **importador + WP-CLI + pantalla de admin**, `seed/content.json` de ejemplo y CSS/JS mínimos.
Los 6 bloques son **ejemplos**: sustitúyalos por los del diseño real; lo reutilizable es la estructura.

Otros recursos:

| Archivo | Para qué |
|---|---|
| `assets/optional/i18n-polylang.php` | Módulo de idiomas (copiar a `inc/i18n.php`) |
| `assets/tools/package.py` | Genera el ZIP del tema y el paquete para el desarrollador |
| `assets/handoff/LEEME-IMPLEMENTACION.md` | Plantilla del documento de instalación para el servidor |

El **PHP de la plantilla está validado** con `php -l` (PHP 8.2) y el núcleo del importador (referencias,
asociaciones, filas de `complex`) se probó con un arnés; el flujo completo contra WordPress lo valida usted en
la fase 10.

## Módulos opcionales

| Necesidad | Módulo |
|---|---|
| Mismo sitio en varios idiomas (`/empresa/` · `/en/company/`) | Polylang: [multi-idioma-polylang.md](references/multi-idioma-polylang.md) + `assets/optional/i18n-polylang.php` |
| Contenido distinto por país (`/co/`, `/us/`) con catálogo, contacto y menús propios, y selector en `/` | [multi-pais.md](references/multi-pais.md) |
| Catálogo con muchas fichas y campos complejos | Lectura rápida de campos: [contenido-y-campos.md](references/contenido-y-campos.md) |
| Captación de newsletter o lista de espera | Skill `brevo-email-marketing` de este repositorio |
| Reservas | Skill `calcom-headless-booking` o `booking-system` |

## Cómo trabajar con el usuario

- Muestre el **mapeo** (tabla sección → bloque → campos) antes de escribir los bloques: es donde un error
  sale caro.
- Al terminar cada fase grande, enseñe qué quedó hecho y qué falta; si encuentra algo del sitio fuente que no
  tiene equivalente limpio en WordPress (animaciones de transición entre páginas, paneles propios), proponga
  una alternativa y deje constancia en la sección "Diferencias con el sitio fuente" de `docs/wordpress.md`.
- No invente contenido, IDs de analítica, claves ni datos de contacto: salen del sitio fuente o se pregunta.
- No modifique el proyecto fuente salvo que el usuario lo pida: el tema y el script de extracción viven en
  su propia carpeta (`wp-theme/`, `tools/`) y el seed se genera **leyendo** el original.
- Resuma al final: qué se creó, cómo importar y probar en local, qué requiere decisión del cliente.
