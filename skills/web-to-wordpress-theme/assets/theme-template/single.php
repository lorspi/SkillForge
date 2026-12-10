<?php
/**
 * Entrada del blog.
 */
defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main">
		<article class="wrap prose">
			<h1><?php the_title(); ?></h1>
			<p class="meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
			<?php echo __pfx___img( get_post_thumbnail_id(), array( 'size' => 'large', 'loading' => 'eager' ) ); // phpcs:ignore ?>
			<?php the_content(); ?>
		</article>
	</main>
	<?php
endwhile;
get_footer();
