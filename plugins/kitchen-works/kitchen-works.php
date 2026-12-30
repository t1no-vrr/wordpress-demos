<?php
/**
 * Plugin Name: Kitchen Works
 * Description: Gallery of finished kitchens that a manager fills in without a programmer, and a step-by-step price estimate with rates from the admin area.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Roman Verezumskyi
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

function kw_admin( $uk, $en ) {
	return 0 === strpos( get_user_locale(), 'uk' ) ? $uk : $en;
}
function kw_t( $uk, $en ) {
	return function_exists( 'tl_t' ) ? tl_t( $uk, $en ) : $uk;
}

/** Fields of a finished kitchen. Fields with true have a second value for the English page. */
function kw_fields() {
	return array(
		'city'   => array( 'Місто', 'City', true ),
		'shape'  => array( 'Планування', 'Layout', true ),
		'fronts' => array( 'Фасади', 'Fronts', true ),
		'top'    => array( 'Стільниця', 'Worktop', true ),
		'fittings' => array( 'Фурнітура', 'Fittings', true ),
		'length' => array( 'Довжина, м', 'Length, m', false ),
		'days'   => array( 'Виготовлення, днів', 'Made in, days', false ),
	);
}

function kw_get( $id, $key ) {
	$f = kw_fields();
	if ( ! empty( $f[ $key ][2] ) && function_exists( 'tl_is_second' ) && tl_is_second() ) {
		$v = (string) get_post_meta( $id, '_kw_' . $key . '_en', true );
		if ( '' !== $v ) {
			return $v;
		}
	}
	return (string) get_post_meta( $id, '_kw_' . $key, true );
}

add_action( 'init', function () {
	register_post_type( 'kitchen', array(
		'labels'        => array(
			'name'               => kw_admin( 'Наші кухні', 'Our kitchens' ),
			'singular_name'      => kw_admin( 'Кухня', 'Kitchen' ),
			'add_new'            => kw_admin( 'Додати кухню', 'Add a kitchen' ),
			'add_new_item'       => kw_admin( 'Нова кухня', 'New kitchen' ),
			'edit_item'          => kw_admin( 'Змінити кухню', 'Edit the kitchen' ),
			'featured_image'     => kw_admin( 'Обкладинка', 'Cover' ),
			'set_featured_image' => kw_admin( 'Вибрати обкладинку', 'Choose a cover' ),
		),
		'public'        => true,
		'has_archive'   => 'kukhni',
		'rewrite'       => array( 'slug' => 'kukhni', 'with_front' => false ),
		'menu_icon'     => 'dashicons-format-gallery',
		'menu_position' => 4,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		// The simple editor on purpose: name, text, fields, photos, one button.
		'show_in_rest'  => false,
	) );
} );

add_filter( 'enter_title_here', function ( $t, $post ) {
	return 'kitchen' === $post->post_type ? kw_admin( 'Наприклад: Зелена кухня з островом', 'For example: Green kitchen with an island' ) : $t;
}, 10, 2 );

add_action( 'add_meta_boxes_kitchen', function () {
	add_meta_box( 'kw', kw_admin( 'Про кухню', 'About the kitchen' ), 'kw_box', 'kitchen', 'normal', 'high' );
	add_meta_box( 'kw-photos', kw_admin( 'Інші фото', 'More photos' ), 'kw_photos_box', 'kitchen', 'normal', 'high' );
} );

function kw_box( $post ) {
	wp_nonce_field( 'kw_save', 'kw_nonce' );
	echo '<table class="form-table"><thead><tr><th></th><td><strong>' . esc_html( kw_admin( 'Українською', 'In Ukrainian' ) ) . '</strong></td><td><strong>' . esc_html( kw_admin( 'Англійською', 'In English' ) ) . '</strong></td></tr></thead>';
	foreach ( kw_fields() as $k => $f ) {
		printf( '<tr><th><label for="kw-%1$s">%2$s</label></th><td><input id="kw-%1$s" class="widefat" name="kw[%1$s]" value="%3$s"></td><td>', esc_attr( $k ), esc_html( kw_admin( $f[0], $f[1] ) ), esc_attr( get_post_meta( $post->ID, '_kw_' . $k, true ) ) );
		if ( $f[2] ) {
			printf( '<input class="widefat" aria-label="%1$s" name="kw[%2$s_en]" value="%3$s">', esc_attr( $f[1] ), esc_attr( $k ), esc_attr( get_post_meta( $post->ID, '_kw_' . $k . '_en', true ) ) );
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

function kw_photos( $id ) {
	return array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, '_kw_photos', true ) ) ) );
}

