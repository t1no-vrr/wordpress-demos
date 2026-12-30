<?php
get_header();
while ( have_posts() ) :
	the_post();
	$id   = get_the_ID();
	$all  = wp_list_pluck( st_kitchens(), 'ID' );
	$next = $all[ ( array_search( $id, $all, true ) + 1 ) % count( $all ) ];
	?>
<article class="work">
	<h1><?php the_title(); ?></h1>
	<div class="work-main"><?php the_post_thumbnail( 'full', array( 'alt' => get_the_title(), 'sizes' => '100vw', 'fetchpriority' => 'high' ) ); ?></div>
	<div class="work-in">
		<div>
			<div class="text"><?php the_content(); ?></div>
			<?php st_facts_list( $id ); ?>
			<p><a class="button" href="<?php echo esc_url( home_url( '/#price' ) ); ?>"><?php echo esc_html( tl_t( 'Порахувати схожу', 'Price a similar one' ) ); ?></a></p>
		</div>
		<?php foreach ( kw_photos( $id ) as $photo ) : echo wp_get_attachment_image( $photo, 'full', false, array( 'alt' => get_the_title() . tl_t( ', ближче', ', closer view' ), 'sizes' => '(min-width:800px) 50vw, 100vw', 'loading' => 'lazy' ) ); endforeach; ?>
	</div>
	<p class="more"><?php echo esc_html( tl_t( 'Далі: ', 'Next: ' ) ); ?><a href="<?php echo esc_url( get_permalink( $next ) ); ?>"><?php echo esc_html( get_the_title( $next ) ); ?></a></p>
</article>
	<?php
endwhile;
get_footer();
