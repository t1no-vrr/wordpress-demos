<?php
/**
 * Plugin Name: Catalog Prices
 * Description: Catalogue without a cart: machines with specifications, and price updates from an Excel or CSV file with a check before saving and an undo.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Roman Verezumskyi
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-cp-table.php';

function cp_admin( $uk, $en ) {
	return 0 === strpos( get_user_locale(), 'uk' ) ? $uk : $en;
}

/** Specification fields: key => [ label uk, label en, unit uk, unit en ]. */
function cp_specs() {
	return array(
		'capacity' => array( 'Вантажопідйомність', 'Load capacity', 'кг', 'kg' ),
		'lift'     => array( 'Висота підйому', 'Lifting height', 'мм', 'mm' ),
		'forks'    => array( 'Довжина вил', 'Fork length', 'мм', 'mm' ),
		'width'    => array( 'Ширина за вилами', 'Width over forks', 'мм', 'mm' ),
		'engine'   => array( 'Двигун', 'Engine', '', '' ),
		'weight'   => array( 'Власна вага', 'Own weight', 'кг', 'kg' ),
		'warranty' => array( 'Гарантія', 'Warranty', 'міс.', 'months' ),
	);
}

/** Price fields: key => [ label uk, label en, words that a column title may contain ]. */
function cp_prices() {
	return array(
		'price' => array( 'Ціна, грн', 'Price, UAH' ),
		'old'   => array( 'Стара ціна, грн', 'Old price, UAH' ),
		'promo' => array( 'Ціна з промокодом, грн', 'Price with a promo code, UAH' ),
	);
}

add_action( 'init', function () {
	register_post_type( 'machine', array(
		'labels'       => array(
			'name'          => cp_admin( 'Техніка', 'Machines' ),
			'singular_name' => cp_admin( 'Товар', 'Machine' ),
			'add_new_item'  => cp_admin( 'Новий товар', 'New machine' ),
			'edit_item'     => cp_admin( 'Змінити товар', 'Edit machine' ),
		),
		'public'       => true,
		'has_archive'  => 'tekhnika',
		'rewrite'      => array( 'slug' => 'tekhnika', 'with_front' => false ),
		'menu_icon'    => 'dashicons-car',
		'menu_position' => 4,
		'show_in_rest' => true,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
	) );
	register_taxonomy( 'machine_type', 'machine', array(
		'labels'            => array( 'name' => cp_admin( 'Розділи', 'Sections' ), 'singular_name' => cp_admin( 'Розділ', 'Section' ) ),
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'rozdil', 'with_front' => false ),
	) );
} );

function cp_get( $id, $key ) {
	return (string) get_post_meta( $id, '_cp_' . $key, true );
}

/* ---------- card of a machine ---------- */

add_action( 'add_meta_boxes_machine', function () {
	add_meta_box( 'cp', cp_admin( 'Ціна й характеристики', 'Price and specifications' ), 'cp_box', 'machine', 'normal', 'high' );
} );

function cp_box( $post ) {
	wp_nonce_field( 'cp_save', 'cp_nonce' );
	$row = function ( $key, $label, $type = 'text' ) use ( $post ) {
		printf( '<tr><th><label for="cp-%1$s">%2$s</label></th><td><input id="cp-%1$s" type="%3$s" step="any" min="0" class="regular-text" name="cp[%1$s]" value="%4$s"></td></tr>', esc_attr( $key ), esc_html( $label ), esc_attr( $type ), esc_attr( cp_get( $post->ID, $key ) ) );
	};
	echo '<table class="form-table">';
	$row( 'sku', cp_admin( 'Артикул', 'SKU' ) );
	foreach ( cp_prices() as $k => $l ) {
		$row( $k, cp_admin( $l[0], $l[1] ), 'number' );
	}
	foreach ( cp_specs() as $k => $l ) {
		$row( $k, cp_admin( $l[0], $l[1] ) . ( $l[2] ? ', ' . cp_admin( $l[2], $l[3] ) : '' ), 'engine' === $k ? 'text' : 'number' );
	}
	$row( 'engine_en', cp_admin( 'Двигун, англійською', 'Engine, in English' ) );
	printf( '<tr><th>%s</th><td><label><input type="checkbox" name="cp[stock]" value="1"%s> %s</label></td></tr></table>', esc_html( cp_admin( 'Наявність', 'Stock' ) ), checked( cp_get( $post->ID, 'stock' ), '1', false ), esc_html( cp_admin( 'є на складі', 'in stock' ) ) );
}

