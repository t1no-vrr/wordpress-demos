<?php get_header(); ?>
<article class="wrap simple">
<?php if ( is_404() ) : ?>
	<h1><?php echo esc_html( tl_t( 'Такої сторінки немає', 'There is no such page' ) ); ?></h1>
	<p><a class="button" href="<?php echo esc_url( home_url( '/tekhnika/' ) ); ?>"><?php echo esc_html( tl_t( 'Перейти до техніки', 'Go to the machines' ) ); ?></a></p>
<?php else : while ( have_posts() ) : the_post(); ?>
	<h1><?php the_title(); ?></h1>
	<div class="page-in<?php echo is_page( 'pro-nas' ) ? ' alone' : ''; ?>">
		<div class="text"><?php the_content(); ?></div>
		<?php if ( is_page( 'optom' ) ) : ?>
			<div class="panel"><h2><?php echo esc_html( tl_t( 'Заявка на опт або лізинг', 'Trade or leasing request' ) ); ?></h2><?php sl_form( 'trade' ); ?></div>
		<?php elseif ( is_page( 'kontakty' ) ) : ?>
			<div class="panel"><h2><?php echo esc_html( tl_t( 'Замовити дзвінок', 'Request a call' ) ); ?></h2><?php sl_form( 'call', tl_t( 'Сторінка контактів', 'Contacts page' ) ); ?></div>
		<?php endif; ?>
	</div>
<?php endwhile; endif; ?>
</article>
<?php get_footer();
