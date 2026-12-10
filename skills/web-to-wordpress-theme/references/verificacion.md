# 10. Verificación

No dé por terminado el tema hasta pasar esta lista **en un WordPress limpio** (no en el que usó para
desarrollar), con `WP_DEBUG` activado.

## Instalación e importación

- [ ] Tema activo sin avisos ni errores PHP (`wp-content/debug.log` vacío).
- [ ] `wp <prefijo> seed` termina sin avisos de medios ni referencias sin resolver.
- [ ] Repetir sin `--force`: mismos números (no se duplica nada).
- [ ] `wp <prefijo> seed --force`: todo se recrea; las imágenes cargan.
- [ ] La importación por *Herramientas → Importar contenido* hace lo mismo.
- [ ] Los enlaces permanentes están en "Nombre de la entrada"; una página interna responde 200 justo
      después de importar (tras una carga de calentamiento).

## Fidelidad con el sitio fuente

Abra el original y el tema lado a lado, en **escritorio y móvil**, página por página:

- [ ] Mismas secciones, mismo orden, mismos textos e imágenes.
- [ ] Mismo header y footer (menús, enlaces, datos de contacto).
- [ ] Tipografía, colores, espaciados y proporciones de imagen iguales (captura de pantalla de cada lado).
- [ ] El JS funciona: menú móvil, carruseles, acordeones, animaciones, transiciones.
- [ ] `prefers-reduced-motion` y navegación solo con teclado: foco visible, saltar al contenido.
- [ ] Con Playwright u otra herramienta, capturas de las páginas principales a 3 anchos (390, 820, 1440);
      si hay una herramienta de accesibilidad (axe), sin errores graves.

## Editor del cliente

- [ ] Añadir, quitar y reordenar cada bloque en una página; la vista previa se ve como el sitio.
- [ ] Cambiar un texto, una imagen y un enlace en cada bloque; se refleja en el front.
- [ ] Cada tipo de contenido se administra desde *Contenido*; el orden y la lista se actualizan.
- [ ] Ajustes del tema: cambiar teléfono, correo y logo actualiza header, footer y datos estructurados.
- [ ] Menús: editar en *Apariencia → Menús*; submenús correctos.
- [ ] Un editor sin permisos de administrador no ve ajustes técnicos, ni el importador, ni sube SVG.

## SEO y datos

- [ ] Cada página tiene title único, meta description y canonical; OG con imagen.
- [ ] En producción (sin `WP_ENVIRONMENT_TYPE`), **sin** `noindex`; en local/staging, con `noindex`.
- [ ] JSON-LD válido (Rich Results Test o `json_decode` en un script).
- [ ] Sitemap sin páginas de CPT sin URL pública. `robots.txt` correcto.
- [ ] Redirecciones 301 de las URL antiguas (probar con `curl -I`).
- [ ] Idiomas/países: `hreflang` entre versiones, selector que lleva a la página equivalente, `<html lang>`.

## Formulario

- [ ] Envío correcto: llega el correo (Mailpit en local) con todos los datos y `Reply-To` del remitente.
- [ ] Errores: campos vacíos, correo inválido; mensaje claro en el idioma de la página.
- [ ] Trampa: un envío con el campo oculto lleno **no** envía correo.
- [ ] Doble envío rápido: el límite por IP responde.
- [ ] Sin JS (desactivado en el navegador): el envío por `admin-post.php` funciona y vuelve con mensaje.

## Rendimiento

- [ ] Lighthouse móvil: LCP razonable, CLS bajo; imagen principal con `fetchpriority="high"`, el resto `lazy`.
- [ ] Número de consultas SQL por página aceptable (decenas, no cientos) en listados grandes.
- [ ] Un CSS y un JS en el front; sin peticiones a dominios de terceros que el original no tuviera.

## Entrega

- [ ] `python tools/package.py` genera el ZIP; se instala en otro WordPress y funciona.
- [ ] El LEEME de implementación está completo y lo entiende alguien que no conoce el proyecto.
- [ ] No quedan tokens (`__pfx__`…), `TODO`, credenciales ni datos de prueba.
- [ ] `WP_DEBUG` apagado en lo que se entrega.