function kw_photos_box( $post ) {
	$ids = kw_photos( $post->ID );
	echo '<div id="kw-list" style="display:flex;flex-wrap:wrap;gap:8px">';
	foreach ( $ids as $id ) {
		echo wp_get_attachment_image( $id, array( 120, 90 ) );
	}
	echo '</div><input type="hidden" id="kw-ids" name="kw[photos]" value="' . esc_attr( implode( ',', $ids ) ) . '"><p><button type="button" class="button" id="kw-pick">' . esc_html( kw_admin( 'Вибрати фото', 'Choose photos' ) ) . '</button></p>';
}

add_action( 'admin_enqueue_scripts', function () {
	$s = get_current_screen();
	if ( $s && 'kitchen' === $s->post_type && 'post' === $s->base ) {
		wp_enqueue_media();
		wp_enqueue_script( 'kw-admin', plugins_url( 'admin.js', __FILE__ ), array(), '1.0.0', true );
	}
} );

add_action( 'save_post_kitchen', function ( $id ) {
	if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! isset( $_POST['kw_nonce'], $_POST['kw'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['kw_nonce'] ), 'kw_save' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['kw'] ) );
	foreach ( kw_fields() as $k => $f ) {
		update_post_meta( $id, '_kw_' . $k, wp_slash( isset( $in[ $k ] ) ? $in[ $k ] : '' ) );
		if ( $f[2] ) {
			update_post_meta( $id, '_kw_' . $k . '_en', wp_slash( isset( $in[ $k . '_en' ] ) ? $in[ $k . '_en' ] : '' ) );
		}
	}
	update_post_meta( $id, '_kw_photos', implode( ',', array_filter( array_map( 'absint', explode( ',', isset( $in['photos'] ) ? $in['photos'] : '' ) ) ) ) );
} );

/* ---------- estimate ---------- */

/** Rates in hryvnias. Example figures; the owner changes them on the page “Rates”. */
function kw_rates() {
	return wp_parse_args( (array) get_option( 'kw_rates', array() ), array(
		'film'     => 14000,
		'paint'    => 19500,
		'veneer'   => 26000,
		'laminate' => 2600,
		'solid'    => 6200,
		'quartz'   => 11500,
		'corner'   => 9000,
		'island'   => 42000,
		'spread'   => 12,
	) );
}

function kw_steps() {
	return array(
		'shape'  => array( kw_t( 'Як стоятиме кухня?', 'How will the kitchen stand?' ), array(
			'straight' => array( kw_t( 'В один ряд', 'In one row' ), '' ),
			'corner'   => array( kw_t( 'Кутом', 'In a corner' ), '' ),
			'island'   => array( kw_t( 'В один ряд з островом', 'In one row with an island' ), '' ),
		) ),
		'length' => array( kw_t( 'Яка довжина вздовж стін?', 'How long is it along the walls?' ), null ),
		'fronts' => array( kw_t( 'Які фасади?', 'Which fronts?' ), array(
			'film'   => array( kw_t( 'МДФ у плівці', 'MDF in film' ), kw_t( 'Найдоступніші, багато кольорів', 'The most affordable, many colours' ) ),
			'paint'  => array( kw_t( 'Фарбований МДФ', 'Painted MDF' ), kw_t( 'Будь-який колір, можна перефарбувати', 'Any colour, can be repainted' ) ),
			'veneer' => array( kw_t( 'Шпон дуба чи горіха', 'Oak or walnut veneer' ), kw_t( 'Справжнє дерево зверху', 'Real wood on top' ) ),
		) ),
		'top'    => array( kw_t( 'Яка стільниця?', 'Which worktop?' ), array(
			'laminate' => array( kw_t( 'Ламінат', 'Laminate' ), kw_t( 'Легко доглядати', 'Easy to care for' ) ),
			'solid'    => array( kw_t( 'Масив дуба', 'Solid oak' ), kw_t( 'Раз на рік оновлюють олією', 'Oiled once a year' ) ),
			'quartz'   => array( kw_t( 'Кварц', 'Quartz' ), kw_t( 'Не боїться плям і ножа', 'Resists stains and knives' ) ),
		) ),
	);
}

/** From and to, in hryvnias. The same formula is in quiz.js; the test compares them. */
function kw_estimate( $shape, $length, $fronts, $top ) {
	$r = kw_rates();
	$l = max( 1.5, min( 12, (float) $length ) );
	$v = $l * ( $r[ $fronts ] + $r[ $top ] ) + ( 'corner' === $shape ? $r['corner'] : 0 ) + ( 'island' === $shape ? $r['island'] : 0 );
	$s = $r['spread'] / 100;
	return array( (int) ( round( $v * ( 1 - $s ) / 1000 ) * 1000 ), (int) ( round( $v * ( 1 + $s ) / 1000 ) * 1000 ) );
}

