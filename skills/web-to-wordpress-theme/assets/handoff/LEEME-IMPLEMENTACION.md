# {{NOMBRE DEL SITIO}} · Paquete de implementación WordPress

Este paquete trae todo lo necesario para montar el sitio de {{NOMBRE DEL SITIO}} ({{dominio}}) en una instalación **limpia** de WordPress: el tema, el contenido del sitio actual listo para importar y estas instrucciones.

{{Si reemplaza un sitio anterior: una frase sobre qué había antes y qué cambia. Tabla de URLs públicas que se mantienen.}}

No requiere plugins de pago, Composer ni Node.js en el servidor. {{Plugins gratuitos necesarios: Contact Form 7 / Polylang / ninguno.}}

## Contenido del paquete

| Archivo | Qué es |
|---|---|
| `{{slug}}-theme.zip` | El tema **{{NOMBRE}}**, listo para *Apariencia → Temas → Subir tema*. Incluye Carbon Fields (campos personalizados, GPL-2.0) y la carpeta `seed/` con el contenido a importar: textos, {{N}} imágenes{{, N productos…}}. |
| `LEEME-IMPLEMENTACION.md` | Este documento. |

## Requisitos

| | Mínimo | Probado con |
|---|---|---|
| WordPress | 6.5 | {{versión}} |
| PHP | 7.4 | {{versión}} |
| Extensiones PHP | `zip`, `gd` o `imagick`, `dom` (`libxml`) | |
| Subida de archivos | {{tamaño del ZIP + margen}} MB | |
| {{Plugin}} | {{versión mínima}} | {{versión}} |

{{Nota de compatibilidad de plugins y PHP, si aplica (p. ej. Contact Form 7 6.2+ exige PHP 8.3).}}

## Antes de empezar: el sitio actual

{{Qué hay hoy en el dominio y qué hay que retirar o respaldar antes de instalar. Si no hay sitio previo, elimine esta sección.}}

1. Haga una copia de seguridad del hosting completo (archivos y base de datos).
2. {{Retirar archivos estáticos que el servidor serviría antes que WordPress (`index.html`, carpetas…).}}

## Instalación paso a paso

### 1. WordPress limpio en la raíz

Instale WordPress en {{la raíz de dominio / ruta}} y, en *Ajustes → Generales*, ponga el idioma en **{{idioma}}**.

En `wp-config.php` **no** defina `WP_ENVIRONMENT_TYPE` como `staging`, `development` ni `local`. Fuera de producción, el tema marca todo como `noindex,nofollow`, bloquea `robots.txt` y no carga la analítica. Si no define la constante, WordPress asume `production`, que es lo correcto en el servidor final.

### 2. {{Plugins}}

*Plugins → Añadir nuevo* → {{plugin}} → Instalar → **Activar**. Instálelo **antes de importar**: {{qué crea el importador con él}}.

### 3. Subir y activar el tema

*Apariencia → Temas → Añadir tema → Subir tema* → `{{slug}}-theme.zip` → **Instalar ahora** → **Activar**.

Si el hosting no deja subir un archivo de ese tamaño, descomprima el ZIP y suba la carpeta `{{slug}}/` por FTP a `wp-content/themes/`. Luego actívelo desde *Apariencia → Temas*.

### 4. Importar el contenido

> **Importante:** el contenido se carga **solo** con el importador del tema. No use *Herramientas → Exportar/Importar* de WordPress (archivo XML) ni copie la base de datos de otra instalación. Esas vías traen los registros de las imágenes pero no sus archivos, y las secciones guardan los IDs de los medios, que cambian entre instalaciones: el resultado son imágenes rotas.

**Opción A, desde el admin (sin SSH):** *Herramientas → Importar contenido* → **Importar contenido**. {{Tiempo estimado.}}

**Opción B, por SSH con WP-CLI:**

```bash
wp {{prefijo}} seed
```

Las dos hacen lo mismo:

- **Medios:** sube {{N}} archivos a la biblioteca, con textos alternativos.
- {{Lista de lo que crea: ajustes, páginas, tipos de contenido, entradas, menús, formulario…}}
- **Configuración:** enlaces permanentes en `/%postname%/`, zona horaria {{zona}}{{, portada…}}.

Se puede repetir: lo ya importado se actualiza y no se duplica. La casilla *Borrar primero todo lo importado* (o `wp {{prefijo}} seed --force`) lo elimina y lo crea de nuevo. En ambos casos se sobrescriben los cambios hechos a mano sobre el contenido importado.

### 5. Ajustes finales

1. *Ajustes → Enlaces permanentes* → **Guardar cambios**.
2. **Correo:** instale un plugin SMTP gratuito (por ejemplo *WP Mail SMTP*) con una cuenta del dominio, para que los mensajes del formulario no caigan en spam. Revise destinatario y remitente en {{dónde}}.
3. **Analítica:** {{opciones; usar solo una vía}}.
4. **Search Console:** el sitemap es `https://{{dominio}}/wp-sitemap.xml`. {{Redirecciones de los sitemaps antiguos.}} Vuelva a enviarlo.
5. **Caché de página (recomendado):** active la del hosting. El sitio es compatible.
6. **Imágenes WebP:** el tema genera miniaturas WebP si el servidor lo soporta. Si importó antes de activar el tema: `wp media regenerate --yes`.

### 6. Comprobaciones

- {{URL}} muestra {{qué}}.
- Envíe el formulario de {{URL}} y compruebe que llega el correo.
- El código fuente de cualquier página tiene `<meta name='robots' content='index, follow…'>` y no `noindex`.
- {{Redirecciones de las URL antiguas: `curl -I` de dos o tres.}}

## Qué administra el cliente

| Dónde | Qué |
|---|---|
| **Páginas** | Cada página se arma con las **Secciones** del editor (botón **+**): {{lista de bloques}}. Abajo del editor está el SEO. |
| **{{Tipo de contenido}}** | {{Qué es y dónde se muestra.}} |
| **Ajustes del tema** | Teléfono, correos (incluido el destino del formulario), logo, textos del footer y datos de la empresa para SEO. |
| **Apariencia → Menús** | {{Ubicaciones de menú.}} |
| **Entradas** | {{Si hay blog.}} |

Los cambios de **diseño** o de **estructura** de una sección requieren desarrollo; los de texto, imágenes, orden y contenido, no.

## Notas técnicas

- **Carbon Fields** va incluido en el tema (`inc/vendor/carbon-fields`). No instale el plugin aparte. `SCRIPT_DEBUG` debe quedar desactivado: el tema solo incluye los archivos minificados.
- **No borre la carpeta `seed/`** si piensa volver a importar. Una vez importado, el sitio no la necesita.
- **SEO:** el tema imprime title, meta description, canonical, Open Graph y datos estructurados. Si se activa **Yoast SEO** o **Rank Math**, el tema se aparta y deja que el plugin los imprima.
- **SVG:** el tema permite subir SVG solo a administradores.
- {{Notas del formulario (nombres de campo de CF7, antispam), de idiomas/países, del servidor.}}
