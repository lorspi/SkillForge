<?php
/**
 * Formulario de contacto sin plugin. Dos entradas comparten un mismo manejador:
 *  - POST /wp-json/__pfx__/v1/contact   (el JS del formulario, assets/js/theme.js)
 *  - POST /wp-admin/admin-post.php      (respaldo sin JS: redirige con ?enviado=ok|error)
 *
 * Antispam: campo trampa "website", tiempo mínimo desde que se cargó la página (lo fija el JS) y
 * un mensaje por IP cada 30 segundos. No usa nonce a propósito: así la página puede estar en
 * caché de página. Si el hosting no usa caché, puede añadir un nonce (ver references/formulario-contacto.md).
 * Envío: wp_mail() al correo "El formulario envía a" de Ajustes. En producción conviene un plugin
 * SMTP gratuito (p. ej. WP Mail SMTP) para que no caiga en spam.
 */

defined( 'ABSPATH' ) || exit;

/** @return true|WP_Error */
function __pfx___contact_handle( array $in ) {
	if ( ! empty( $in['website'] ) ) {
		return true; // bot: simula éxito
	}
	$started = isset( $in['t'] ) ? (int) $in['t'] : 0; // milisegundos, lo fija el JS
	if ( $started && ( time() - (int) floor( $started / 1000 ) ) < 3 ) {
		return true; // demasiado rápido para una persona
	}

	$data = array(
		'name'    => sanitize_text_field( $in['name'] ?? '' ),
		'email'   => sanitize_email( $in['email'] ?? '' ),
		'phone'   => sanitize_text_field( $in['phone'] ?? '' ),
		'message' => sanitize_textarea_field( $in['message'] ?? '' ),
	);
	if ( ! $data['name'] || ! is_email( $data['email'] ) || ! $data['message'] ) {
		return new WP_Error( 'invalid', __( 'Revise nombre, correo y mensaje.', '__THEME_SLUG__' ) );
	}

	$ip  = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore
	$key = '__pfx___contact_' . md5( $ip );
	if ( get_transient( $key ) ) {
		return new WP_Error( 'rate', __( 'Ya recibimos un mensaje hace un momento. Espere unos segundos.', '__THEME_SLUG__' ) );
	}
	set_transient( $key, 1, 30 );

	$to      = sanitize_email( __pfx___opt( '__pfx___form_to' ) ) ?: __pfx___email();
	$subject = sprintf( 'Contacto web: %s', $data['name'] );
	$body    = implode( "\n", array(
		"Nombre: {$data['name']}",
		"Correo: {$data['email']}",
		"Teléfono: {$data['phone']}",
		'Página: ' . esc_url_raw( $in['back'] ?? home_url( '/' ) ),
		'',
		$data['message'],
	) );
	$headers = array( 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>' );

	if ( ! wp_mail( $to, $subject, $body, $headers ) ) {
		return new WP_Error( 'mail', __( 'No pudimos enviar el mensaje. Inténtelo de nuevo más tarde.', '__THEME_SLUG__' ) );
	}
	return true;
}

add_action( 'rest_api_init', function () {
	register_rest_route( '__pfx__/v1', '/contact', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // formulario público: protegido por trampa, tiempo mínimo y límite por IP
		'callback'            => function ( WP_REST_Request $req ) {
			$r = __pfx___contact_handle( $req->get_body_params() );
			if ( is_wp_error( $r ) ) {
				return new WP_REST_Response( array( 'ok' => false, 'code' => $r->get_error_code(), 'message' => $r->get_error_message() ), 'mail' === $r->get_error_code() ? 500 : 400 );
			}
			return array( 'ok' => true, 'code' => 'ok' );
		},
	) );
} );

$__pfx___contact_post = function () {
	$r    = __pfx___contact_handle( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification -- sin nonce a propósito (ver cabecera)
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['back'] ?? '' ) ), home_url( '/' ) ); // phpcs:ignore
	wp_safe_redirect( add_query_arg( 'enviado', is_wp_error( $r ) ? 'error' : 'ok', $back ) . '#contact-form' );
	exit;
};
add_action( 'admin_post___pfx___contact', $__pfx___contact_post );
add_action( 'admin_post_nopriv___pfx___contact', $__pfx___contact_post );

/** HTML del formulario. Mismas clases que el formulario del sitio original: ajústelas al diseño. */
function __pfx___contact_form() {
	$sent = isset( $_GET['enviado'] ) ? sanitize_key( wp_unslash( $_GET['enviado'] ) ) : ''; // phpcs:ignore
	ob_start();
	?>
	<form id="contact-form" class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate
		data-endpoint="<?php echo esc_url( rest_url( '__pfx__/v1/contact' ) ); ?>"
		data-msg-ok="<?php echo esc_attr__( 'Mensaje enviado. Gracias, le responderemos pronto.', '__THEME_SLUG__' ); ?>"
		data-msg-error="<?php echo esc_attr__( 'No pudimos enviar el mensaje. Inténtelo de nuevo.', '__THEME_SLUG__' ); ?>"
		data-msg-invalid="<?php echo esc_attr__( 'Revise nombre, correo y mensaje.', '__THEME_SLUG__' ); ?>"
		data-msg-sending="<?php echo esc_attr__( 'Enviando…', '__THEME_SLUG__' ); ?>">
		<input type="hidden" name="action" value="__pfx___contact">
		<input type="hidden" name="back" value="<?php echo esc_url( get_permalink() ); ?>">
		<input type="hidden" name="t" value="">
		<p class="form__status" role="status" aria-live="polite">
			<?php
			if ( 'ok' === $sent ) {
				esc_html_e( 'Mensaje enviado. Gracias, le responderemos pronto.', '__THEME_SLUG__' );
			} elseif ( 'error' === $sent ) {
				esc_html_e( 'No pudimos enviar el mensaje. Inténtelo de nuevo.', '__THEME_SLUG__' );
			}
			?>
		</p>
		<div class="field"><label for="f-name"><?php esc_html_e( 'Nombre', '__THEME_SLUG__' ); ?></label><input id="f-name" name="name" type="text" autocomplete="name" required></div>
		<div class="field"><label for="f-email"><?php esc_html_e( 'Correo', '__THEME_SLUG__' ); ?></label><input id="f-email" name="email" type="email" autocomplete="email" required></div>
		<div class="field"><label for="f-phone"><?php esc_html_e( 'Teléfono', '__THEME_SLUG__' ); ?></label><input id="f-phone" name="phone" type="tel" autocomplete="tel"></div>
		<div class="field"><label for="f-message"><?php esc_html_e( 'Mensaje', '__THEME_SLUG__' ); ?></label><textarea id="f-message" name="message" rows="5" required></textarea></div>
		<div class="field field--trap" aria-hidden="true" style="position:absolute;left:-9999px"><label>Website <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
		<button class="btn btn--solid" type="submit"><span class="btn__label"><?php esc_html_e( 'Enviar', '__THEME_SLUG__' ); ?></span></button>
	</form>
	<?php
	return ob_get_clean();
}
