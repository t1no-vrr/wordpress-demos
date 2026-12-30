<?php
/** Theme of the demo catalogue "Підйом". Needs the plugins Two Lang, Site Leads and Catalog Prices. */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'tl_t' ) ) {
	function tl_t( $main, $second ) { return $main; }
	function tl_switch() {}
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'machine', 640, 640 );
} );

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pidiom', get_stylesheet_uri(), array(), $v );
	wp_enqueue_script( 'pidiom', get_theme_file_uri( 'site.js' ), array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

/** Company details: one place for the header, the footer and search engines. */
function pd_company() {
	return array( 'name' => tl_t( 'Підйом', 'Pidiom' ), 'phone' => '+380 00 000 00 00', 'email' => 'sklad@example.com', 'city' => tl_t( 'Кропивницький', 'Kropyvnytskyi' ), 'hours' => tl_t( 'пн–пт 9:00–18:00', 'Mon–Fri 9:00–18:00' ) );
}

add_filter( 'site_leads_forms', function ( $forms ) {
	$who = array(
		'name'  => array( 'label' => tl_t( 'Ім’я', 'Name' ), 'required' => true ),
		'phone' => array( 'label' => tl_t( 'Телефон', 'Phone' ), 'type' => 'tel', 'required' => true ),
	);
	$note = array( 'note' => array( 'label' => tl_t( 'Коментар', 'Comment' ), 'type' => 'textarea' ) );
	$ok   = tl_t( 'Менеджер зателефонує протягом робочого дня.', 'A manager will call you within a working day.' );
	$forms['order']   = array( 'title' => tl_t( 'Замовлення', 'Order' ), 'button' => tl_t( 'Замовити', 'Order' ), 'thanks' => tl_t( 'Замовлення прийнято. ', 'Your order is in. ' ) . $ok, 'fields' => $who + array( 'qty' => array( 'label' => tl_t( 'Кількість', 'Quantity' ), 'type' => 'number' ) ) + $note );
	$forms['reserve'] = array( 'title' => tl_t( 'Бронювання ціни', 'Price hold' ), 'button' => tl_t( 'Забронювати ціну', 'Hold this price' ), 'thanks' => tl_t( 'Ціну заброньовано на 5 днів. ', 'The price is held for 5 days. ' ) . $ok, 'fields' => $who );
	$forms['cheaper'] = array( 'title' => tl_t( 'Знайшли дешевше', 'Found it cheaper' ), 'button' => tl_t( 'Надіслати пропозицію', 'Send the offer' ), 'thanks' => tl_t( 'Отримали. ', 'Received. ' ) . $ok, 'fields' => $who + array( 'link' => array( 'label' => tl_t( 'Де й за скільки', 'Where and for how much' ), 'required' => true ) ) );
	$forms['call']    = array( 'title' => tl_t( 'Дзвінок', 'Call' ), 'button' => tl_t( 'Замовити дзвінок', 'Request a call' ), 'thanks' => tl_t( 'Записали. ', 'Noted. ' ) . $ok, 'fields' => $who + array( 'note' => array( 'label' => tl_t( 'Що і куди треба піднімати?', 'What do you need to lift, and where to?' ), 'type' => 'textarea' ) ) );
	$forms['trade']   = array( 'title' => tl_t( 'Опт або лізинг', 'Trade or leasing' ), 'button' => tl_t( 'Отримати умови', 'Get the terms' ), 'thanks' => tl_t( 'Запит прийнято. ', 'Your request is in. ' ) . $ok, 'fields' => array( 'company' => array( 'label' => tl_t( 'Компанія', 'Company' ), 'required' => true ) ) + $who + array( 'kind' => array( 'label' => tl_t( 'Що цікавить', 'What you need' ), 'type' => 'select', 'required' => true, 'options' => array( 'trade' => tl_t( 'Опт від 5 одиниць', 'Trade order, 5 units or more' ), 'leasing' => tl_t( 'Лізинг', 'Leasing' ) ) ) ) + $note );
	return $forms;
} );

function pd_money( $n ) {
	return cp_format( $n ) . "\u{00A0}" . tl_t( 'грн', 'UAH' );
}

function pd_spec( $id, $key ) {
	$s = cp_specs()[ $key ];
	$v = cp_get( $id, $key );
	if ( 'engine' === $key && tl_t( '', '1' ) ) {
		$v = cp_get( $id, 'engine_en' );
	}
	if ( '' === $v ) {
		return '';
	}
	return ( is_numeric( $v ) ? cp_format( $v ) : $v ) . ( $s[2] ? "\u{00A0}" . tl_t( $s[2], $s[3] ) : '' );
}

function pd_specs( $id ) {
	$out = array();
	foreach ( cp_specs() as $k => $s ) {
		$v = pd_spec( $id, $k );
		if ( '' !== $v ) {
			$out[ tl_t( $s[0], $s[1] ) ] = $v;
		}
	}
	return $out;
}

function pd_machines( $args = array() ) {
	return get_posts( $args + array( 'post_type' => 'machine', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
}

/** One machine in the list. */
function pd_card( $p ) {
	?>
	<li class="machine" data-capacity="<?php echo esc_attr( cp_get( $p->ID, 'capacity' ) ); ?>" data-lift="<?php echo esc_attr( cp_get( $p->ID, 'lift' ) ); ?>">
		<a href="<?php echo esc_url( get_permalink( $p ) ); ?>">
			<?php echo get_the_post_thumbnail( $p, 'machine', array( 'alt' => '', 'sizes' => '(min-width:1100px) 300px, (min-width:700px) 33vw, 50vw' ) ); ?>
			<h3><?php echo esc_html( get_the_title( $p ) ); ?></h3>
		</a>
		<p class="machine-spec"><?php echo esc_html( pd_spec( $p->ID, 'capacity' ) . ', ' . tl_t( 'підйом ', 'lifts to ' ) . pd_spec( $p->ID, 'lift' ) ); ?></p>
		<p class="price"><strong><?php echo esc_html( pd_money( cp_get( $p->ID, 'price' ) ) ); ?></strong>
			<?php if ( cp_get( $p->ID, 'old' ) ) : ?><s><?php echo esc_html( pd_money( cp_get( $p->ID, 'old' ) ) ); ?></s><?php endif; ?></p>
		<p class="stock<?php echo '1' === cp_get( $p->ID, 'stock' ) ? ' is-in' : ''; ?>"><?php echo esc_html( pd_stock( $p->ID ) ); ?></p>
	</li>
	<?php
}

function pd_stock( $id ) {
	return '1' === cp_get( $id, 'stock' ) ? tl_t( 'Є на складі', 'In stock' ) : tl_t( 'Під замовлення, 3–5 тижнів', 'To order, 3–5 weeks' );
}

/** Button and its window with a form. */
function pd_dialog( $form, $label, $about, $class = '' ) {
	$id = 'd-' . $form;
	?>
	<button type="button" class="<?php echo esc_attr( $class ); ?>" data-dialog="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></button>
	<dialog id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-t">
		<form method="dialog"><button class="dialog-close" aria-label="<?php echo esc_attr( tl_t( 'Закрити', 'Close' ) ); ?>">×</button></form>
		<h2 id="<?php echo esc_attr( $id ); ?>-t"><?php echo esc_html( $label ); ?></h2>
		<?php if ( $about ) : ?><p><?php echo esc_html( $about ); ?></p><?php endif; ?>
		<?php sl_form( $form, $about ); ?>
	</dialog>
	<?php
}

function pd_types() {
	$t = get_terms( array( 'taxonomy' => 'machine_type', 'orderby' => 'term_id', 'hide_empty' => true ) );
	return is_wp_error( $t ) ? array() : $t;
}

/** Structured data: a product with its price, for search engines. */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'machine' ) || ! function_exists( 'cp_get' ) ) {
		return;
	}
	$id   = get_queried_object_id();
	$data = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Product',
		'name'     => get_the_title( $id ),
		'sku'      => cp_get( $id, 'sku' ),
		'image'    => get_the_post_thumbnail_url( $id, 'full' ),
		'offers'   => array( '@type' => 'Offer', 'price' => cp_get( $id, 'price' ), 'priceCurrency' => 'UAH', 'url' => get_permalink( $id ), 'availability' => 'https://schema.org/' . ( '1' === cp_get( $id, 'stock' ) ? 'InStock' : 'BackOrder' ) ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
} );

add_filter( 'document_title_parts', function ( $p ) {
	if ( is_post_type_archive( 'machine' ) ) {
		$p['title'] = tl_t( 'Складська техніка', 'Warehouse equipment' );
	}
	$c = pd_company();
	if ( isset( $p['site'] ) ) {
		$p['site'] = $c['name'];
	}
	if ( is_front_page() ) {
		$p = array( 'title' => tl_t( 'Підйом: навантажувачі, штабелери, рокли', 'Pidiom: forklifts, stackers, pallet trucks' ) );
	}
	return $p;
} );

add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#c4161c" d="M6 4h20v15H6z"/><path fill="#262b2e" d="M3 22h26v3H3zM4 25h4v3H4zM14 25h4v3h-4zM24 25h4v3h-4z"/></svg>' ) . "\">\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );
