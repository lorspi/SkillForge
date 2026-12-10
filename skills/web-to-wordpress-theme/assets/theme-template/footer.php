<?php
/**
 * Pie: texto, menú del pie y datos de contacto de Ajustes. Cámbielo por el footer real del diseño.
 */
defined( 'ABSPATH' ) || exit;

$__pfx___email = __pfx___email();
?>
<footer class="footer">
	<div class="footer__inner wrap">
		<p class="footer__brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		<?php
		wp_nav_menu( array(
			'theme_location' => 'footer',
			'container'      => false,
			'menu_class'     => 'footer__list',
			'fallback_cb'    => false,
			'depth'          => 1,
		) );
		?>
		<?php if ( $__pfx___email ) : ?>
			<p><a href="mailto:<?php echo esc_attr( $__pfx___email ); ?>"><?php echo esc_html( $__pfx___email ); ?></a></p>
		<?php endif; ?>
		<p class="footer__legal">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
