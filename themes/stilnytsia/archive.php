<?php get_header(); ?>
<section class="part first">
	<h1><?php echo esc_html( tl_t( 'Наші кухні', 'Our kitchens' ) ); ?></h1>
	<?php st_gallery( st_kitchens() ); ?>
</section>
<?php get_footer();
