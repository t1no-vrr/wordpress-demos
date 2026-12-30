<?php
/**
 * Plugin Name: Two Lang
 * Description: Second language for a small site: its own addresses (/en/…), its own title, text and search description, hreflang and sitemap.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Roman Verezumskyi
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

const TL_META = array( 'title', 'content', 'excerpt', 'desc' );

/** Settings: which language is the main one and which is the second. */
function tl_options() {
	return wp_parse_args( (array) get_option( 'two_lang', array() ), array( 'default' => 'uk', 'second' => 'en' ) );
}

function tl_name( $code ) {
	$names = array( 'uk' => 'Українська', 'en' => 'English', 'es' => 'Español' );
	return isset( $names[ $code ] ) ? $names[ $code ] : strtoupper( $code );
}

function tl_locale( $code ) {
	$l = array( 'uk' => 'uk', 'en' => 'en_US', 'es' => 'es_ES' );
	return isset( $l[ $code ] ) ? $l[ $code ] : $code;
}

function tl_is_second() {
	return ! empty( $GLOBALS['tl_second'] );
}

function tl_lang() {
	$o = tl_options();
	return tl_is_second() ? $o['second'] : $o['default'];
}

/** Pick a string: first argument for the main language, second for the other one. */
function tl_t( $main, $second ) {
	return tl_is_second() ? $second : $main;
}

/** Text for the admin area, by the language of the user. */
function tl_admin( $uk, $en ) {
	return 0 === strpos( get_user_locale(), 'uk' ) ? $uk : $en;
}

/**
 * /en/page/ is the same request as /page/, only in the other language.
 * The prefix is removed before WordPress reads the address.
 */
function tl_detect() {
	if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$o      = tl_options();
	$home   = rtrim( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ), '/' );
	$prefix = preg_quote( $o['second'], '#' );
	$re     = '#^' . preg_quote( $home, '#' ) . '/' . $prefix . '(?=/|\?|$)#';
	$uri    = $_SERVER['REQUEST_URI']; // phpcs:ignore WordPress.Security -- only matched and passed back.
	if ( ! preg_match( $re, $uri ) ) {
		return;
	}
	$rest                   = substr( $uri, strlen( $home ) + strlen( $o['second'] ) + 1 );
	$_SERVER['REQUEST_URI'] = $home . ( '' === $rest || '/' !== $rest[0] ? '/' : '' ) . $rest;
	if ( ! empty( $_SERVER['PATH_INFO'] ) ) {
		$_SERVER['PATH_INFO'] = preg_replace( '#^/' . $prefix . '(?=/|$)#', '', $_SERVER['PATH_INFO'] ); // phpcs:ignore WordPress.Security
	}
	$GLOBALS['tl_second'] = true;
}
tl_detect();

/** Links get the prefix only after the address was read, otherwise WordPress would cut it from slugs. */
add_action( 'parse_request', function () {
	if ( tl_is_second() ) {
		add_filter( 'home_url', 'tl_prefix_url', 10, 3 );
	}
} );

function tl_prefix_url( $url, $path = '', $scheme = null ) {
	if ( 'rest' === $scheme || preg_match( '#^/?(wp-|index\.php|robots\.txt)#', (string) $path ) ) {
		return $url;
	}
	$base = preg_replace( '#^https?:#', '', untrailingslashit( get_option( 'home' ) ) );
	$o    = tl_options();
	return preg_replace( '#^(https?:)?' . preg_quote( $base, '#' ) . '(?!/' . preg_quote( $o['second'], '#' ) . '(?:/|$))#', '$0/' . $o['second'], $url );
}

add_filter( 'redirect_canonical', function ( $to ) {
	return tl_is_second() ? false : $to;
} );

add_filter( 'locale', function ( $locale ) {
	return tl_is_second() ? tl_locale( tl_lang() ) : $locale;
} );

add_filter( 'language_attributes', function () {
	return 'lang="' . esc_attr( tl_lang() ) . '"';
} );

/** Address of the current page in the given language. */
function tl_url( $lang ) {
	$o    = tl_options();
	$home = untrailingslashit( get_option( 'home' ) );
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore WordPress.Security -- escaped on output.
	$root = rtrim( (string) wp_parse_url( $home, PHP_URL_PATH ), '/' );
	if ( '' !== $root && 0 === strpos( $path, $root ) ) {
		$path = substr( $path, strlen( $root ) );
	}
	return $home . ( $lang === $o['second'] ? '/' . $o['second'] : '' ) . $path;
}

/* ---------- translated fields ---------- */

function tl_get( $post_id, $field ) {
	return (string) get_post_meta( $post_id, '_tl_' . $field, true );
}

add_filter( 'the_title', function ( $title, $id = 0 ) {
	$t = $id && tl_is_second() ? tl_get( $id, 'title' ) : '';
	return '' !== $t ? $t : $title;
}, 5, 2 );

add_filter( 'single_post_title', function ( $title, $post = null ) {
	$t = $post && tl_is_second() ? tl_get( $post->ID, 'title' ) : '';
	return '' !== $t ? $t : $title;
}, 5, 2 );

add_filter( 'the_content', function ( $content ) {
	$t = tl_is_second() && in_the_loop() ? tl_get( get_the_ID(), 'content' ) : '';
	return '' !== $t ? $t : $content;
}, 1 );

add_filter( 'get_the_excerpt', function ( $text, $post = null ) {
	$t = $post && tl_is_second() ? tl_get( $post->ID, 'excerpt' ) : '';
	return '' !== $t ? $t : $text;
}, 5, 2 );

add_filter( 'get_term', function ( $term ) {
	if ( tl_is_second() && $term instanceof WP_Term ) {
		$t = get_term_meta( $term->term_id, '_tl_name', true );
		if ( $t ) {
			$term->name = $t;
		}
	}
	return $term;
} );

