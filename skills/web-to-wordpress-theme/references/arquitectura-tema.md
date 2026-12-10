# 2. Arquitectura del tema

El tema se parte de `assets/theme-template/` de esta skill. Estructura final:

```text
wp-theme/<slug>/
├── style.css                 Cabecera del tema (nombre, versión, text domain)
├── theme.json                Paleta, tipografía y layout del editor
├── functions.php             Constantes y require de cada módulo
├── header.php  footer.php  page.php  single.php  index.php  404.php
├── assets/
│   ├── css/theme.css         CSS del diseño (copiado o generado desde el proyecto fuente)
│   ├── css/editor.css        Ajustes del editor
│   ├── js/theme.js           Comportamiento en JS plano (sin compilar)
│   ├── fonts/  img/  favicon/
├── inc/
│   ├── helpers.php           opt(), meta(), f(), img(), button(), url(), rich()…
│   ├── carbon.php            Autoloader de Carbon Fields incluido en el tema
│   ├── content-types.php     Tipos de contenido propios (CPT) y su listado en admin
│   ├── fields.php            Ajustes del tema, campos de cada CPT, SEO por página
│   ├── blocks.php            Definición y campos de cada bloque
│   ├── blocks-render.php     HTML de cada bloque
│   ├── setup.php             Soportes, assets, favicon, reglas del editor
│   ├── seo.php               Title, meta, canonical, OG, JSON-LD, noindex fuera de producción
│   ├── contact.php           Formulario de contacto
│   ├── redirects.php         301 desde las URL del sitio anterior
│   ├── importer.php          Importador del seed        (solo admin y WP-CLI)
│   ├── cli.php               wp <prefijo> seed
│   ├── admin-import.php      Herramientas → Importar contenido
│   └── vendor/carbon-fields/ Librería (no se escribe a mano)
├── seed/content.json  seed/media/
└── languages/                Traducciones de los textos fijos (.po/.mo)
```

## Instalar la plantilla

1. Copie `assets/theme-template/` a `wp-theme/<slug>/` en el proyecto.
2. Sustituya los tokens (distinguen mayúsculas) en **todos** los archivos de texto del tema:

   | Token | Ejemplo | Uso |
   |---|---|---|
   | `__pfx__` | `acme` | funciones, claves, tipos de contenido, campos |
   | `__PFX__` | `ACME` | constantes (`ACME_DIR`) |
   | `__Pfx__` | `Acme` | clases (`Acme_Importer`) |
   | `__THEME_SLUG__` | `acme-site` | text domain y carpeta del tema |
   | `__THEME_NAME__` | `Acme Site` | nombre visible |
   | `__SITE_DOMAIN__` | `acme.example` | URI del tema |
   | `__AUTHOR__` | el autor | cabecera del tema |

   Con Git Bash o WSL:

   ```bash
   cd wp-theme/<slug>
   find . -type f \( -name '*.php' -o -name '*.css' -o -name '*.json' -o -name '*.py' \) -print0 \
     | xargs -0 sed -i 's/__pfx__/acme/g;s/__PFX__/ACME/g;s/__Pfx__/Acme/g;s/__THEME_SLUG__/acme-site/g;s/__THEME_NAME__/Acme Site/g;s/__SITE_DOMAIN__/acme.example/g;s/__AUTHOR__/Autor/g'
   ```

   (En PowerShell: `Get-ChildItem -Recurse -Include *.php,*.css,*.json | ForEach-Object { (Get-Content $_ -Raw) -replace '__pfx__','acme' ... | Set-Content $_ -NoNewline }`, o un script de Node.) Verifique después con `grep -rn "__pfx__\|__PFX__\|__THEME"` que no quedó ningún token.
3. Si el tema renombra la carpeta, mantenga el **slug** igual al text domain.
4. Copie también `assets/tools/package.py` a `tools/` del proyecto y ajuste `THEME_SLUG`.

## Carbon Fields incluido en el tema

La skill no lo trae (pesa unos 4 MB). Se obtiene una vez:

```bash
mkdir /tmp/cf && cd /tmp/cf
composer require htmlburger/carbon-fields:^3.6      # o descargue el release de github.com/htmlburger/carbon-fields
# copiar al tema (conservar licencia):
cp -r vendor/htmlburger/carbon-fields <proyecto>/wp-theme/<slug>/inc/vendor/carbon-fields
```

Debe quedar `inc/vendor/carbon-fields/{core,build,assets,templates,languages,config.php,license.txt}`.
Se incluye en el tema (GPL-2.0) para **no pedir Composer ni un plugin** al hosting del cliente. Reglas:

- `inc/carbon.php` registra el autoloader y arranca Carbon en `after_setup_theme`. No cargue `config.php`
  a mano antes de `boot()`: Carbon lo tomaría por una versión duplicada y no arrancaría.
- Defina `Carbon_Fields\URL` explícitamente (ya lo hace `carbon.php`): si la carpeta del tema es un enlace
  simbólico o *junction* (WordPress local), Carbon no puede deducir su URL y los campos salen sin estilos.
- Solo viaja el build minificado: **`SCRIPT_DEBUG` debe quedar desactivado**.
- Probar cambios de campos con `WP_DEBUG` activado: es la única forma de ver los errores de Carbon.
- Un solo Carbon por sitio. Si otro plugin ya lo trae, el que cargue primero gana: avise al cliente.

## Plantillas PHP

- `page.php`: `the_content()` imprime la pila de bloques. Una página sin bloques cae a título + texto.
- `header.php` y `footer.php`: **replican el marcado del header y footer del sitio fuente** con sus mismas
  clases. Los textos salen de Ajustes del tema (`__pfx___opt()`), los menús de `wp_nav_menu` o de
  `__pfx___menu_tree()` si el diseño necesita submenús con marcado propio.
- `single.php` e `index.php`: entradas del blog (si el sitio tiene).
- Si el sitio tiene fichas de un CPT con URL pública (productos…), añada `single-<tipo>.php` y registre el
  tipo con `public => true` (ver [contenido-y-campos.md](contenido-y-campos.md)).

## `theme.json` y estilos del editor

`theme.json` desactiva la paleta, los gradientes y los tamaños personalizados de WordPress y declara solo la
paleta de la marca: el editor no puede salirse del diseño. `add_editor_style()` carga `theme.css` dentro del
editor para que la vista previa de cada bloque se vea como en el sitio.

## `setup.php` (lo que hace y por qué)

- Soportes: `title-tag`, imágenes destacadas, HTML5, estilos del editor. Sin patrones remotos.
- Assets con versión por `filemtime`: un archivo nuevo rompe la caché sin tocar nada.
- Quita el CSS de bloques del núcleo en el front (las páginas son solo bloques del tema).
- `defer` en el JS; precarga de la fuente principal (suele ser el LCP).
- Miniaturas WebP si el servidor lo soporta.
- Favicon incluido; el "Icono del sitio" de WordPress tiene prioridad.
- Páginas: **solo** los bloques del tema (`allowed_block_types_all`). Entradas: bloques de texto básicos.
- Comentarios desactivados, cabecera limpia (emoji, generator, rsd).
