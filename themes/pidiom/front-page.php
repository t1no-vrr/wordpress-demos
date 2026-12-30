<?php
get_header();
$machines = pd_machines();
$max_w    = 3500;
$max_h    = 9000;
// The drawing: 0–3500 kg across, 0–9000 mm up.
$x = function ( $kg ) use ( $max_w ) { return 60 + $kg / $max_w * 720; };
$y = function ( $mm ) use ( $max_h ) { return 520 - $mm / $max_h * 480; };
?>
<section class="pick wrap" data-count="<?php echo esc_attr( tl_t( 'Підходить моделей: %d', 'Models that fit: %d' ) ); ?>" data-none="<?php echo esc_attr( tl_t( 'Такої техніки в каталозі немає. Зателефонуйте, підберемо.', 'There is no such machine in the catalogue. Call us and we will find one.' ) ); ?>">
	<div class="pick-text">
		<h1><?php echo esc_html( tl_t( 'Скільки піднімаєте і як високо?', 'How much do you lift, and how high?' ) ); ?></h1>
		<p><?php echo esc_html( tl_t( 'Пересуньте палету на стелажі. Нижче залишиться техніка, яка підніме її туди.', 'Move the pallet on the rack. The list below keeps the machines that can put it there.' ) ); ?></p>
		<p class="pick-range"><label for="pick-w"><?php echo esc_html( tl_t( 'Вага', 'Weight' ) ); ?></label><output for="pick-w"></output><input type="range" id="pick-w" min="100" max="3500" step="50" value="1000" data-unit="<?php echo esc_attr( tl_t( 'кг', 'kg' ) ); ?>"></p>
		<p class="pick-range"><label for="pick-h"><?php echo esc_html( tl_t( 'Висота', 'Height' ) ); ?></label><output for="pick-h"></output><input type="range" id="pick-h" min="100" max="9000" step="100" value="2500" data-unit="<?php echo esc_attr( tl_t( 'м', 'm' ) ); ?>" data-divide="1000"></p>
		<p class="pick-result"><a href="#list"></a></p>
	</div>
	<svg class="rack" viewBox="0 0 800 560" role="img" aria-label="<?php echo esc_attr( tl_t( 'Схема: вага вантажу по горизонталі, висота підйому по вертикалі', 'Chart: load weight across, lifting height up' ) ); ?>">
		<g class="rack-frame">
		<?php foreach ( array( 0, 1000, 2000, 3000 ) as $kg ) : ?>
			<path d="M<?php echo (int) $x( $kg ); ?> 40V520"/>
			<text x="<?php echo (int) $x( $kg ); ?>" y="546" text-anchor="<?php echo $kg ? 'middle' : 'start'; ?>"><?php echo esc_html( $kg ? cp_format( $kg ) : '0 ' . tl_t( 'кг', 'kg' ) ); ?></text>
		<?php endforeach; ?>
		<?php foreach ( array( 0, 1500, 3000, 4500, 6000, 7500, 9000 ) as $mm ) : ?>
			<path class="beam" d="M60 <?php echo (int) $y( $mm ); ?>H780"/>
			<?php if ( $mm ) : ?><text x="50" y="<?php echo (int) $y( $mm ) + 5; ?>" text-anchor="end"><?php echo esc_html( str_replace( '.', tl_t( ',', '.' ), $mm / 1000 ) . ( 9000 === $mm ? ' ' . tl_t( 'м', 'm' ) : '' ) ); ?></text><?php endif; ?>
		<?php endforeach; ?>
		</g>
		<g class="reach">
		<?php foreach ( $machines as $m ) : $w = (float) cp_get( $m->ID, 'capacity' ); $h = (float) cp_get( $m->ID, 'lift' ); ?>
			<rect data-w="<?php echo esc_attr( $w ); ?>" data-h="<?php echo esc_attr( $h ); ?>" x="60" y="<?php echo esc_attr( round( $y( $h ), 1 ) ); ?>" width="<?php echo esc_attr( round( $x( $w ) - 60, 1 ) ); ?>" height="<?php echo esc_attr( round( 520 - $y( $h ), 1 ) ); ?>"/>
		<?php endforeach; ?>
		</g>
		<g class="pallet">
			<path class="pallet-line" d=""/>
			<g class="pallet-box"><rect x="-26" y="-46" width="52" height="38"/><path d="M-30 -8H30V-4H-30ZM-28 -4H-20V0H-28ZM-4 -4H4V0H-4ZM20 -4H28V0H20Z"/></g>
		</g>
	</svg>
</section>
<section class="wrap" id="list">
	<div class="list-head">
		<h2><?php echo esc_html( tl_t( 'Техніка', 'Machines' ) ); ?></h2>
		<button type="button" class="link" id="show-all"><?php echo esc_html( tl_t( 'Показати всі', 'Show all' ) ); ?></button>
	</div>
	<ul class="machines"><?php array_map( 'pd_card', $machines ); ?></ul>
	<p class="empty" hidden></p>
</section>
<section class="wrap">
	<h2><?php echo esc_html( tl_t( 'Порівняння моделей', 'Compare the models' ) ); ?></h2>
	<div class="scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr( tl_t( 'Порівняння моделей', 'Compare the models' ) ); ?>">
	<table class="compare">
		<thead><tr><th scope="col"><?php echo esc_html( tl_t( 'Модель', 'Model' ) ); ?></th>
		<?php foreach ( array( 'capacity', 'lift', 'forks', 'engine', 'warranty' ) as $k ) : $s = cp_specs()[ $k ]; ?>
			<th scope="col"><?php echo esc_html( tl_t( $s[0], $s[1] ) ); ?></th>
		<?php endforeach; ?>
			<th scope="col"><?php echo esc_html( tl_t( 'Ціна', 'Price' ) ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $machines as $m ) : ?>
			<tr><th scope="row"><a href="<?php echo esc_url( get_permalink( $m ) ); ?>"><?php echo esc_html( get_the_title( $m ) ); ?></a></th>
			<?php foreach ( array( 'capacity', 'lift', 'forks', 'engine', 'warranty' ) as $k ) : ?><td><?php echo esc_html( pd_spec( $m->ID, $k ) ); ?></td><?php endforeach; ?>
			<td><strong><?php echo esc_html( pd_money( cp_get( $m->ID, 'price' ) ) ); ?></strong></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>
</section>
<section class="ask">
	<div class="wrap ask-in">
		<div class="text">
		<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
		</div>
		<div class="panel">
			<h2><?php echo esc_html( tl_t( 'Не впевнені, що обрати?', 'Not sure what to choose?' ) ); ?></h2>
			<p><?php echo esc_html( tl_t( 'Опишіть вантаж і склад. Зателефонуємо й назвемо дві-три моделі.', 'Describe the load and the warehouse. We will call and name two or three models.' ) ); ?></p>
			<?php sl_form( 'call', tl_t( 'Підбір техніки', 'Choosing a machine' ) ); ?>
		</div>
	</div>
</section>
<?php get_footer();
