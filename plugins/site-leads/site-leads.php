<?php
/**
 * Plugin Name: Site Leads
 * Description: Site forms. Each request is saved in the admin area, sent by email and, if needed, to a CRM. Protection from spam without a captcha, export to a table.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Roman Verezumskyi
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

const SL_LIMIT  = 5;     // Requests from one address…
const SL_WINDOW = 600;   // …in this many seconds.
const SL_MIN    = 3;     // A person needs at least this many seconds to fill in a form.

function sl_admin( $uk, $en ) {
	return 0 === strpos( get_user_locale(), 'uk' ) ? $uk : $en;
}

function sl_options() {
	return wp_parse_args( (array) get_option( 'site_leads', array() ), array( 'email' => get_option( 'admin_email' ), 'webhook' => '' ) );
}

/**
 * Forms are described by the theme or another plugin:
 * add_filter( 'site_leads_forms', fn( $f ) => $f + [ 'call' => [ 'title' => …, 'fields' => [ … ] ] ] );
 * A field: name => [ label, type (text|tel|email|textarea|select|number), required, options ].
 */
function sl_forms() {
	return apply_filters( 'site_leads_forms', array() );
}

/* ---------- storage ---------- */

add_action( 'init', function () {
	register_post_type( 'site_lead', array(
		'labels'          => array(
			'name'          => sl_admin( 'Заявки', 'Requests' ),
			'singular_name' => sl_admin( 'Заявка', 'Request' ),
			'edit_item'     => sl_admin( 'Заявка', 'Request' ),
			'search_items'  => sl_admin( 'Знайти заявку', 'Find a request' ),
			'not_found'     => sl_admin( 'Заявок поки немає. Надішліть форму на сайті, і вона з’явиться тут.', 'No requests yet. Send a form on the site and it will appear here.' ),
		),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 3,
		'supports'        => array( 'title' ),
		'capability_type' => 'page',
		'map_meta_cap'    => true,
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
	) );
} );

/* ---------- form ---------- */

function sl_token() {
	$t = time();
	return $t . '.' . substr( wp_hash( 'site-lead|' . $t ), 0, 20 );
}

/** Seconds since the form was opened, or -1 for a forged or an old token. */
function sl_token_age( $token ) {
	$p = explode( '.', (string) $token );
	if ( 2 !== count( $p ) || ! ctype_digit( $p[0] ) || ! hash_equals( substr( wp_hash( 'site-lead|' . $p[0] ), 0, 20 ), $p[1] ) ) {
		return -1;
	}
	$age = time() - (int) $p[0];
	return $age < 0 || $age > 2 * DAY_IN_SECONDS ? -1 : $age;
}