add_action( 'save_post_machine', function ( $id ) {
	if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! isset( $_POST['cp_nonce'], $_POST['cp'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['cp_nonce'] ), 'cp_save' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['cp'] ) );
	foreach ( array( 'sku', 'engine', 'engine_en' ) as $k ) {
		update_post_meta( $id, '_cp_' . $k, wp_slash( isset( $in[ $k ] ) ? $in[ $k ] : '' ) );
	}
	foreach ( array_merge( array_keys( cp_prices() ), array_diff( array_keys( cp_specs() ), array( 'engine' ) ) ) as $k ) {
		$n = cp_number( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		update_post_meta( $id, '_cp_' . $k, null === $n ? '' : $n );
	}
	update_post_meta( $id, '_cp_stock', empty( $in['stock'] ) ? '0' : '1' );
} );

/* ---------- numbers ---------- */

/** "12 500,50 грн", "12,500.50", "12500" → 12500.5. Returns null when it is not a price. */
function cp_number( $v ) {
	$v = preg_replace( '/[\s\x{00A0}\x{202F}\'’]|грн\.?|uah|₴/iu', '', (string) $v );
	if ( '' === $v || ! preg_match( '/^\d[\d.,]*$/', $v ) ) {
		return null;
	}
	$dot   = strrpos( $v, '.' );
	$comma = strrpos( $v, ',' );
	if ( false !== $dot && false !== $comma ) {
		$v = $dot > $comma ? str_replace( ',', '', $v ) : str_replace( ',', '.', str_replace( '.', '', $v ) );
	} elseif ( false !== $comma || false !== $dot ) {
		$sep  = false !== $comma ? ',' : '.';
		$part = explode( $sep, $v );
		// 12,500 and 12.500.000 are thousands; 12,5 and 12,50 are a fraction.
		$v = count( $part ) > 2 || 3 === strlen( end( $part ) ) ? implode( '', $part ) : implode( '.', $part );
	}
	return is_numeric( $v ) ? round( (float) $v, 2 ) : null;
}

function cp_format( $n ) {
	return '' === (string) $n ? '' : number_format( (float) $n, floor( (float) $n ) == (float) $n ? 0 : 2, ',', "\u{00A0}" ); // phpcs:ignore Universal.Operators.StrictComparisons
}

/* ---------- price update ---------- */

/** Which column holds what, by the titles in the first rows. */
function cp_columns( $rows ) {
	$words = array(
		'sku'   => '/^(артикул|арт\.?|код( товару)?|sku|code|article)$/iu',
		'promo' => '/промо|promo/iu',
		'old'   => '/стара|старая|old|без знижки/iu',
		'price' => '/ціна|цена|price|вартість/iu',
	);
	foreach ( array_slice( $rows, 0, 10, true ) as $i => $row ) {
		$found = array();
		foreach ( $row as $c => $title ) {
			foreach ( $words as $key => $re ) {
				if ( ! isset( $found[ $key ] ) && preg_match( $re, trim( (string) $title ) ) ) {
					$found[ $key ] = $c;
					break;
				}
			}
		}
		if ( isset( $found['sku'] ) && count( $found ) > 1 ) {
			return array( 'row' => $i, 'map' => $found );
		}
	}
	return null;
}

