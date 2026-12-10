<?php
/**
 * Render de los bloques. Cada función devuelve el marcado de la sección equivalente del sitio
 * original, con sus mismas clases y atributos, para que su CSS y su JS se apliquen sin cambios.
 *
 * $f = datos del bloque (nombres de campo SIN prefijo). $pid = página que se dibuja.
 * Regla de seguridad: escapar todo lo que sale (esc_html, esc_attr, esc_url) y pasar el texto
 * enriquecido por __pfx___rich().
 */

defined( 'ABSPATH' ) || exit;

function __pfx___render_hero( $f, $pid ) {
	$dark = 'dark' === __pfx___f( $f, 'variant', 'light' );
	ob_start();
	?>
	<section class="hero<?php echo $dark ? ' hero--dark' : ''; ?> wrap" aria-labelledby="hero-title">
		<div class="hero__text">
			<?php if ( $eyebrow = __pfx___f( $f, 'eyebrow' ) ) : ?><p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p><?php endif; ?>
			<h1 id="hero-title" class="hero__title"><?php echo esc_html( __pfx___f( $f, 'title', get_the_title( $pid ) ) ); ?></h1>
			<?php if ( $text = __pfx___f( $f, 'text' ) ) : ?><p class="hero__lead"><?php echo esc_html( $text ); ?></p><?php endif; ?>
			<div class="hero__actions">
				<?php echo __pfx___button( __pfx___f( $f, 'primary_label' ), __pfx___url( __pfx___f( $f, 'primary_href' ) ) ); // phpcs:ignore ?>
				<?php echo __pfx___button( __pfx___f( $f, 'secondary_label' ), __pfx___url( __pfx___f( $f, 'secondary_href' ) ), 'line' ); // phpcs:ignore ?>
			</div>
		</div>
		<?php if ( $image = (int) __pfx___f( $f, 'image', 0 ) ) : ?>
			<div class="hero__media"><?php echo __pfx___img( $image, array( 'size' => 'large', 'loading' => 'eager', 'sizes' => '(max-width: 767px) 100vw, 50vw' ) ); // phpcs:ignore ?></div>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}

function __pfx___render_text( $f, $pid ) {
	ob_start();
	?>
	<section class="section wrap prose">
		<?php if ( $title = __pfx___f( $f, 'title' ) ) : ?><h2><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		<?php echo __pfx___rich( __pfx___f( $f, 'body' ) ); // phpcs:ignore ?>
	</section>
	<?php
	return ob_get_clean();
}

function __pfx___render_features( $f, $pid ) {
	$items = (array) __pfx___f( $f, 'items', array() );
	$title = __pfx___f( $f, 'title' );
	$id    = __pfx___id( $title ?: 'features' );
	ob_start();
	?>
	<section class="section features wrap" aria-labelledby="<?php echo esc_attr( $id ); ?>">
		<?php if ( $eyebrow = __pfx___f( $f, 'eyebrow' ) ) : ?><p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p><?php endif; ?>
		<?php if ( $title ) : ?><h2 id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		<ul class="features__grid">
			<?php foreach ( $items as $item ) : ?>
				<li class="feature">
					<?php echo __pfx___img( $item['image'] ?? 0, array( 'size' => 'medium', 'sizes' => '(max-width: 767px) 100vw, 33vw' ) ); // phpcs:ignore ?>
					<h3><?php echo esc_html( $item['title'] ?? '' ); ?></h3>
					<p><?php echo esc_html( $item['text'] ?? '' ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
	return ob_get_clean();
}

/** Lista de un tipo de contenido propio (Servicios). Copie esta función para cada colección. */
function __pfx___render_services( $f, $pid ) {
	$title = __pfx___f( $f, 'title' );
	$id    = __pfx___id( $title ?: 'services' );
	ob_start();
	?>
	<section class="section services wrap" aria-labelledby="<?php echo esc_attr( $id ); ?>">
		<?php if ( $title ) : ?><h2 id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		<?php if ( $intro = __pfx___f( $f, 'intro' ) ) : ?><p class="section__intro"><?php echo esc_html( $intro ); ?></p><?php endif; ?>
		<ul class="services__list">
			<?php foreach ( __pfx___items( '__pfx___service' ) as $service ) : ?>
				<?php $url = __pfx___assoc_url( __pfx___meta( $service->ID, '__pfx___page' ) ); ?>
				<li class="service">
					<?php echo __pfx___img( __pfx___meta( $service->ID, '__pfx___image', 0 ), array( 'size' => 'medium_large' ) ); // phpcs:ignore ?>
					<h3><?php echo $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $service ) ) . '</a>' : esc_html( get_the_title( $service ) ); // phpcs:ignore ?></h3>
					<p><?php echo esc_html( __pfx___meta( $service->ID, '__pfx___summary' ) ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
	return ob_get_clean();
}

function __pfx___render_cta( $f, $pid ) {
	$variant = __pfx___f( $f, 'variant', 'dark' );
	ob_start();
	?>
	<section class="cta cta--<?php echo esc_attr( $variant ); ?>">
		<div class="cta__inner wrap">
			<h2><?php echo esc_html( __pfx___f( $f, 'title' ) ); ?></h2>
			<?php if ( $text = __pfx___f( $f, 'text' ) ) : ?><p><?php echo esc_html( $text ); ?></p><?php endif; ?>
			<div class="cta__actions">
				<?php echo __pfx___button( __pfx___f( $f, 'primary_label' ), __pfx___url( __pfx___f( $f, 'primary_href' ) ) ); // phpcs:ignore ?>
				<?php echo __pfx___button( __pfx___f( $f, 'secondary_label' ), __pfx___url( __pfx___f( $f, 'secondary_href' ) ), 'line' ); // phpcs:ignore ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

function __pfx___render_contact( $f, $pid ) {
	ob_start();
	?>
	<section class="section contact wrap" id="contacto">
		<?php if ( $title = __pfx___f( $f, 'title' ) ) : ?><h2><?php echo esc_html( $title ); ?></h2><?php endif; ?>
		<?php if ( $text = __pfx___f( $f, 'text' ) ) : ?><p class="section__intro"><?php echo esc_html( $text ); ?></p><?php endif; ?>
		<?php echo __pfx___contact_form(); // phpcs:ignore ?>
	</section>
	<?php
	return ob_get_clean();
}
