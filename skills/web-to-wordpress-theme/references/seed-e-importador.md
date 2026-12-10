# 5. Contenido semilla (seed) e importador

El cliente recibe un WordPress **con el contenido ya cargado**, igual al sitio fuente. Eso lo hace el
importador del tema a partir de `seed/content.json` + `seed/media/`. Es la pieza que convierte "una
plantilla" en "un sitio listo".

## Por qué un importador propio y no un XML de WordPress

El contenido de los bloques guarda **IDs de imágenes**, y esos IDs cambian entre instalaciones. Una
exportación/importación XML o una copia de la base de datos trae los registros de los medios pero no los
archivos (o los trae con otros IDs): el resultado son imágenes rotas y bloques apuntando a nada. El
importador del tema sube los archivos, obtiene los IDs nuevos y escribe los bloques con ellos.
**Regla para el cliente: el contenido se carga solo con el importador del tema.**

## Formato de `seed/content.json`

```jsonc
{
  "settings": {                       // opciones de WordPress
    "blogname": "Acme", "blogdescription": "Lema", "timezone_string": "America/Bogota",
    "date_format": "j \\d\\e F \\d\\e Y", "permalink_structure": "/%postname%/",
    "front_page": "home",             // clave de una página
    "posts_page": "blog"              // clave de la página de entradas (opcional)
  },
  "media": { "hero.jpg": "Texto alternativo", "logo.svg": "Logo de Acme" },   // archivo → alt
  "options": { "phone": "…", "logo": "media:logo.svg" },                       // Ajustes del tema (sin prefijo)
  "categories": { "noticias": "Noticias" },
  "types": {                          // contenido de cada CPT
    "service": [ { "key": "aereo", "title": "Aéreo", "order": 1, "meta": { "summary": "…", "image": "media:aereo.jpg", "page": ["post:page:servicios"] } } ]
  },
  "posts": [ { "key": "nota-1", "title": "…", "date": "2025-01-15", "categories": ["noticias"], "image": "media:x.jpg", "excerpt": "…", "content": "<p>…</p>" } ],
  "pages": [ { "key": "home", "slug": "inicio", "title": "Inicio", "parent": null,
               "seo": { "title": "…", "desc": "…", "image": "media:hero.jpg" },
               "blocks": [ { "type": "hero", "data": { "title": "…", "image": "media:hero.jpg" } } ] } ],
  "menus": { "primary": [ { "page": "servicios", "children": [ { "page": "aereo" } ] }, { "label": "Blog", "url": "/blog/" } ],
             "footer": [ … ] }
}
```

### Referencias (el seed nunca lleva IDs)

| Escribe en el JSON | El importador lo convierte en |
|---|---|
| `"media:logo.svg"` | ID del adjunto subido desde `seed/media/logo.svg` |
| `["media:a.jpg","media:b.jpg"]` | lista de IDs (galería); los que faltan se descartan con aviso |
| `["post:page:contacto"]` | `association` hacia la página con clave `contacto` |
| `["post:service:aereo"]` | `association` hacia el elemento `aereo` del tipo `service` |
| `["term:category:noticias"]` | `association` hacia esa categoría |
| lista de objetos en un campo `complex` | filas con el tipo de grupo `_` que exige Carbon |
| nombre de campo sin prefijo (`phone`) | `<prefijo>_phone` |
| tipo `service` / bloque `hero` | `<prefijo>_service` / `carbon-fields/<prefijo>-hero` |

Las claves (`key`) son únicas por tipo y estables: son lo que permite **actualizar sin duplicar**.

## Cómo funciona el importador (`inc/importer.php`)

Orden de pasos (cada uno es un método; añada los suyos si el proyecto lo pide):

1. **Ajustes**: nombre, lema, zona horaria, formato de fecha, enlaces permanentes `/%postname%/`,
   comentarios cerrados; borra la entrada y página de ejemplo de WordPress si nadie las tocó.
2. **Medios**: sube cada archivo de `seed/media/` con `media_handle_sideload`, marca el adjunto con
   `_<prefijo>_seed = media:<archivo>`, guarda el texto alternativo. Si el registro existe pero su archivo
   no (contenido traído por otra vía), **restaura el archivo bajo el mismo ID** y regenera los tamaños.
3. **Ajustes del tema**: `carbon_set_theme_option()`.
4. **Categorías** del blog.
5. **Páginas vacías** (con jerarquía): así todo lo demás puede apuntar a ellas.
6. **Tipos de contenido**: crea los posts y, después, guarda sus campos (pueden apuntar a páginas y a otros elementos).
7. **Entradas** con categoría, fecha e imagen destacada.
8. **Secciones de cada página**: serializa los bloques (`serialize_block` con `attrs.data`) y guarda el SEO.
9. **Menús**: los recrea y los asigna a sus ubicaciones.
10. **Lectura**: portada y página de entradas.
11. `delete_option( 'rewrite_rules' )`: las reglas de URL se regeneran en la próxima carga (si no, las páginas
    internas dan 404 justo después de importar).

