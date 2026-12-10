<?php
/**
 * Plantilla de respaldo y listado de entradas (blog).
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="wrap">
	<?php if ( have_posts() ) : ?>
		<ul class="post-list">
			<?php while ( have_posts() ) : the_post(); ?>
				<li class="post-list__item">
					<a href="<?php the_permalink(); ?>">
						<?php echo __pfx___img( get_post_thumbnail_id(), array( 'size' => 'medium_large' ) ); // phpcs:ignore ?>
						<h2><?php the_title(); ?></h2>
						<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28, '…' ) ); ?></p>
					</a>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'No hay contenido todavía.', '__THEME_SLUG__' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
