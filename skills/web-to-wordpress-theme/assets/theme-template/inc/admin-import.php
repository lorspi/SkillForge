<?php
/**
 * Herramientas → Importar contenido: la misma importación que `wp __pfx__ seed`, para hostings sin
 * SSH. Solo administradores; protegido con nonce; muestra el registro al terminar.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_management_page( 'Importar contenido', 'Importar contenido', 'manage_options', '__pfx__-import', '__pfx___import_page' );
} );

function __pfx___import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tiene permisos para esta página.', '__THEME_SLUG__' ) );
	}
	$result = null;
	if ( isset( $_POST['__pfx___import'] ) && check_admin_referer( '__pfx___import' ) ) {
		$importer = new __Pfx___Importer();
		try {
			$importer->run( ! empty( $_POST['force'] ) );
			$result = array( 'ok' => true, 'log' => $importer->get_log() );
		} catch ( RuntimeException $e ) {
			$result = array( 'ok' => false, 'log' => array_merge( $importer->get_log(), array( $e->getMessage() ) ) );
		}
	}
	$imported = get_posts( array( 'post_type' => 'page', 'meta_key' => '_' . '__pfx___seed', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	?>
	<div class="wrap">
		<h1>Importar contenido</h1>
		<?php if ( $result ) : ?>
			<div class="notice <?php echo $result['ok'] ? 'notice-success' : 'notice-error'; ?>">
				<p><strong><?php echo $result['ok'] ? 'Importación terminada.' : 'La importación no se completó.'; ?></strong></p>
				<pre style="white-space:pre-wrap"><?php echo esc_html( implode( "\n", $result['log'] ) ); ?></pre>
				<?php if ( $result['ok'] ) : ?>
					<p><a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">Ver el sitio</a></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<p>Carga en este WordPress el contenido original del sitio: ajustes, páginas armadas con las secciones del tema, contenido de cada tipo, entradas, imágenes y menús.</p>
		<p>Se puede ejecutar más de una vez: lo que ya importó se actualiza, no se duplica. <strong>Los cambios hechos a mano sobre el contenido importado se sobrescriben.</strong></p>
		<?php if ( $imported ) : ?>
			<p><em>Este sitio ya tiene contenido importado.</em></p>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( '__pfx___import' ); ?>
			<input type="hidden" name="__pfx___import" value="1">
			<p><label><input type="checkbox" name="force" value="1"> Borrar primero todo lo importado anteriormente y crearlo de nuevo</label></p>
			<p><button type="submit" class="button button-primary button-hero" onclick="this.disabled=true;this.textContent='Importando… (puede tardar unos minutos)';this.form.submit();">Importar contenido</button></p>
		</form>
	</div>
	<?php
}
