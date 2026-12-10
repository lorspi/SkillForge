# 8. Formulario de contacto

Hay dos variantes. Elija **según lo que el cliente ya use y pueda mantener**; si no hay preferencia,
la variante A (sin dependencias).

| | A. Sin plugin (plantilla) | B. Contact Form 7 |
|---|---|---|
| Dependencias | ninguna | plugin gratuito |
| Quién edita campos y correo | un desarrollador (PHP) | el cliente, en wp-admin |
| Destino del correo | campo "El formulario envía a" de Ajustes | pantalla del formulario en CF7 |
| Antispam | trampa + tiempo mínimo + límite por IP | trampa (filtro `wpcf7_spam`) + lo de CF7 |
| Caché de página | compatible (sin nonce) | compatible (REST) |

En ambas, el correo sale con `wp_mail()`: **recomiende un plugin SMTP gratuito** (p. ej. WP Mail SMTP) con una
cuenta del dominio, o los mensajes caerán en spam. Pruébelo con Mailpit en local.

## A. Sin plugin (`inc/contact.php` + `theme.js`)

Dos entradas, un solo manejador `__pfx___contact_handle()`:

- `POST /wp-json/<prefijo>/v1/contact`: lo usa el JS (`fetch`) y responde `{ ok, code, message }`.
- `POST /wp-admin/admin-post.php?action=<prefijo>_contact`: **respaldo sin JS**; redirige a la página con
  `?enviado=ok|error#contact-form`.

Antispam, de más barato a más caro:

1. **Campo trampa** `website` oculto: si llega con texto, finge éxito y no envía.
2. **Tiempo mínimo**: el JS pone `Date.now()` en `t` al cargar; si el envío llega en menos de 3 s, finge éxito.
3. **Límite por IP**: un mensaje cada 30 s (`transient` con `md5( IP )`).
4. Opcional: Cloudflare Turnstile (server-side `siteverify`) si hay spam real.

Por qué **no hay nonce**: el nonce de WordPress caduca (12 a 24 h) y queda congelado en la página si esta
está en caché; los visitantes verían "la sesión expiró". Si el hosting no usa caché de página, puede añadir
`wp_nonce_field()` y `wp_verify_nonce()` sin problema; si la usa, excluya la página del formulario.

Adaptar al diseño: copie los campos, etiquetas y clases del formulario del sitio fuente en
`__pfx___contact_form()`; mantenga los nombres de campo en el manejador (`sanitize_*` de cada uno). Mensajes
de error: los textos viajan en atributos `data-msg-*` del `<form>` para que el JS los muestre en el idioma
de la página sin traducirlos dos veces. Valide en el servidor siempre (el JS es comodidad).

## B. Contact Form 7

El tema dibuja el formulario con el diseño del sitio y el JS lo envía a la API REST de CF7
(`/wp-json/contact-form-7/v1/contact-forms/{id}/feedback`). CF7 valida, envía el correo y guarda destinatario
y mensajes.

```php
// Nombres de campo que debe tener el formulario de CF7 (el importador lo crea así):
const ACME_CF7_FIELDS = array( 'name' => 'your-name', 'email' => 'your-email', 'subject' => 'your-subject',
	'message' => 'your-message', 'consent' => 'privacy-consent', 'honeypot' => 'your-website' );

// El JS y CSS de CF7 sobran: el formulario lo maneja theme.js.
add_filter( 'wpcf7_load_js', '__return_false' );
add_filter( 'wpcf7_load_css', '__return_false' );

// Trampa: si llega con texto, CF7 lo marca como spam.
add_filter( 'wpcf7_spam', function ( $spam ) {
	if ( $spam ) { return $spam; }
	$trap = isset( $_POST['your-website'] ) ? trim( (string) wp_unslash( $_POST['your-website'] ) ) : ''; // phpcs:ignore
	return '' !== $trap;
} );
```

Plantilla del formulario de CF7 (la crea el importador con `wp_insert_post` de tipo `wpcf7_contact_form`,
meta `_form`, `_mail`, `_messages`, `_locale`):

```text
[text* your-name] [email* your-email] [text your-subject] [textarea* your-message]
[acceptance privacy-consent] [text your-website]
```

- **Importador**: crea el formulario (`_<prefijo>_seed`), lo asigna donde se use (ajuste global o por país) y
  fija el destinatario desde el seed (`options.form_to`). Active CF7 **antes** de importar y avise si no está.
- **Versión y PHP**: desde CF7 6.2 se exige PHP 8.3. Con PHP 7.4–8.2 instale la **6.1.x** (wordpress.org →
  Desarrollo → Versiones anteriores).
- No active reCAPTCHA/Turnstile de CF7: el formulario del tema no pinta esos widgets y los envíos fallarían.
- Si el cliente edita la plantilla del formulario en CF7, que conserve los nombres de campo de arriba.
- Respuesta de la API: `status` (`mail_sent`, `validation_failed`, `spam`, `mail_failed`) e `invalid_fields`;
  mapee cada estado a un mensaje en el idioma de la página.

## Otros formularios

Newsletter, lista de espera, cotizador: no los resuelva con `wp_mail()`. Para captación de contactos use el
servicio de email marketing del cliente (en este repositorio, la skill `brevo-email-marketing` describe el
patrón con doble confirmación) y deje el formulario del tema apuntando a ese endpoint.
