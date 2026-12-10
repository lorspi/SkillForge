<?php
/**
 * WP-CLI: `wp __pfx__ seed [--force]` ejecuta el importador (inc/importer.php).
 */

defined( 'ABSPATH' ) || exit;

class __Pfx___Seed_Command {

	/**
	 * Importa el contenido guardado en seed/.
	 *
	 * [--force]
	 * : Borra primero todo lo importado anteriormente.
	 */
	public function seed( $args, $assoc ) {
		try {
			$summary = ( new __Pfx___Importer() )->run( ! empty( $assoc['force'] ) );
			WP_CLI::success( $summary );
		} catch ( RuntimeException $e ) {
			WP_CLI::error( $e->getMessage() );
		}
	}
}

WP_CLI::add_command( '__pfx__', '__Pfx___Seed_Command' );
