# Problemas conocidos y cómo evitarlos

Lista de trampas reales de este patrón. Revísela antes de dar el tema por terminado.

## Carbon Fields

| Síntoma | Causa | Solución |
|---|---|---|
| Un grupo de un `complex` desaparece al guardar | Subcampo llamado `value` o `_type` | Renombrar (`number`, `label`…). Solo se ve el aviso con `WP_DEBUG` |
| Los campos salen sin estilos / el panel no carga | URL de Carbon mal deducida (carpeta del tema con enlace simbólico) | Definir `Carbon_Fields\URL` (ya está en `carbon.php`) |
| Carbon "no arranca" | Se cargó `config.php` antes de `boot()` | Dejar que `boot()` lo cargue |
| Pantalla en blanco o JS roto en el admin | `SCRIPT_DEBUG` activo (solo se incluye el build minificado) | Desactivarlo |
| `association` dentro de `complex` no funciona en bloques | Limitación de Carbon | `select` con `add_options( 'callback' )` |
| 600+ consultas SQL en un listado | `carbon_get_*()` consulta por campo complejo | Lectura desde la caché de metadatos ([contenido-y-campos.md](contenido-y-campos.md)) |
| Un campo "se pierde" tras renombrarlo | El contenido guardado tiene el nombre viejo | Reimportar o migrar |

## Contenido e importación

| Síntoma | Causa | Solución |
|---|---|---|
| Imágenes rotas tras migrar | Se usó XML/copia de BD: los IDs de medios no coinciden y faltan los archivos | Importar siempre con el importador del tema (restaura archivos bajo el mismo ID) |
| Bloques corruptos tras importar | Falta `wp_slash()` al insertar `post_content` con JSON | Ya está en el importador; no lo quite |
| Páginas internas dan 404 recién importado | Reglas de reescritura creadas antes de los enlaces permanentes/idiomas | `delete_option( 'rewrite_rules' )` al terminar (ya está) y cargar el sitio una vez |
| El importador duplica contenido | Cambió la `key` del seed | Las claves son la identidad: manténgalas estables |
| El importador tarda y se corta | Hosting lento con muchas imágenes | `set_time_limit( 600 )`; subir el seed por lotes o usar WP-CLI |
| Se pierden ediciones del cliente | Reimportó sin `--force` y el seed sobrescribe | Avisar en el LEEME: importar es para la **carga inicial** |

## Front y diseño

| Síntoma | Causa | Solución |
|---|---|---|
| El editor muestra secciones vacías | El CSS oculta contenido hasta que el JS lo anima | Mostrar sin la clase `js`/`motion` o dentro de `.editor-styles-wrapper` |
| Layout distinto al original | Marcado o clases distintos | Copiar el HTML del componente original con sus clases |
| Salto de layout al cargar | Imágenes sin dimensiones | `aspect-ratio` en el CSS; `wp_get_attachment_image` ya trae `width/height` |
| La fuente parpadea o tarda | Sin precarga ni `font-display` | Precargar la fuente del LCP; `swap` |
| El logo desaparece en cierto ancho | `flex-shrink` en una cabecera apretada | `flex-shrink: 0` en el logo |
| Estilos de bloques del núcleo chocan | `wp-block-library` cargado | `setup.php` lo quita fuera de las entradas |

## Correo, caché y entorno

| Síntoma | Causa | Solución |
|---|---|---|
| Los mensajes del formulario no llegan o caen en spam | `wp_mail()` sin SMTP | Plugin SMTP gratuito con una cuenta del dominio |
| "La sesión expiró" en el formulario | Nonce congelado en una página cacheada | Sin nonce (como la plantilla) o excluir la página de la caché |
| El sitio sale con `noindex` en producción | `WP_ENVIRONMENT_TYPE` = staging/development/local | No definirlo en el servidor final |
| CF7 no se activa | CF7 6.2+ exige PHP 8.3 | CF7 6.1.x con PHP 7.4–8.2 |
| Errores de sintaxis en el hosting | Hosting con PHP 7.4 | No usar `match`, enums, `readonly`, `array_is_list`, propiedades tipadas union. La plantilla ya cumple 7.4 |
| Miniaturas sin WebP | El servidor no soporta WebP | Se genera solo si GD/Imagick lo soportan; si se importó antes de activar el tema: `wp media regenerate --yes` |
| Dos medidas de analítica | Site Kit + IDs del tema a la vez | Una sola vía; el tema avisa en el admin |

## Seguridad

- Escapar **toda** salida; `wp_kses_post()` para HTML del editor. Nunca `echo $f['x']` sin escapar.
- Subida de SVG solo a administradores. Si los clientes subirán sus propios SVG, **sanitícelos** (eliminar
  `<script>`, atributos `on*`, `javascript:`) con un filtro `wp_handle_upload_prefilter` o una librería de
  saneado antes de aceptarlos.
- El importador y su página son solo para `manage_options` y con nonce; el endpoint del formulario es público:
  validar, sanear, limitar por IP.
- No guarde claves de API en el tema ni en el seed.
- Plugins SMTP, CF7, Polylang: indique las versiones probadas en el LEEME.