/** Compares the file with the catalogue. Nothing is changed here. */
function cp_compare( $rows ) {
	$head = cp_columns( $rows );
	if ( ! $head ) {
		return new WP_Error( 'columns', cp_admin( 'У файлі немає потрібних колонок. Назвіть одну «Артикул», а другу «Ціна».', 'The file has no needed columns. Name one “SKU” and the other “Price”.' ) );
	}
	$ids = array();
	foreach ( get_posts( array( 'post_type' => 'machine', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		$ids[ mb_strtolower( cp_get( $id, 'sku' ) ) ] = $id;
	}
	$out = array( 'change' => array(), 'same' => 0, 'missing' => array(), 'wrong' => array() );
	$seen = array();
	foreach ( $rows as $i => $row ) {
		$sku = isset( $row[ $head['map']['sku'] ] ) ? trim( (string) $row[ $head['map']['sku'] ] ) : '';
		if ( $i <= $head['row'] || '' === $sku ) {
			continue;
		}
		$key = mb_strtolower( $sku );
		if ( isset( $seen[ $key ] ) ) {
			$out['wrong'][] = array( $i + 1, $sku, cp_admin( 'артикул повторюється у файлі', 'the SKU is repeated in the file' ) );
			continue;
		}
		$seen[ $key ] = true;
		if ( ! isset( $ids[ $key ] ) ) {
			$out['missing'][] = array( $i + 1, $sku );
			continue;
		}
		$id  = $ids[ $key ];
		$new = array();
		foreach ( array_keys( cp_prices() ) as $k ) {
			if ( ! isset( $head['map'][ $k ] ) ) {
				continue;
			}
			$raw = isset( $row[ $head['map'][ $k ] ] ) ? trim( (string) $row[ $head['map'][ $k ] ] ) : '';
			$n   = cp_number( $raw );
			if ( '' === $raw && 'price' !== $k ) {
				$n = ''; // An empty old price or promo price removes it.
			} elseif ( null === $n || $n <= 0 ) {
				$out['wrong'][] = array( $i + 1, $sku, sprintf( cp_admin( 'не ціна: «%s»', 'not a price: “%s”' ), $raw ) );
				continue 2;
			}
			$now = cp_get( $id, $k );
			if ( (string) $n !== (string) ( '' === $now ? '' : (float) $now ) ) {
				$new[ $k ] = array( $now, $n );
			}
		}
		if ( $new ) {
			$out['change'][ $id ] = $new;
		} else {
			$out['same']++;
		}
	}
	return $out;
}

/** Saves new prices and remembers the old ones. */
function cp_apply( $change ) {
	$undo = array();
	foreach ( $change as $id => $fields ) {
		foreach ( $fields as $k => $pair ) {
			$undo[ $id ][ $k ] = cp_get( $id, $k );
			update_post_meta( $id, '_cp_' . $k, $pair[1] );
		}
	}
	update_option( 'cp_undo', array( 'when' => time(), 'data' => $undo ), false );
	return count( $undo );
}

function cp_undo() {
	$u = get_option( 'cp_undo' );
	if ( empty( $u['data'] ) ) {
		return 0;
	}
	foreach ( $u['data'] as $id => $fields ) {
		foreach ( $fields as $k => $v ) {
			update_post_meta( $id, '_cp_' . $k, $v );
		}
	}
	delete_option( 'cp_undo' );
	return count( $u['data'] );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=machine', cp_admin( 'Оновити ціни', 'Update prices' ), cp_admin( 'Оновити ціни', 'Update prices' ), 'edit_others_posts', 'cp-prices', 'cp_page' );
} );

function cp_page_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=machine&page=cp-prices' ) );
}

