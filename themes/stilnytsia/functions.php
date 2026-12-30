<?php
/** Theme of the demo kitchen workshop "Стільниця". Needs the plugins Two Lang, Site Leads and Kitchen Works. */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'tl_t' ) ) {
	function tl_t( $main, $second ) { return $main; }
	function tl_switch() {}
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'kitchen', 1000, 0 );
} );

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'stilnytsia', get_stylesheet_uri(), array(), $v );
} );

function st_company() {
	return array( 'name' => tl_t( 'Стільниця', 'Stilnytsia' ), 'phone' => '+380 00 000 00 00', 'email' => 'kukhni@example.com', 'address' => tl_t( 'вул. Зразкова, 7, Кропивницький', '7 Zrazkova St, Kropyvnytskyi' ), 'hours' => tl_t( 'вт–сб 10:00–19:00', 'Tue–Sat 10:00–19:00' ) );
}

function st_kitchens( $args = array() ) {
	return get_posts( $args + array( 'post_type' => 'kitchen', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
}

/** "Виготовили за 24 дні" with the right word ending. */
function st_days( $n ) {
	$n = (int) $n;
	$a = $n % 10;
	$b = $n % 100;
	$w = 1 === $a && 11 !== $b ? 'день' : ( $a > 1 && $a < 5 && ( $b < 12 || $b > 14 ) ? 'дні' : 'днів' );
	return $n . "\u{00A0}" . tl_t( $w, 1 === $n ? 'day' : 'days' );
}

function st_facts( $id ) {
	$out = array();
	foreach ( kw_fields() as $k => $f ) {
		$v = kw_get( $id, $k );
		if ( '' === $v ) {
			continue;
		}
		if ( 'length' === $k ) {
			$out[ tl_t( 'Довжина', 'Length' ) ] = tl_t( $v, str_replace( ',', '.', $v ) ) . "\u{00A0}" . tl_t( 'м', 'm' );
		} elseif ( 'days' === $k ) {
			$out[ tl_t( 'Виготовили за', 'Made in' ) ] = st_days( $v );
		} else {
			$out[ tl_t( $f[0], $f[1] ) ] = $v;
		}
	}
	return $out;
}

function st_facts_list( $id, $only = null ) {
	echo '<dl class="facts">';
	foreach ( st_facts( $id ) as $k => $v ) {
		if ( ! $only || in_array( $k, $only, true ) ) {
			echo '<div><dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
		}
	}
	echo '</dl>';
}

function st_gallery( $list ) {
	echo '<ul class="works">';
	foreach ( $list as $p ) {
		printf(
			'<li><a href="%s">%s<h3>%s</h3></a><p>%s</p></li>',
			esc_url( get_permalink( $p ) ),
			get_the_post_thumbnail( $p, 'large', array( 'alt' => '', 'sizes' => '(min-width:800px) 60vw, 100vw' ) ),
			esc_html( get_the_title( $p ) ),
			esc_html( implode( '. ', array_filter( array( kw_get( $p->ID, 'city' ), kw_get( $p->ID, 'fronts' ) ) ) ) )
		);
	}
	echo '</ul>';
}

/** Structured data: who made the kitchen, where and from what. Search engines and AI assistants read it as text. */
add_action( 'wp_head', function () {
	$c   = st_company();
	$biz = array( '@type' => 'FurnitureStore', 'name' => $c['name'], 'telephone' => $c['phone'], 'email' => $c['email'], 'address' => $c['address'], 'url' => home_url( '/' ) );
	if ( is_front_page() ) {
		$data = array( '@context' => 'https://schema.org' ) + $biz;
	} elseif ( is_singular( 'kitchen' ) && function_exists( 'kw_get' ) ) {
		$id   = get_queried_object_id();
		$data = array( '@context' => 'https://schema.org', '@type' => 'CreativeWork', 'name' => get_the_title( $id ), 'image' => get_the_post_thumbnail_url( $id, 'full' ), 'locationCreated' => kw_get( $id, 'city' ), 'material' => array_values( array_filter( array( kw_get( $id, 'fronts' ), kw_get( $id, 'top' ) ) ) ), 'creator' => $biz );
	} else {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
} );

add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#1f3f35" d="M4 13h24v15H4z"/><path fill="#f4c63d" d="M2 7h28v5H2z"/></svg>' ) . "\">\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );

add_filter( 'document_title_parts', function ( $p ) {
	$c = st_company();
	if ( isset( $p['site'] ) ) {
		$p['site'] = $c['name'];
	}
	if ( is_post_type_archive( 'kitchen' ) ) {
		$p['title'] = tl_t( 'Наші кухні', 'Our kitchens' );
	}
	if ( is_front_page() ) {
		$p = array( 'title' => tl_t( 'Стільниця: кухні на замовлення', 'Stilnytsia: made-to-measure kitchens' ) );
	}
	return $p;
} );
