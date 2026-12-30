<?php
get_header();
while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$about = get_the_title();
	$terms = get_the_terms( $id, 'machine_type' );
	?>
<article class="wrap one">
	<p class="path"><a href="<?php echo esc_url( get_post_type_archive_link( 'machine' ) ); ?>"><?php echo esc_html( tl_t( 'Техніка', 'Machines' ) ); ?></a><?php if ( $terms ) : ?> / <a href="<?php echo esc_url( get_term_link( $terms[0] ) ); ?>"><?php echo esc_html( $terms[0]->name ); ?></a><?php endif; ?></p>
	<div class="one-photo"><?php the_post_thumbnail( 'full', array( 'alt' => get_the_title(), 'fetchpriority' => 'high' ) ); ?></div>
	<div class="one-buy">
		<h1><?php the_title(); ?></h1>
		<p class="sku"><?php echo esc_html( tl_t( 'Артикул ', 'SKU ' ) . cp_get( $id, 'sku' ) ); ?>. <span class="stock<?php echo '1' === cp_get( $id, 'stock' ) ? ' is-in' : ''; ?>"><?php echo esc_html( pd_stock( $id ) ); ?></span></p>
		<p class="price big"><strong><?php echo esc_html( pd_money( cp_get( $id, 'price' ) ) ); ?></strong>
			<?php if ( cp_get( $id, 'old' ) ) : ?><s><?php echo esc_html( pd_money( cp_get( $id, 'old' ) ) ); ?></s><?php endif; ?></p>
		<?php if ( cp_get( $id, 'promo' ) ) : ?>
		<p class="promo"><?php echo esc_html( tl_t( 'З промокодом СКЛАД: ', 'With the code SKLAD: ' ) ); ?><strong><?php echo esc_html( pd_money( cp_get( $id, 'promo' ) ) ); ?></strong></p>
		<?php endif; ?>
		<div class="actions">
			<?php
			pd_dialog( 'order', tl_t( 'Замовити', 'Order' ), $about, 'button' );
			pd_dialog( 'reserve', tl_t( 'Забронювати ціну', 'Hold this price' ), $about, 'button line' );
			pd_dialog( 'cheaper', tl_t( 'Знайшли дешевше?', 'Found it cheaper?' ), $about, 'link' );
			?>
		</div>
	</div>
	<div class="one-info">
		<h2><?php echo esc_html( tl_t( 'Характеристики', 'Specifications' ) ); ?></h2>
		<table class="specs"><tbody>
		<?php foreach ( pd_specs( $id ) as $k => $v ) : ?>
			<tr><th scope="row"><?php echo esc_html( $k ); ?></th><td><?php echo esc_html( $v ); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	</div>
	<div class="one-text text"><?php the_content(); ?></div>
</article>
	<?php
endwhile;
get_footer();
