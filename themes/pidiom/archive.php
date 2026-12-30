<?php
get_header();
$now  = is_tax( 'machine_type' ) ? get_queried_object() : null;
$list = pd_machines( $now ? array( 'tax_query' => array( array( 'taxonomy' => 'machine_type', 'terms' => $now->term_id ) ) ) : array() ); // phpcs:ignore WordPress.DB.SlowDBQuery
?>
<section class="wrap archive">
	<h1><?php echo esc_html( $now ? $now->name : tl_t( 'Складська техніка', 'Warehouse equipment' ) ); ?></h1>
	<ul class="types">
		<li><a href="<?php echo esc_url( get_post_type_archive_link( 'machine' ) ); ?>"<?php echo $now ? '' : ' aria-current="page"'; ?>><?php echo esc_html( tl_t( 'Уся', 'All' ) ); ?></a></li>
		<?php foreach ( pd_types() as $t ) : ?>
		<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo $now && $now->term_id === $t->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<ul class="machines"><?php array_map( 'pd_card', $list ); ?></ul>
</section>
<?php get_footer();