function sl_field( $id, $name, $f, $value = '' ) {
	$type = isset( $f['type'] ) ? $f['type'] : 'text';
	$req  = ! empty( $f['required'] ) ? ' required' : '';
	$attr = sprintf( 'id="%1$s" name="f[%2$s]"%3$s', esc_attr( $id ), esc_attr( $name ), $req );
	$auto = array( 'name' => 'name', 'phone' => 'tel', 'email' => 'email', 'company' => 'organization' );
	$attr .= isset( $auto[ $name ] ) ? ' autocomplete="' . $auto[ $name ] . '"' : '';
	echo '<p class="sl-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
	if ( 'textarea' === $type ) {
		echo '<textarea ' . $attr . ' rows="4" maxlength="2000">' . esc_textarea( $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	} elseif ( 'select' === $type ) {
		echo '<select ' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<option value="">' . esc_html( sl_text( 'choose' ) ) . '</option>';
		foreach ( $f['options'] as $k => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $value, $k, false ), esc_html( $label ) );
		}
		echo '</select>';
	} else {
		printf( '<input type="%s" %s value="%s" maxlength="200">', esc_attr( $type ), $attr, esc_attr( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</p>';
}

/** Hidden part that every form needs: also for forms with their own markup. */
function sl_hidden( $form, $about = '' ) {
	$lang = function_exists( 'tl_lang' ) ? tl_lang() : '';
	?>
	<input type="hidden" name="action" value="site_lead">
	<input type="hidden" name="form" value="<?php echo esc_attr( $form ); ?>">
	<input type="hidden" name="about" value="<?php echo esc_attr( $about ); ?>">
	<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
	<input type="hidden" name="token" value="<?php echo esc_attr( sl_token() ); ?>">
	<p class="sl-trap" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
	<?php
}

function sl_form( $form, $about = '' ) {
	$forms = sl_forms();
	if ( empty( $forms[ $form ] ) ) {
		return;
	}
	$c   = $forms[ $form ];
	$uid = 'sl-' . $form . ( $about ? '-' . substr( md5( $about ), 0, 5 ) : '' );
	$ok  = isset( $_GET['sent'] ) && $_GET['sent'] === $form; // phpcs:ignore WordPress.Security
	$bad = isset( $_GET['failed'] ) && $_GET['failed'] === $form; // phpcs:ignore WordPress.Security
	?>
	<form class="sl-form" id="<?php echo esc_attr( $uid ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php
		sl_hidden( $form, $about );
		foreach ( $c['fields'] as $name => $f ) {
			sl_field( $uid . '-' . $name, $name, $f );
		}
		?>
		<p class="sl-send"><button type="submit"><?php echo esc_html( $c['button'] ); ?></button></p>
		<p class="sl-message" role="status" data-ok="<?php echo esc_attr( $c['thanks'] ); ?>"><?php echo esc_html( $ok ? $c['thanks'] : ( $bad ? sl_text( 'failed' ) : '' ) ); ?></p>
	</form>
	<?php
}

/** Messages for the visitor, in the language of the page. */
function sl_text( $key, $lang = '' ) {
	$lang = $lang ? $lang : ( function_exists( 'tl_lang' ) ? tl_lang() : 'en' );
	$all  = array(
		'uk' => array(
			'choose'   => 'Виберіть',
			'required' => 'Заповніть поле «%s».',
			'email'    => 'Перевірте адресу пошти: у ній має бути знак @ і домен.',
			'phone'    => 'Перевірте номер телефону: у ньому замало цифр.',
			'links'    => 'Приберіть посилання з повідомлення, і форма надішлеться.',
			'often'    => 'З вашої адреси вже надійшло кілька заявок. Спробуйте за 10 хвилин або зателефонуйте.',
			'old'      => 'Сторінка відкрита надто довго. Оновіть її та надішліть форму ще раз.',
			'failed'   => 'Форму не надіслано. Перевірте поля й спробуйте ще раз.',
		),
		'en' => array(
			'choose'   => 'Choose',
			'required' => 'Fill in “%s”.',
			'email'    => 'Check the email address: it needs an @ sign and a domain.',
			'phone'    => 'Check the phone number: it has too few digits.',
			'links'    => 'Remove the links from the message and send the form again.',
			'often'    => 'Several requests already came from your address. Try again in 10 minutes or call us.',
			'old'      => 'This page was open for too long. Reload it and send the form again.',
			'failed'   => 'The form was not sent. Check the fields and try again.',
		),
		'es' => array(
			'choose'   => 'Elija',
			'required' => 'Complete el campo «%s».',
			'email'    => 'Revise el correo: debe tener el signo @ y un dominio.',
			'phone'    => 'Revise el teléfono: faltan dígitos.',
			'links'    => 'Quite los enlaces del mensaje y vuelva a enviarlo.',
			'often'    => 'Ya recibimos varias solicitudes desde su dirección. Inténtelo en 10 minutos o llámenos.',
			'old'      => 'La página estuvo abierta demasiado tiempo. Recárguela y envíe el formulario otra vez.',
			'failed'   => 'El formulario no se envió. Revise los campos e inténtelo de nuevo.',
		),
	);
	$set = isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];
	return $set[ $key ];
}

/* ---------- receiving ---------- */

/**
 * Checks a request. Returns WP_Error with a text for the visitor, or clean values.
 * A robot (filled trap, too fast) gets the error code "robot" and sees a usual success message.
 */
function sl_check( $in ) {
	$forms = sl_forms();
	$form  = isset( $in['form'] ) ? sanitize_key( $in['form'] ) : '';
	$lang  = isset( $in['lang'] ) ? sanitize_key( $in['lang'] ) : '';
	if ( empty( $forms[ $form ] ) ) {
		return new WP_Error( 'form', sl_text( 'failed', $lang ) );
	}
	if ( ! empty( $in['website'] ) ) {
		return new WP_Error( 'robot', '' );
	}
	$age = sl_token_age( isset( $in['token'] ) ? $in['token'] : '' );
	if ( $age < 0 ) {
		return new WP_Error( 'old', sl_text( 'old', $lang ) );
	}
	if ( $age < SL_MIN ) {
		return new WP_Error( 'robot', '' );
	}
	$values = array();
	$raw    = isset( $in['f'] ) && is_array( $in['f'] ) ? $in['f'] : array();
	foreach ( $forms[ $form ]['fields'] as $name => $f ) {
		$type = isset( $f['type'] ) ? $f['type'] : 'text';
		$v    = isset( $raw[ $name ] ) && is_scalar( $raw[ $name ] ) ? (string) $raw[ $name ] : '';
		$v    = 'textarea' === $type ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		$v    = mb_substr( $v, 0, 'textarea' === $type ? 2000 : 200 );
		if ( ! empty( $f['required'] ) && '' === $v ) {
			return new WP_Error( 'required', sprintf( sl_text( 'required', $lang ), sl_label( $form, $name, $lang ) ) );
		}
		if ( '' !== $v && 'email' === $type && ! is_email( $v ) ) {
			return new WP_Error( 'email', sl_text( 'email', $lang ) );
		}
		if ( '' !== $v && 'tel' === $type && strlen( preg_replace( '/\D/', '', $v ) ) < 9 ) {
			return new WP_Error( 'phone', sl_text( 'phone', $lang ) );
		}
		if ( 'select' === $type && '' !== $v ) {
			if ( ! isset( $f['options'][ $v ] ) ) {
				return new WP_Error( 'select', sl_text( 'failed', $lang ) );
			}
			$v = $f['options'][ $v ];
		}
		if ( 'textarea' === $type && preg_match_all( '#https?://|www\.#i', $v ) > 1 ) {
			return new WP_Error( 'links', sl_text( 'links', $lang ) );
		}
		$values[ $name ] = $v;
	}
	return array( 'form' => $form, 'lang' => $lang, 'about' => sanitize_text_field( isset( $in['about'] ) ? mb_substr( (string) $in['about'], 0, 200 ) : '' ), 'values' => $values );
}

/** Name of a field in the language of the visitor. Saved requests always use the main language of the site. */
function sl_label( $form, $name, $lang ) {
	$before = ! empty( $GLOBALS['tl_second'] );
	if ( function_exists( 'tl_options' ) ) {
		$GLOBALS['tl_second'] = tl_options()['second'] === $lang;
	}
	$label                = sl_forms()[ $form ]['fields'][ $name ]['label'];
	$GLOBALS['tl_second'] = $before;
	return $label;
}

/** The address of the visitor is stored only as a hash and only for ten minutes. */
function sl_too_often() {
	$key = 'sl_' . substr( wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ), 0, 20 ); // phpcs:ignore WordPress.Security -- hashed.
	$n   = (int) get_transient( $key );
	if ( $n >= SL_LIMIT ) {
		return true;
	}
	set_transient( $key, $n + 1, SL_WINDOW );
	return false;
}

