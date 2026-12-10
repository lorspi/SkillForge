<?php
/**
 * Las páginas son una pila de bloques de sección que el editor reordena libremente.
 */
defined( 'ABSPATH' ) || exit;

get_header();
echo '<main id="main">';
while ( have_posts() ) :
	the_post();
	if ( has_blocks() ) {
		the_content();
	} else {
		// Página sin secciones todavía: título y texto normal.
		echo '<div class="wrap prose"><h1>' . esc_html( get_the_title() ) . '</h1>';
		the_content();
		echo '</div>';
	}
endwhile;
echo '</main>';
get_footer();
