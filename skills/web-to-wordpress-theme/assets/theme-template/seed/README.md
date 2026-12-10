# seed/

Contenido de origen que lee el importador (`inc/importer.php`).

- `content.json`: ajustes, contenido de cada tipo, entradas, páginas con sus secciones y menús. Las imágenes y los PDF se referencian por nombre de archivo (`"media:foto.jpg"`) y los demás contenidos por clave, nunca por ID.
- `media/`: los archivos originales (imágenes, PDF, logos). WordPress regenera las miniaturas al importar.

No borre esta carpeta en producción si va a volver a importar. Una vez importado, el sitio no la necesita.