function sl_save( $lead ) {
	$c      = sl_forms()[ $lead['form'] ];
	$fields = array();
	foreach ( $lead['values'] as $name => $v ) {
		if ( '' !== $v ) {
			$fields[ $c['fields'][ $name ]['label'] ] = $v;
		}
	}
	$fields = apply_filters( 'site_leads_fields', $fields, $lead );
	$who    = isset( $lead['values']['name'] ) ? $lead['values']['name'] : '';
	$phone  = isset( $lead['values']['phone'] ) ? $lead['values']['phone'] : '';
	$mail   = isset( $lead['values']['email'] ) ? $lead['values']['email'] : '';
	$id     = wp_insert_post( wp_slash( array(
		'post_type'   => 'site_lead',
		'post_status' => 'private',
		'post_title'  => $who ? $who : $c['title'],
		'meta_input'  => array(
			'_form'   => $c['title'],
			'_about'  => $lead['about'],
			'_lang'   => $lead['lang'],
			'_phone'  => $phone,
			'_email'  => $mail,
			'_status' => 'new',
			'_fields' => $fields,
		),
	) ), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	sl_notify( $id, $c['title'], $lead, $fields, $mail );
	return $id;
}

function sl_notify( $id, $title, $lead, $fields, $mail ) {
	$o     = sl_options();
	$lines = array();
	foreach ( $fields as $label => $v ) {
		$lines[] = $label . ': ' . $v;
	}
	if ( $lead['about'] ) {
		array_unshift( $lines, $lead['about'], '' );
	}
	$lines[] = '';
	$lines[] = admin_url( 'post.php?post=' . $id . '&action=edit' );
	$head    = $mail ? array( 'Reply-To: ' . $mail ) : array();
	$sent    = $o['email'] && wp_mail( $o['email'], $title . ': ' . get_the_title( $id ), implode( "\n", $lines ), $head );
	update_post_meta( $id, '_mail', $sent ? 'ok' : 'no' );
	if ( $o['webhook'] ) {
		$r = wp_safe_remote_post( $o['webhook'], array(
			'timeout' => 6,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array( 'id' => $id, 'form' => $title, 'about' => $lead['about'], 'lang' => $lead['lang'], 'fields' => $fields ) ),
		) );
		$code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
		update_post_meta( $id, '_crm', $code >= 200 && $code < 300 ? 'ok' : 'no' );
	}
}