function cp_page() {
	$note = get_transient( 'cp_note_' . get_current_user_id() );
	delete_transient( 'cp_note_' . get_current_user_id() );
	$plan = get_transient( 'cp_plan_' . get_current_user_id() );
	$undo = get_option( 'cp_undo' );
	$act  = esc_url( admin_url( 'admin-post.php' ) );
	echo '<div class="wrap"><h1>' . esc_html( cp_admin( 'Оновити ціни з файлу', 'Update prices from a file' ) ) . '</h1>';
	if ( $note ) {
		printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $note[0] ), esc_html( $note[1] ) );
	}
	echo '<p style="max-width:70ch">' . esc_html( cp_admin( 'Завантажте файл Excel (.xlsx) або CSV. Потрібні колонки «Артикул» і «Ціна», а «Стара ціна» та «Промо» за бажанням. Спочатку побачите, що зміниться, і лише тоді збережете.', 'Upload an Excel (.xlsx) or a CSV file. It needs the columns “SKU” and “Price”; “Old price” and “Promo” are optional. First you see what will change, and only then you save.' ) ) . '</p>';
	echo '<form method="post" enctype="multipart/form-data" action="' . $act . '"><input type="hidden" name="action" value="cp_upload">'; // phpcs:ignore WordPress.Security.EscapeOutput
	wp_nonce_field( 'cp_upload' );
	echo '<input type="file" name="file" accept=".xlsx,.csv" required> <button class="button button-primary">' . esc_html( cp_admin( 'Перевірити файл', 'Check the file' ) ) . '</button> ';
	echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cp_example' ), 'cp_example' ) ) . '">' . esc_html( cp_admin( 'Завантажити поточні ціни', 'Download current prices' ) ) . '</a></form>';
	if ( $plan ) {
		cp_plan_table( $plan, $act );
	}
	if ( ! empty( $undo['data'] ) ) {
		echo '<hr><form method="post" action="' . $act . '"><input type="hidden" name="action" value="cp_undo">'; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_nonce_field( 'cp_undo' );
		echo '<p>' . esc_html( sprintf( cp_admin( 'Останнє оновлення: %1$s, товарів: %2$d.', 'Last update: %1$s, machines: %2$d.' ), wp_date( 'd.m.Y H:i', $undo['when'] ), count( $undo['data'] ) ) ) . ' <button class="button">' . esc_html( cp_admin( 'Повернути попередні ціни', 'Restore previous prices' ) ) . '</button></p></form>';
	}
	echo '</div>';
}

function cp_plan_table( $plan, $act ) {
	printf( '<h2>%s</h2>', esc_html( sprintf( cp_admin( 'Зміниться: %1$d. Без змін: %2$d. Не знайдено: %3$d. З помилкою: %4$d.', 'Will change: %1$d. Same: %2$d. Not found: %3$d. With an error: %4$d.' ), count( $plan['change'] ), $plan['same'], count( $plan['missing'] ), count( $plan['wrong'] ) ) ) );
	if ( $plan['change'] ) {
		echo '<table class="widefat striped" style="max-width:960px"><thead><tr><th>' . esc_html( cp_admin( 'Артикул', 'SKU' ) ) . '</th><th>' . esc_html( cp_admin( 'Товар', 'Machine' ) ) . '</th><th>' . esc_html( cp_admin( 'Що', 'What' ) ) . '</th><th>' . esc_html( cp_admin( 'Було', 'Was' ) ) . '</th><th>' . esc_html( cp_admin( 'Стане', 'Will be' ) ) . '</th><th>%</th></tr></thead><tbody>';
		foreach ( $plan['change'] as $id => $fields ) {
			foreach ( $fields as $k => $pair ) {
				$l   = cp_prices()[ $k ];
				$pct = (float) $pair[0] > 0 && '' !== $pair[1] ? ( (float) $pair[1] / (float) $pair[0] - 1 ) * 100 : null;
				printf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><strong>%s</strong></td><td>%s%s</td></tr>', esc_html( cp_get( $id, 'sku' ) ), esc_html( get_the_title( $id ) ), esc_html( cp_admin( $l[0], $l[1] ) ), esc_html( '' === $pair[0] ? '–' : cp_format( $pair[0] ) ), esc_html( '' === $pair[1] ? '–' : cp_format( $pair[1] ) ), esc_html( null === $pct ? '' : sprintf( '%+.1f', $pct ) ), null !== $pct && abs( $pct ) > 30 ? ' ⚠ ' . esc_html( cp_admin( 'перевірте', 'check it' ) ) : '' );
			}
		}
		echo '</tbody></table>';
	}
	foreach ( $plan['missing'] as $m ) {
		echo '<p>' . esc_html( sprintf( cp_admin( 'Рядок %1$d: артикула %2$s немає в каталозі, пропускаємо.', 'Row %1$d: SKU %2$s is not in the catalogue, skipped.' ), $m[0], $m[1] ) ) . '</p>';
	}
	foreach ( $plan['wrong'] as $w ) {
		echo '<p>' . esc_html( sprintf( cp_admin( 'Рядок %1$d, %2$s: %3$s, пропускаємо.', 'Row %1$d, %2$s: %3$s, skipped.' ), $w[0], $w[1], $w[2] ) ) . '</p>';
	}
	if ( $plan['change'] ) {
		echo '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="cp_apply">'; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_nonce_field( 'cp_apply' );
		echo '<p><button class="button button-primary button-hero">' . esc_html( cp_admin( 'Зберегти нові ціни', 'Save new prices' ) ) . '</button></p></form>';
	}
}

