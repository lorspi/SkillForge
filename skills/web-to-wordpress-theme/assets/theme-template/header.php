<?php
/**
 * Cabecera: logo, menú principal y botón. Replica el marcado del sitio original para que su CSS
 * se aplique sin cambios. Cámbielo por el header real del diseño.
 */
defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Saltar al contenido', '__THEME_SLUG__' ); ?></a>

<header class="header">
	<div class="header__bar wrap">
		<a class="header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php echo __pfx___logo(); // phpcs:ignore ?>
		</a>
		<nav class="nav" aria-label="<?php esc_attr_e( 'Principal', '__THEME_SLUG__' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav__list',
				'fallback_cb'    => false,
				'depth'          => 2,
			) );
			?>
		</nav>
	</div>
</header>