function sl_receive() {
	$in   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security -- public form: signed token, trap, limit; values are cleaned in sl_check.
	$json = isset( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( $_SERVER['HTTP_ACCEPT'], 'application/json' ); // phpcs:ignore WordPress.Security
	$form = isset( $in['form'] ) && is_scalar( $in['form'] ) ? sanitize_key( $in['form'] ) : '';
	$lead = sl_check( $in );
	if ( ! is_wp_error( $lead ) ) {
		$lead = sl_too_often() ? new WP_Error( 'often', sl_text( 'often', $lead['lang'] ) ) : sl_save( $lead );
	}
	$robot = is_wp_error( $lead ) && 'robot' === $lead->get_error_code();
	$ok    = $robot || ! is_wp_error( $lead );
	if ( $json ) {
		wp_send_json( array( 'ok' => $ok, 'message' => $ok ? '' : $lead->get_error_message() ), $ok ? 200 : 422 );
	}
	$back = wp_get_referer();
	$back = remove_query_arg( array( 'sent', 'failed' ), $back ? $back : get_option( 'home' ) );
	wp_safe_redirect( add_query_arg( $ok ? 'sent' : 'failed', $form, $back ) . '#sl-' . $form );
	exit;
}
add_action( 'admin_post_site_lead', 'sl_receive' );
add_action( 'admin_post_nopriv_site_lead', 'sl_receive' );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'site-leads', plugins_url( 'form.js', __FILE__ ), array(), '1.0.0', array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_style( 'site-leads', false, array(), '1.0.0' );
	wp_enqueue_style( 'site-leads' );
	wp_add_inline_style( 'site-leads', '.sl-trap{position:absolute!important;left:-9999px;width:1px;height:1px;overflow:hidden}' );
} );