/** Common guard for all actions of the page. */
function cp_guard( $action ) {
	check_admin_referer( $action );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html( cp_admin( 'Немає права змінювати ціни.', 'You may not change prices.' ) ), '', array( 'response' => 403 ) );
	}
}

function cp_back( $type, $text ) {
	set_transient( 'cp_note_' . get_current_user_id(), array( $type, $text ), 60 );
	wp_safe_redirect( cp_page_url() );
	exit;
}

add_action( 'admin_post_cp_upload', function () {
	cp_guard( 'cp_upload' );
	delete_transient( 'cp_plan_' . get_current_user_id() );
	$f = isset( $_FILES['file'] ) ? $_FILES['file'] : null; // phpcs:ignore WordPress.Security -- checked below, the file is only read.
	if ( ! $f || UPLOAD_ERR_OK !== $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
		cp_back( 'error', cp_admin( 'Файл не завантажився. Спробуйте ще раз.', 'The file was not uploaded. Try again.' ) );
	}
	$rows = CP_Table::read( $f['tmp_name'], $f['name'] );
	$plan = is_wp_error( $rows ) ? $rows : cp_compare( $rows );
	if ( is_wp_error( $plan ) ) {
		cp_back( 'error', $plan->get_error_message() );
	}
	set_transient( 'cp_plan_' . get_current_user_id(), $plan, HOUR_IN_SECONDS );
	cp_back( 'info', cp_admin( 'Файл прочитано. Перевірте зміни нижче: ціни ще не збережено.', 'The file is read. Check the changes below: prices are not saved yet.' ) );
} );

add_action( 'admin_post_cp_apply', function () {
	cp_guard( 'cp_apply' );
	$plan = get_transient( 'cp_plan_' . get_current_user_id() );
	if ( empty( $plan['change'] ) ) {
		cp_back( 'error', cp_admin( 'Перевірка застаріла. Завантажте файл ще раз.', 'The check is out of date. Upload the file again.' ) );
	}
	delete_transient( 'cp_plan_' . get_current_user_id() );
	cp_back( 'success', sprintf( cp_admin( 'Ціни збережено. Оновлено товарів: %d.', 'Prices are saved. Machines updated: %d.' ), cp_apply( $plan['change'] ) ) );
} );

add_action( 'admin_post_cp_undo', function () {
	cp_guard( 'cp_undo' );
	cp_back( 'success', sprintf( cp_admin( 'Попередні ціни повернуто. Товарів: %d.', 'Previous prices are restored. Machines: %d.' ), cp_undo() ) );
} );

add_action( 'admin_post_cp_example', function () {
	cp_guard( 'cp_example' );
	$rows = array( array( cp_admin( 'Артикул', 'SKU' ), cp_admin( 'Товар', 'Machine' ), cp_admin( 'Ціна', 'Price' ), cp_admin( 'Стара ціна', 'Old price' ), cp_admin( 'Промо', 'Promo' ) ) );
	foreach ( get_posts( array( 'post_type' => 'machine', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $p ) {
		$rows[] = array( cp_get( $p->ID, 'sku' ), $p->post_title, cp_get( $p->ID, 'price' ), cp_get( $p->ID, 'old' ), cp_get( $p->ID, 'promo' ) );
	}
	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="prices.xlsx"' );
	echo CP_Table::xlsx( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput -- a binary file.
	exit;
} );