add_filter( 'site_leads_forms', function ( $forms ) {
	$opt = function ( $step ) {
		return array_map( function ( $o ) {
			return $o[0];
		}, kw_steps()[ $step ][1] );
	};
	$forms['estimate'] = array(
		'title'  => kw_t( 'Розрахунок кухні', 'Kitchen estimate' ),
		'button' => kw_t( 'Надіслати на розрахунок', 'Send for an estimate' ),
		'thanks' => kw_t( 'Надіслано. Дизайнер зателефонує в робочий день і домовиться про замір.', 'Sent. A designer will call you on a working day and arrange the measuring.' ),
		'fields' => array(
			'shape'  => array( 'label' => kw_t( 'Планування', 'Layout' ), 'type' => 'select', 'required' => true, 'options' => $opt( 'shape' ) ),
			'length' => array( 'label' => kw_t( 'Довжина, м', 'Length, m' ), 'type' => 'number', 'required' => true ),
			'fronts' => array( 'label' => kw_t( 'Фасади', 'Fronts' ), 'type' => 'select', 'required' => true, 'options' => $opt( 'fronts' ) ),
			'top'    => array( 'label' => kw_t( 'Стільниця', 'Worktop' ), 'type' => 'select', 'required' => true, 'options' => $opt( 'top' ) ),
			'name'   => array( 'label' => kw_t( 'Ім’я', 'Name' ), 'required' => true ),
			'phone'  => array( 'label' => kw_t( 'Телефон', 'Phone' ), 'type' => 'tel', 'required' => true ),
			'city'   => array( 'label' => kw_t( 'Місто', 'City' ) ),
			'note'   => array( 'label' => kw_t( 'Що ще важливо?', 'Anything else?' ), 'type' => 'textarea' ),
		),
	);
	return $forms;
} );

/** The estimate is counted again on the server: the number in the request does not depend on the browser. */
add_filter( 'site_leads_fields', function ( $fields, $lead ) {
	if ( 'estimate' === $lead['form'] ) {
		$key = array();
		foreach ( array( 'shape', 'fronts', 'top' ) as $s ) {
			foreach ( kw_steps()[ $s ][1] as $k => $o ) {
				if ( $o[0] === $lead['values'][ $s ] ) {
					$key[ $s ] = $k;
				}
			}
		}
		if ( 3 === count( $key ) ) {
			$e = kw_estimate( $key['shape'], str_replace( ',', '.', $lead['values']['length'] ), $key['fronts'], $key['top'] );
			$fields[ kw_t( 'Попередня ціна', 'Estimated price' ) ] = number_format( $e[0], 0, ',', ' ' ) . '–' . number_format( $e[1], 0, ',', ' ' ) . ' грн';
		}
	}
	return $fields;
}, 10, 2 );

