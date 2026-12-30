<?php get_header(); ?>
<article class="page-body">
<?php if ( is_404() ) : ?>
	<h1><?php echo esc_html( tl_t( 'There is no such page', 'Esta página no existe' ) ); ?></h1>
	<p><a href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html( tl_t( 'See what we do', 'Vea qué hacemos' ) ); ?></a></p>
<?php else : while ( have_posts() ) : the_post(); ?>
	<?php if ( ! is_front_page() ) : ?><h1><?php the_title(); ?></h1><?php endif; ?>
	<?php the_content(); ?>
<?php endwhile; endif; ?>
</article>
<?php get_footer();