/* ---------- admin: list ---------- */

add_filter( 'manage_site_lead_posts_columns', function () {
	return array(
		'cb'      => '<input type="checkbox">',
		'title'   => sl_admin( 'Ім’я', 'Name' ),
		'contact' => sl_admin( 'Контакт', 'Contact' ),
		'about'   => sl_admin( 'Про що', 'About' ),
		'status'  => sl_admin( 'Стан', 'Status' ),
		'sent'    => sl_admin( 'Лист і CRM', 'Email and CRM' ),
		'date'    => sl_admin( 'Коли', 'When' ),
	);
} );

add_action( 'manage_site_lead_posts_custom_column', function ( $col, $id ) {
	$m = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, $k, true );
	};
	if ( 'contact' === $col ) {
		if ( $m( '_phone' ) ) {
			echo '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $m( '_phone' ) ) ) . '">' . esc_html( $m( '_phone' ) ) . '</a><br>';
		}
		if ( $m( '_email' ) ) {
			echo '<a href="mailto:' . esc_attr( $m( '_email' ) ) . '">' . esc_html( $m( '_email' ) ) . '</a>';
		}
	} elseif ( 'about' === $col ) {
		echo esc_html( $m( '_form' ) ) . ( $m( '_about' ) ? '<br><strong>' . esc_html( $m( '_about' ) ) . '</strong>' : '' );
	} elseif ( 'status' === $col ) {
		$new = 'done' !== $m( '_status' );
		printf( '<a class="button button-small%s" href="%s">%s</a>', $new ? ' button-primary' : '', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sl_status&id=' . $id ), 'sl_status_' . $id ) ), esc_html( $new ? sl_admin( 'Нова', 'New' ) : sl_admin( 'Опрацьована', 'Done' ) ) );
	} elseif ( 'sent' === $col ) {
		$mail = 'ok' === $m( '_mail' ) ? sl_admin( 'лист надіслано', 'email sent' ) : sl_admin( 'лист не надіслано', 'email not sent' );
		$crm  = $m( '_crm' ) ? ( 'ok' === $m( '_crm' ) ? sl_admin( 'у CRM', 'in the CRM' ) : sl_admin( 'CRM не відповіла', 'the CRM did not answer' ) ) : '';
		echo esc_html( $mail ) . ( $crm ? '<br>' . esc_html( $crm ) : '' );
	}
}, 10, 2 );

add_action( 'admin_post_sl_status', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'sl_status_' . $id );
	if ( 'site_lead' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html( sl_admin( 'Немає доступу до цієї заявки.', 'You have no access to this request.' ) ), '', array( 'response' => 403 ) );
	}
	update_post_meta( $id, '_status', 'done' === get_post_meta( $id, '_status', true ) ? 'new' : 'done' );
	wp_safe_redirect( admin_url( 'edit.php?post_type=site_lead' ) );
	exit;
} );

add_action( 'add_meta_boxes_site_lead', function () {
	add_meta_box( 'sl-data', sl_admin( 'Що написав клієнт', 'What the client wrote' ), function ( $post ) {
		echo '<table class="widefat striped"><tbody>';
		$about = get_post_meta( $post->ID, '_about', true );
		if ( $about ) {
			echo '<tr><th>' . esc_html( sl_admin( 'Про що', 'About' ) ) . '</th><td>' . esc_html( $about ) . '</td></tr>';
		}
		foreach ( (array) get_post_meta( $post->ID, '_fields', true ) as $label => $v ) {
			echo '<tr><th style="width:240px">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}, 'site_lead', 'normal', 'high' );
} );

/* ---------- admin: export and settings ---------- */

add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'site_lead' === $type ) {
		printf( '<a class="button" style="margin:0 8px 0 0" href="%s">%s</a>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sl_export' ), 'sl_export' ) ), esc_html( sl_admin( 'Завантажити таблицею', 'Download as a table' ) ) );
	}
} );

