# 9. WordPress local, paquete de entrega e instalación

## WordPress local para desarrollar

Cualquier entorno vale (LocalWP, wp-env, Docker, XAMPP). Con **LocalWP** (gratuito):

1. Cree un sitio limpio (PHP 8.x, MySQL, nginx o Apache). Puede ubicarlo en otra unidad.
2. **Enlace simbólico** del tema, para que los cambios del repositorio se vean al recargar:
   - Windows (CMD como administrador o *junction*, que no pide privilegios):
     `mklink /J "<sitio>\app\public\wp-content\themes\<slug>" "<repo>\wp-theme\<slug>"`
   - macOS/Linux: `ln -s <repo>/wp-theme/<slug> <sitio>/app/public/wp-content/themes/<slug>`
   Con enlace, Carbon Fields no deduce su URL: la plantilla ya define `Carbon_Fields\URL`.
3. Active el tema, instale Contact Form 7 / Polylang si el proyecto los usa.
4. Importe el contenido: `wp <prefijo> seed` (WP-CLI del sitio; LocalWP trae un shell "Open site shell") o
   *Herramientas → Importar contenido*.
5. Ajustes → Enlaces permanentes → "Nombre de la entrada" → Guardar.
6. Correos de prueba: Mailpit (incluido en Local) para ver los mensajes del formulario.
7. **WP_DEBUG** en `wp-config.php` durante el desarrollo (Carbon solo muestra sus errores así); apáguelo al entregar.

Si el cliente revisa el avance por un túnel (Cloudflare Tunnel, ngrok), el sitio responde bajo otro host: en el
`wp-config.php` **local** puede fijar `WP_HOME`/`WP_SITEURL` desde el host de la petición
(`'http://' . $_SERVER['HTTP_HOST']`). Es solo para local; nunca en el servidor final.

Un script de ayuda que lance `wp` con el PHP y la base de datos del sitio de Local ahorra tiempo
(`wp-<proyecto>.sh <comando>`): documente en `docs/wordpress.md` cómo usarlo y qué cambia si se recrea el sitio
(puerto de MySQL, carpeta `run`).

## `docs/wordpress.md` del proyecto

Documente, para quien herede el tema: tabla *pieza → dónde → qué hace*, modelo de contenido, tabla
*componente fuente → bloque → función de render*, cómo añadir una sección nueva, entorno local,
cómo regenerar el seed, diferencias con el sitio fuente (qué **no** se pasó y por qué) y notas de rendimiento.

## Paquete de entrega

`assets/tools/package.py` genera en `dist/`:

- `<slug>-theme.zip`: el tema, listo para *Apariencia → Temas → Añadir → Subir tema*. La carpeta raíz del
  ZIP es el slug. Incluye `inc/vendor/carbon-fields/` y `seed/`.
- `<slug>-paquete-desarrollador.zip`: el ZIP del tema + `LEEME-IMPLEMENTACION.md`, para quien instala en el
  servidor sin conocer el proyecto.

Plantilla del LEEME: `assets/handoff/LEEME-IMPLEMENTACION.md` (cópiela a `docs/handoff/` y complete lo que
está entre `{{…}}`). Es la pieza que más evita idas y vueltas con el instalador: escríbala **para alguien
que nunca vio el proyecto**.

Antes de empaquetar:

- `WP_DEBUG` sin errores; ningún `__pfx__`/`TODO` en el código; sin credenciales ni IDs de prueba.
- El ZIP pesa lo razonable (suele superar 8 a 12 MB por Carbon y las imágenes del seed): confirme el límite de
  subida del hosting o ofrezca la alternativa FTP.
- Si hay capturas o documentación para el cliente, vayan fuera del ZIP del tema.

## Instalación en el servidor (lo que dice el LEEME)

1. WordPress limpio en la raíz del dominio (idioma del sitio en *Ajustes → Generales*). **No** definir
   `WP_ENVIRONMENT_TYPE` como `staging`/`development`/`local` (el tema marcaría el sitio `noindex`).
2. Instalar y activar los plugins necesarios **antes** de importar (CF7, Polylang…).
3. Subir y activar el tema (o FTP a `wp-content/themes/`).
4. **Importar el contenido** con *Herramientas → Importar contenido* o `wp <prefijo> seed`. Nunca con el
   importador XML de WordPress ni copiando la base de datos de otro WordPress (imágenes rotas por IDs).
5. *Ajustes → Enlaces permanentes → Guardar*.
6. SMTP gratuito con una cuenta del dominio; revisar destinatario del formulario.
7. Analítica (una sola vía: Site Kit **o** IDs en Ajustes), Search Console y reenviar el sitemap.
8. Caché de página del hosting, activada (la plantilla es compatible); regenerar miniaturas si se importó antes de activar el tema (`wp media regenerate --yes`).
9. Si había un sitio anterior en el dominio: copia de seguridad, retirar los archivos que el servidor serviría
   antes que WordPress (`index.html`, carpetas estáticas) y comprobar las redirecciones 301.

Pasos y comprobaciones finales (`/`, una página interna, el formulario, el código fuente sin `noindex`):
ver [verificacion.md](verificacion.md).

## Qué administra el cliente

Cierre el LEEME con una tabla *dónde en wp-admin → qué*: Páginas (secciones del editor), cada tipo de contenido,
Ajustes del tema, Menús, entradas, formulario, SEO por página. Y los **límites**: cambios de diseño o de
estructura de una sección piden desarrollo; cambios de texto, imágenes, orden y contenido, no.