Propiedades que no se negocian:

- **Idempotente**: cada elemento se busca por `_<prefijo>_seed` (meta con la clave) y se actualiza; nunca se
  duplica. Repetir la importación sobrescribe los cambios manuales sobre lo importado (decírselo al cliente).
- **`--force`** borra primero todo lo marcado con `_<prefijo>_seed` (posts, medios, menús) y vuelve a crear.
- **`wp_slash()`** al insertar contenido con bloques: el JSON de los atributos lleva barras que WordPress
  elimina si no se escapan. Sin esto los bloques llegan corruptos.
- Falla con mensaje claro si no está Carbon Fields o falta el seed (`RuntimeException`).
- `set_time_limit( 600 )`: la subida de medios tarda en hostings lentos.
- Tolerante: un medio o referencia que falta es un **aviso en el registro**, no una excepción.

### Dos entradas

- **WP-CLI**: `wp <prefijo> seed` / `wp <prefijo> seed --force` (`inc/cli.php`).
- **Admin**: *Herramientas → Importar contenido* (`inc/admin-import.php`): para hostings sin SSH. Solo
  administradores, con nonce, muestra el registro al terminar.

### Ganchos para módulos opcionales

`<prefijo>_seed_data` (filtro sobre todo el JSON) · `<prefijo>_import_start` · `<prefijo>_seed_item`
(`$id, $tipo, $definición`) · `<prefijo>_seed_menu` (`$ubicación, $idioma, $id`) · `<prefijo>_import_after`.
Los usa el módulo de idiomas; sirven para cualquier ajuste propio (crear un formulario de Contact Form 7,
asignar países…). `$importer->id( 'page:home' )` devuelve el ID de un contenido importado.

## Generar el seed

Escriba un **script de extracción** en el proyecto (en `tools/`), reejecutable: cuando el sitio fuente
cambia, se regenera el seed y se reimporta. Nada de editar `content.json` a mano salvo para retoques.

| Fuente | Enfoque |
|---|---|
| Datos en el código (TS/JS/JSON/Markdown) | Node o Python que importa/lee esos archivos y los reorganiza al formato del seed; copia las imágenes a `seed/media/` |
| HTML publicado | Descargar y recorrer con un parser (BeautifulSoup, cheerio); extraer por selector las secciones que el mapeo define |
| API REST de un WordPress o CMS existente | Descargar con reintentos y normalizar las referencias (ver abajo) |
| Pocas páginas | Transcribir a mano al JSON es válido; lo importante es que el resultado sea el mismo formato |

Esqueleto de un descargador (Python, sin dependencias):

```python
import json, os, time, urllib.parse, urllib.request

def fetch(url, binary=False, tries=4):
    last = 'respuesta vacía'
    for attempt in range(tries):               # reintentos: los hostings compartidos cortan conexiones
        try:
            with urllib.request.urlopen(urllib.request.Request(url, headers={'User-Agent': 'seed-extractor/1.0'}), timeout=60) as res:
                body = res.read()
            if body:
                return body if binary else json.loads(body.decode('utf-8'))
        except Exception as error:
            last = error
        time.sleep(2 + attempt * 2)
    raise RuntimeError(f'No se pudo descargar {url}: {last}')

class Media:
    """Registra cada imagen usada: nombre de archivo → alt. Devuelve la referencia 'media:<archivo>'."""
    def __init__(self): self.files = {}
    def ref(self, asset):
        if not isinstance(asset, dict) or not asset.get('url'): return None
        name = os.path.basename(urllib.parse.urlparse(asset['url']).path)
        self.files.setdefault(name, {'url': asset['url'], 'alt': asset.get('alt') or ''})
        return f'media:{name}'
```

Normalice al extraer: imágenes → `media:<archivo>`, referencias entre contenidos → `post:<tipo>:<clave>`
(los IDs de origen se traducen a claves), URL absolutas internas → rutas relativas (`/contacto/`).
Al terminar descargue los archivos a `seed/media/` solo si no existen (reejecución barata) y escriba el JSON
con `ensure_ascii=False`.

**Licencias**: use solo el contenido y los medios del propio cliente. No incluya datos de otros proyectos
en el seed ni en la skill.

## Si el sitio es multi-idioma o multi-país

Se amplía el mismo formato (campos `lang`, `group`, menús `primary@en`, `country`…): ver
[multi-idioma-polylang.md](multi-idioma-polylang.md) y [multi-pais.md](multi-pais.md).

## Comprobación

1. WordPress limpio + tema activo → `wp <prefijo> seed` → sin avisos en el registro.
2. Repetir sin `--force` → mismo número de elementos (idempotencia).
3. `--force` → todo se recrea y las imágenes cargan.
4. Comparar cada página con el original lado a lado ([verificacion.md](verificacion.md)).