/** A cell that starts with = + - @ would run as a formula in Excel. */
function sl_cell( $v ) {
	$v = (string) $v;
	return preg_match( '/^[=+\-@\t\r]/', $v ) && ! preg_match( '/^\+[\d\s()\-]+$/', $v ) ? "'" . $v : $v;
}

function sl_export_rows() {
	$rows = array( array( '№', sl_admin( 'Коли', 'When' ), sl_admin( 'Стан', 'Status' ), sl_admin( 'Форма', 'Form' ), sl_admin( 'Про що', 'About' ), sl_admin( 'Ім’я', 'Name' ), sl_admin( 'Телефон', 'Phone' ), sl_admin( 'Пошта', 'Email' ), sl_admin( 'Усі відповіді', 'All answers' ) ) );
	foreach ( get_posts( array( 'post_type' => 'site_lead', 'post_status' => 'private', 'numberposts' => -1 ) ) as $p ) {
		$all = array();
		foreach ( (array) get_post_meta( $p->ID, '_fields', true ) as $k => $v ) {
			$all[] = $k . ': ' . $v;
		}
		$rows[] = array_map( 'sl_cell', array( $p->ID, get_the_date( 'Y-m-d H:i', $p ), 'done' === $p->_status ? sl_admin( 'опрацьована', 'done' ) : sl_admin( 'нова', 'new' ), $p->_form, $p->_about, $p->post_title, $p->_phone, $p->_email, implode( '; ', $all ) ) );
	}
	return $rows;
}

add_action( 'admin_post_sl_export', function () {
	check_admin_referer( 'sl_export' );
	if ( ! current_user_can( 'edit_others_pages' ) ) {
		wp_die( esc_html( sl_admin( 'Немає доступу до заявок.', 'You have no access to requests.' ) ), '', array( 'response' => 403 ) );
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="requests-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	foreach ( sl_export_rows() as $row ) {
		fputcsv( $out, $row, ';', '"', '' );
	}
	exit;
} );

add_action( 'admin_init', function () {
	register_setting( 'site_leads', 'site_leads', array(
		'sanitize_callback' => function ( $in ) {
			return array( 'email' => sanitize_email( isset( $in['email'] ) ? $in['email'] : '' ), 'webhook' => esc_url_raw( isset( $in['webhook'] ) ? $in['webhook'] : '', array( 'https' ) ) );
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=site_lead', sl_admin( 'Куди надсилати', 'Where to send' ), sl_admin( 'Куди надсилати', 'Where to send' ), 'manage_options', 'site-leads', function () {
		$o = sl_options();
		echo '<div class="wrap"><h1>' . esc_html( sl_admin( 'Куди надсилати заявки', 'Where to send requests' ) ) . '</h1><form method="post" action="options.php">';
		settings_fields( 'site_leads' );
		echo '<table class="form-table"><tr><th><label for="sl-e">' . esc_html( sl_admin( 'Пошта менеджера', 'Email of the manager' ) ) . '</label></th><td><input id="sl-e" type="email" class="regular-text" name="site_leads[email]" value="' . esc_attr( $o['email'] ) . '"></td></tr>';
		echo '<tr><th><label for="sl-w">' . esc_html( sl_admin( 'Адреса CRM (webhook)', 'CRM address (webhook)' ) ) . '</label></th><td><input id="sl-w" type="url" class="regular-text" placeholder="https://" name="site_leads[webhook]" value="' . esc_attr( $o['webhook'] ) . '"><p class="description">' . esc_html( sl_admin( 'Необов’язково. Кожна заявка надійде сюди у форматі JSON: так підключають Make, Zapier або CRM.', 'Optional. Each request is sent here as JSON: this is how Make, Zapier or a CRM are connected.' ) ) . '</p></td></tr></table>';
		submit_button();
		echo '</form></div>';
	} );
} );
