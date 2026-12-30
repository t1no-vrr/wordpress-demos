<?php
get_header();
$list  = st_kitchens();
$first = array_shift( $list );
?>
<section class="hero">
	<div class="hero-text">
		<h1><?php echo esc_html( tl_t( 'Кухня під вашу стіну, а не стіна під кухню', 'A kitchen made for your wall, not the other way round' ) ); ?></h1>
		<div>
			<p><?php echo esc_html( tl_t( 'Міряємо, малюємо, робимо й ставимо самі. Від заміру до першої вечері приблизно місяць.', 'We measure, draw, build and install ourselves. From measuring to the first dinner takes about a month.' ) ); ?></p>
			<a class="button" href="#price"><?php echo esc_html( tl_t( 'Дізнатися ціну', 'Get a price' ) ); ?></a>
		</div>
	</div>
	<?php if ( $first ) : ?>
	<figure>
		<a href="<?php echo esc_url( get_permalink( $first ) ); ?>"><?php echo get_the_post_thumbnail( $first, 'full', array( 'alt' => get_the_title( $first ), 'sizes' => '100vw', 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?></a>
		<figcaption><?php st_facts_list( $first->ID ); ?></figcaption>
	</figure>
	<?php endif; ?>
</section>
<section class="part">
	<h2><?php echo esc_html( tl_t( 'Кухні, які ми вже поставили', 'Kitchens we have installed' ) ); ?></h2>
	<?php st_gallery( array_slice( $list, 0, 4 ) ); ?>
	<p class="more"><a href="<?php echo esc_url( home_url( '/kukhni/' ) ); ?>"><?php echo esc_html( tl_t( 'Усі кухні', 'All kitchens' ) ); ?></a></p>
</section>
<section class="price" id="price">
	<div class="price-in">
		<h2><?php echo esc_html( tl_t( 'Скільки коштуватиме ваша', 'What yours would cost' ) ); ?></h2>
		<?php kw_quiz(); ?>
	</div>
</section>
<section class="part text">
	<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
</section>
<?php get_footer();
