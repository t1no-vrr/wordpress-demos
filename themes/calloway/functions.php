<?php
/** Theme of the demo law office "Calloway Duarte". Needs the plugins Two Lang and Site Leads. */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'tl_t' ) ) {
	function tl_t( $main, $second ) { return $main; }
	function tl_switch() {}
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'style', 'script' ) );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'calloway', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );

function cd_company() {
	return array( 'name' => 'Calloway Duarte', 'phone' => '+1 000 000 0000', 'email' => 'office@example.com', 'address' => tl_t( '14 Sample Street, Floor 2', '14 Sample Street, piso 2' ), 'hours' => tl_t( 'Monday to Friday, 9 am to 5 pm', 'De lunes a viernes, de 9 a 17 h' ) );
}

/** Messenger links are set in Appearance → Customize. */
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'cd', array( 'title' => 'Messengers' ) );
	foreach ( array( 'whatsapp' => array( 'WhatsApp link', 'https://wa.me/' ), 'telegram' => array( 'Telegram link', 'https://t.me/' ) ) as $k => $l ) {
		$c->add_setting( 'cd_' . $k, array( 'default' => $l[1], 'sanitize_callback' => 'esc_url_raw' ) );
		$c->add_control( 'cd_' . $k, array( 'label' => $l[0], 'section' => 'cd', 'type' => 'url' ) );
	}
} );

function cd_messengers() {
	echo '<p class="messengers">';
	foreach ( array( 'whatsapp' => array( 'WhatsApp', 'https://wa.me/' ), 'telegram' => array( 'Telegram', 'https://t.me/' ) ) as $k => $l ) {
		$url = get_theme_mod( 'cd_' . $k, $l[1] );
		if ( $url ) {
			printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( tl_t( 'Write on ', 'Escribir por ' ) . $l[0] ) );
		}
	}
	echo '</p>';
}

function cd_menu() {
	return array( '/services/' => tl_t( 'What we do', 'Qué hacemos' ), '/lawyers/' => tl_t( 'Lawyers', 'Abogados' ), '/fees/' => tl_t( 'Fees', 'Honorarios' ), '/questions/' => tl_t( 'Questions', 'Preguntas' ), '/contact/' => tl_t( 'Contact', 'Contacto' ) );
}

add_filter( 'site_leads_forms', function ( $forms ) {
	$forms['question'] = array(
		'title'  => tl_t( 'Question from the site', 'Consulta desde el sitio' ),
		'button' => tl_t( 'Send the question', 'Enviar la consulta' ),
		'thanks' => tl_t( 'Your question is with us. A lawyer will reply within one working day.', 'Recibimos su consulta. Un abogado le responderá en un día hábil.' ),
		'fields' => array(
			'name'  => array( 'label' => tl_t( 'Your name', 'Su nombre' ), 'required' => true ),
			'email' => array( 'label' => tl_t( 'Email', 'Correo electrónico' ), 'type' => 'email', 'required' => true ),
			'phone' => array( 'label' => tl_t( 'Phone, if you prefer a call', 'Teléfono, si prefiere una llamada' ), 'type' => 'tel' ),
			'topic' => array( 'label' => tl_t( 'What is it about?', '¿De qué se trata?' ), 'type' => 'select', 'required' => true, 'options' => array(
				'home'     => tl_t( 'Rent and housing', 'Alquiler y vivienda' ),
				'work'     => tl_t( 'Work and pay', 'Trabajo y salario' ),
				'business' => tl_t( 'A small business', 'Pequeña empresa' ),
				'family'   => tl_t( 'Wills and family', 'Testamentos y familia' ),
				'other'    => tl_t( 'Something else', 'Otro asunto' ),
			) ),
			'text'  => array( 'label' => tl_t( 'What happened?', '¿Qué pasó?' ), 'type' => 'textarea', 'required' => true ),
		),
	);
	return $forms;
} );

/** [question_form] puts the form into any page from the editor. */
add_shortcode( 'question_form', function () {
	ob_start();
	sl_form( 'question' );
	return ob_get_clean();
} );

/** Links inside the text of a page keep the language of the page. */
add_filter( 'the_content', function ( $html ) {
	return preg_replace_callback( '#href="(/[^/"][^"]*)"#', function ( $m ) {
		return 'href="' . esc_url( home_url( $m[1] ) ) . '"';
	}, $html );
}, 20 );

add_action( 'wp_head', function () {
	$c    = cd_company();
	$data = null;
	if ( is_front_page() || is_page( 'contact' ) ) {
		$data = array( '@context' => 'https://schema.org', '@type' => 'LegalService', 'name' => $c['name'], 'telephone' => $c['phone'], 'email' => $c['email'], 'address' => $c['address'], 'url' => home_url( '/' ), 'availableLanguage' => array( 'en', 'es' ) );
	} elseif ( is_page( 'questions' ) ) {
		$id   = get_queried_object_id();
		$html = tl_t( get_post_field( 'post_content', $id ), get_post_meta( $id, '_tl_content', true ) );
		preg_match_all( '#<summary>(.*?)</summary>(.*?)</details>#s', $html, $m, PREG_SET_ORDER );
		$data = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map( function ( $q ) {
			return array( '@type' => 'Question', 'name' => wp_strip_all_tags( $q[1] ), 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => trim( wp_strip_all_tags( $q[2] ) ) ) );
		}, $m ) );
	}
	if ( $data ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#fbee9b" d="M4 2h24v28H4z"/><path stroke="#1d3fa6" stroke-width="2" d="M4 11h24M4 18h24M4 25h24"/><path stroke="#d8415a" stroke-width="2" d="M11 2v28"/></svg>' ) . "\">\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );

add_filter( 'document_title_parts', function ( $p ) {
	return is_front_page() ? array( 'title' => tl_t( 'Calloway Duarte: lawyers who answer in plain words', 'Calloway Duarte: abogados que responden con claridad' ) ) : $p;
} );
