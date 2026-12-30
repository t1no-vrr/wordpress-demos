<?php get_header(); ?>
<article class="part first">
<?php if ( is_404() ) : ?>
	<h1><?php echo esc_html( tl_t( 'Такої сторінки немає', 'There is no such page' ) ); ?></h1>
	<p><a class="button" href="<?php echo esc_url( home_url( '/kukhni/' ) ); ?>"><?php echo esc_html( tl_t( 'Подивитися кухні', 'See the kitchens' ) ); ?></a></p>
<?php else : while ( have_posts() ) : the_post(); ?>
	<h1><?php the_title(); ?></h1>
	<div class="text"><?php the_content(); ?></div>
<?php endwhile; endif; ?>
</article>
<?php get_footer();