function kw_quiz() {
	$steps = kw_steps();
	$names = array_keys( $steps );
	$forms = sl_forms();
	$c     = $forms['estimate'];
	wp_enqueue_script( 'kw-quiz', plugins_url( 'quiz.js', __FILE__ ), array(), '1.0.0', true );
	wp_add_inline_script( 'kw-quiz', 'window.kwRates=' . wp_json_encode( kw_rates() ) . ';', 'before' );
	?>
	<form class="sl-form quiz" id="sl-estimate" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php sl_hidden( 'estimate' ); ?>
		<p class="quiz-where" aria-live="polite" data-text="<?php echo esc_attr( kw_t( 'Крок %1 з %2', 'Step %1 of %2' ) ); ?>"></p>
		<?php foreach ( $names as $n => $s ) : ?>
			<fieldset class="quiz-step" data-step="<?php echo esc_attr( $s ); ?>">
				<legend><?php echo esc_html( $steps[ $s ][0] ); ?></legend>
				<?php if ( $steps[ $s ][1] ) : ?>
					<div class="quiz-options">
					<?php foreach ( $steps[ $s ][1] as $k => $o ) : ?>
						<label class="quiz-option quiz-<?php echo esc_attr( $s . '-' . $k ); ?>">
							<input type="radio" name="f[<?php echo esc_attr( $s ); ?>]" value="<?php echo esc_attr( $k ); ?>" required>
							<span class="quiz-pic" aria-hidden="true"></span>
							<span class="quiz-name"><?php echo esc_html( $o[0] ); ?></span>
							<?php if ( $o[1] ) : ?><span class="quiz-note"><?php echo esc_html( $o[1] ); ?></span><?php endif; ?>
						</label>
					<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="quiz-length">
						<label for="quiz-length"><?php echo esc_html( kw_t( 'Метрів (можна приблизно)', 'Metres (roughly is fine)' ) ); ?></label>
						<input id="quiz-length" type="range" name="f[length]" min="1.5" max="8" step="0.1" value="3.2">
						<output for="quiz-length">3,2 м</output>
					</div>
				<?php endif; ?>
			</fieldset>
		<?php endforeach; ?>
		<fieldset class="quiz-step" data-step="contacts">
			<legend><?php echo esc_html( kw_t( 'Попередня ціна', 'Estimated price' ) ); ?></legend>
			<p class="quiz-price" aria-live="polite" data-currency="<?php echo esc_attr( kw_t( 'грн', 'UAH' ) ); ?>"></p>
			<p class="quiz-hint"><?php echo esc_html( kw_t( 'Точну ціну скажемо після заміру. Залиште телефон, і дизайнер домовиться про зручний час.', 'We give the exact price after measuring. Leave your phone number and a designer will arrange a good time.' ) ); ?></p>
			<div class="quiz-contacts">
			<?php
			foreach ( array( 'name', 'phone', 'city', 'note' ) as $f ) {
				sl_field( 'quiz-' . $f, $f, $c['fields'][ $f ] );
			}
			?>
			</div>
		</fieldset>
		<p class="quiz-nav">
			<button type="button" class="quiz-back" hidden><?php echo esc_html( kw_t( 'Назад', 'Back' ) ); ?></button>
			<button type="button" class="quiz-next" hidden><?php echo esc_html( kw_t( 'Далі', 'Next' ) ); ?></button>
			<button type="submit"><?php echo esc_html( $c['button'] ); ?></button>
		</p>
		<p class="sl-message" role="status" data-ok="<?php echo esc_attr( $c['thanks'] ); ?>"><?php echo isset( $_GET['sent'] ) ? esc_html( $c['thanks'] ) : ''; // phpcs:ignore WordPress.Security ?></p>
	</form>
	<?php
}

add_action( 'admin_init', function () {
	register_setting( 'kw_rates', 'kw_rates', array(
		'sanitize_callback' => function ( $in ) {
			$out = array();
			foreach ( kw_rates() as $k => $now ) {
				$n         = isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? (float) $in[ $k ] : $now;
				$out[ $k ] = max( 0, min( 'spread' === $k ? 50 : 1000000, $n ) );
			}
			return $out;
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=kitchen', kw_admin( 'Ціни для розрахунку', 'Rates' ), kw_admin( 'Ціни для розрахунку', 'Rates' ), 'manage_options', 'kw-rates', function () {
		$l = array(
			'film'     => array( 'Фасади: МДФ у плівці, грн за метр', 'Fronts: MDF in film, UAH per metre' ),
			'paint'    => array( 'Фасади: фарбований МДФ, грн за метр', 'Fronts: painted MDF, UAH per metre' ),
			'veneer'   => array( 'Фасади: шпон, грн за метр', 'Fronts: veneer, UAH per metre' ),
			'laminate' => array( 'Стільниця: ламінат, грн за метр', 'Worktop: laminate, UAH per metre' ),
			'solid'    => array( 'Стільниця: масив дуба, грн за метр', 'Worktop: solid oak, UAH per metre' ),
			'quartz'   => array( 'Стільниця: кварц, грн за метр', 'Worktop: quartz, UAH per metre' ),
			'corner'   => array( 'Доплата за кут, грн', 'Extra for a corner, UAH' ),
			'island'   => array( 'Доплата за острів, грн', 'Extra for an island, UAH' ),
			'spread'   => array( 'Розкид «від і до», %', 'Spread of the range, %' ),
		);
		echo '<div class="wrap"><h1>' . esc_html( kw_admin( 'Ціни для розрахунку на сайті', 'Rates for the estimate on the site' ) ) . '</h1><form method="post" action="options.php">';
		settings_fields( 'kw_rates' );
		echo '<table class="form-table">';
		foreach ( kw_rates() as $k => $v ) {
			printf( '<tr><th><label for="r-%1$s">%2$s</label></th><td><input id="r-%1$s" type="number" min="0" name="kw_rates[%1$s]" value="%3$s"></td></tr>', esc_attr( $k ), esc_html( kw_admin( $l[ $k ][0], $l[ $k ][1] ) ), esc_attr( $v ) );
		}
		echo '</table>';
		submit_button();
		echo '</form></div>';
	} );
} );