/* ---------- head: description and hreflang ---------- */

function tl_description() {
	if ( is_singular() || is_front_page() ) {
		$id = is_front_page() ? (int) get_option( 'page_on_front' ) : get_queried_object_id();
		if ( $id ) {
			$d = tl_is_second() ? tl_get( $id, 'desc' ) : (string) get_post_meta( $id, '_main_desc', true );
			return '' !== $d ? $d : wp_strip_all_tags( get_the_excerpt( $id ) );
		}
	}
	return '';
}

add_action( 'wp_head', function () {
	$d = tl_description();
	if ( '' !== $d ) {
		echo '<meta name="description" content="' . esc_attr( $d ) . "\">\n";
	}
	if ( is_404() || is_search() ) {
		return;
	}
	$o = tl_options();
	foreach ( array( $o['default'], $o['second'] ) as $code ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( $code ) . '" href="' . esc_url( tl_url( $code ) ) . "\">\n";
	}
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( tl_url( $o['default'] ) ) . "\">\n";
}, 2 );

/** Pages of the second language in the sitemap. */
add_action( 'init', function () {
	if ( ! function_exists( 'wp_register_sitemap_provider' ) ) {
		return;
	}
	wp_register_sitemap_provider( 'translations', new class() extends WP_Sitemaps_Provider {
		public function __construct() {
			$this->name        = 'translations';
			$this->object_type = 'translations';
		}
		private function query( $page ) {
			$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
			return new WP_Query( array( 'post_type' => $types, 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 500, 'paged' => $page, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'meta_key' => '_tl_title', 'meta_compare' => '!=', 'meta_value' => '' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$list = array();
			foreach ( $this->query( $page_num )->posts as $id ) {
				$list[] = array( 'loc' => tl_prefix_url( get_permalink( $id ) ) );
			}
			return $list;
		}
		public function get_max_num_pages( $object_subtype = '' ) {
			return (int) $this->query( 1 )->max_num_pages;
		}
	} );
}, 20 );

/** Switch for the header of a theme. */
function tl_switch() {
	$o = tl_options();
	echo '<div class="lang-switch">';
	foreach ( array( $o['default'], $o['second'] ) as $code ) {
		if ( tl_lang() === $code ) {
			printf( '<span aria-current="true" lang="%1$s">%2$s</span>', esc_attr( $code ), esc_html( tl_name( $code ) ) );
		} else {
			printf( '<a href="%1$s" hreflang="%2$s" lang="%2$s">%3$s</a>', esc_url( tl_url( $code ) ), esc_attr( $code ), esc_html( tl_name( $code ) ) );
		}
	}
	echo '</div>';
}

/* ---------- editing ---------- */

add_action( 'add_meta_boxes', function () {
	$o     = tl_options();
	$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
	/* translators: name of a language */
	add_meta_box( 'two-lang', tl_admin( 'Переклад: ', 'Translation: ' ) . tl_name( $o['second'] ), 'tl_box', $types, 'normal', 'default' );
} );

function tl_box( $post ) {
	wp_nonce_field( 'tl_save', 'tl_nonce' );
	$second = tl_name( tl_options()['second'] );
	$main   = tl_name( tl_options()['default'] );
	?>
	<p><label><strong><?php echo esc_html( tl_admin( 'Назва', 'Title' ) . ', ' . $second ); ?></strong><br>
		<input class="widefat" name="tl[title]" value="<?php echo esc_attr( tl_get( $post->ID, 'title' ) ); ?>"></label></p>
	<p><label><strong><?php echo esc_html( tl_admin( 'Короткий опис', 'Short description' ) . ', ' . $second ); ?></strong><br>
		<textarea class="widefat" rows="2" name="tl[excerpt]"><?php echo esc_textarea( tl_get( $post->ID, 'excerpt' ) ); ?></textarea></label></p>
	<p><strong><?php echo esc_html( tl_admin( 'Текст', 'Text' ) . ', ' . $second ); ?></strong></p>
	<?php
	wp_editor( tl_get( $post->ID, 'content' ), 'tl_content', array( 'textarea_name' => 'tl[content]', 'textarea_rows' => 12, 'media_buttons' => false ) );
	?>
	<p><label><strong><?php echo esc_html( tl_admin( 'Опис для Google', 'Description for Google' ) . ', ' . $main ); ?></strong><br>
		<textarea class="widefat" rows="2" name="tl[main_desc]"><?php echo esc_textarea( get_post_meta( $post->ID, '_main_desc', true ) ); ?></textarea></label></p>
	<p><label><strong><?php echo esc_html( tl_admin( 'Опис для Google', 'Description for Google' ) . ', ' . $second ); ?></strong><br>
		<textarea class="widefat" rows="2" name="tl[desc]"><?php echo esc_textarea( tl_get( $post->ID, 'desc' ) ); ?></textarea></label></p>
	<?php
}

add_action( 'save_post', function ( $id ) {
	if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! isset( $_POST['tl_nonce'], $_POST['tl'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['tl_nonce'] ), 'tl_save' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = (array) $_POST['tl']; // phpcs:ignore WordPress.Security -- each field is cleaned below, slashes are expected by update_post_meta.
	foreach ( TL_META as $f ) {
		$v = isset( $in[ $f ] ) ? (string) $in[ $f ] : '';
		update_post_meta( $id, '_tl_' . $f, 'content' === $f ? wp_kses_post( $v ) : ( 'title' === $f ? sanitize_text_field( $v ) : sanitize_textarea_field( $v ) ) );
	}
	update_post_meta( $id, '_main_desc', sanitize_textarea_field( isset( $in['main_desc'] ) ? (string) $in['main_desc'] : '' ) );
} );
