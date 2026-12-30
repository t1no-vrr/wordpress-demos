<?php
/** php tests/unit.php <folder of a local site made by local.sh> <catalog|kitchen|law> */
list( , $dir, $site ) = $argv;
$_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['REQUEST_URI'] = '/'; $_SERVER['REMOTE_ADDR'] = '10.0.0.' . wp_rand_();
function wp_rand_() { return random_int( 1, 250 ); }
require "$dir/wp-load.php";
wp_set_current_user( 1 );
$ok = 0; $bad = 0;
function is( $what, $got, $want ) {
	global $ok, $bad;
	if ( $got === $want ) { $ok++; } else { $bad++; echo "FAIL $what\n  got:  " . var_export( $got, true ) . "\n  want: " . var_export( $want, true ) . "\n"; }
}
function token( $ago ) { $t = time() - $ago; return $t . '.' . substr( wp_hash( 'site-lead|' . $t ), 0, 20 ); }
$code = function ( $in ) { $r = sl_check( $in ); return is_wp_error( $r ) ? $r->get_error_code() : 'ok'; };

$cases = array(
	'catalog' => array( 'form' => 'order', 'f' => array( 'name' => 'Олена', 'phone' => '+380 67 000 00 00', 'qty' => '2' ) ),
	'kitchen' => array( 'form' => 'estimate', 'f' => array( 'shape' => 'island', 'length' => '3.4', 'fronts' => 'paint', 'top' => 'quartz', 'name' => 'Ірина', 'phone' => '0670000000' ) ),
	'law'     => array( 'form' => 'question', 'f' => array( 'name' => 'Ana', 'email' => 'ana@example.com', 'topic' => 'home', 'text' => 'Deposit' ) ),
);
$good = $cases[ $site ] + array( 'token' => token( 20 ), 'lang' => tl_options()['default'], 'about' => 'PD-25' );
is( 'a good request passes', $code( $good ), 'ok' );
is( 'too fast is a robot', $code( array( 'token' => token( 1 ) ) + $good ), 'robot' );
is( 'a filled trap is a robot', $code( $good + array( 'website' => 'x' ) ), 'robot' );
is( 'a forged token', $code( array( 'token' => ( time() - 20 ) . '.aaaaaaaaaaaaaaaaaaaa' ) + $good ), 'old' );
is( 'an old token', $code( array( 'token' => token( 3 * DAY_IN_SECONDS ) ) + $good ), 'old' );
is( 'an unknown form', $code( array( 'form' => 'nope' ) + $good ), 'form' );
is( 'an array instead of a text', $code( array( 'f' => array( 'name' => array( 'x' ) ) + $good['f'] ) + $good ), 'required' );
$bad_name = array( 'f' => array( 'name' => '<script>alert(1)</script>Олег' ) + $good['f'] ) + $good;
is( 'tags are removed', sl_check( $bad_name )['values']['name'], 'Олег' );
is( 'formula in a table cell', sl_cell( '=HYPERLINK("x")' ), "'=HYPERLINK(\"x\")" );
is( 'a phone is not a formula', sl_cell( '+380 67 000 00 00' ), '+380 67 000 00 00' );
$n = 0;
while ( ! sl_too_often() ) { $n++; }
is( 'limit of requests', $n, SL_LIMIT );
$other = tl_options()['second'];
$r     = sl_check( array( 'lang' => $other, 'f' => array( 'name' => '' ) + $good['f'] ) + $good );
is( 'message in the language of the visitor', $r->get_error_message(), array( 'en' => 'Fill in “Name”.', 'es' => 'Complete el campo «Su nombre».' )[ $other ] );
$id = sl_save( sl_check( $good ) );
is( 'request is saved', get_post_type( $id ), 'site_lead' );
is( 'request is not public', get_post_status( $id ), 'private' );
is( 'status is new', get_post_meta( $id, '_status', true ), 'new' );

if ( 'law' === $site ) {
	is( 'wrong email', $code( array( 'f' => array( 'email' => 'ana@' ) + $good['f'] ) + $good ), 'email' );
	is( 'two links', $code( array( 'f' => array( 'text' => 'http://a.a http://b.b' ) + $good['f'] ) + $good ), 'links' );
	is( 'a topic outside the list', $code( array( 'f' => array( 'topic' => 'x' ) + $good['f'] ) + $good ), 'select' );
}
if ( 'kitchen' === $site ) {
	is( 'estimate', kw_estimate( 'island', 3.4, 'paint', 'quartz' ), array( 130000, 165000 ) );
	is( 'estimate is in the request', get_post_meta( $id, '_fields', true )['Попередня ціна'], '130 000–165 000 грн' );
	is( 'days', array( st_days( 21 ), st_days( 24 ), st_days( 11 ) ), array( "21\u{00A0}день", "24\u{00A0}дні", "11\u{00A0}днів" ) );
	$js = json_decode( shell_exec( 'node -e ' . escapeshellarg( 'const {kwEstimate:e}=require(' . wp_json_encode( WP_PLUGIN_DIR . '/kitchen-works/quiz.js' ) . ');const r=' . wp_json_encode( kw_rates() ) . ';const o=[];for(const s of ["straight","corner","island"])for(const f of ["film","paint","veneer"])for(const t of ["laminate","solid","quartz"])for(let l=1.5;l<=8;l+=.1)o.push([s,l.toFixed(1),f,t,...e(r,s,l.toFixed(1),f,t)]);console.log(JSON.stringify(o))' ) ), true );
	$diff = 0;
	foreach ( $js as $x ) { $diff += kw_estimate( $x[0], $x[1], $x[2], $x[3] ) === array( $x[4], $x[5] ) ? 0 : 1; }
	is( 'browser and server count the same, ' . count( $js ) . ' variants', $diff, 0 );
}
if ( 'catalog' === $site ) {
	foreach ( array( '12500' => 12500.0, '12 500,50 грн' => 12500.5, '12,500.50' => 12500.5, '12.500,50' => 12500.5, '12,5' => 12.5, '12.500' => 12500.0, "1\u{00A0}190\u{00A0}000 ₴" => 1190000.0, 'за запитом' => null, '-5' => null, '' => null ) as $t => $want ) {
		is( "price “{$t}”", cp_number( $t ), $want );
	}
	$ids = array(); foreach ( pd_machines() as $p ) { $ids[ cp_get( $p->ID, 'sku' ) ] = $p->ID; }
	$x = __DIR__ . '/prices.xlsx';
	$rows = CP_Table::read( $x, 'prices.xlsx' );
	$plan = cp_compare( $rows );
	is( 'excel: changed', count( $plan['change'] ), 3 );
	is( 'excel: PD-25', $plan['change'][ $ids['PD-25'] ], array( 'price' => array( '13900', 14500.0 ) ) );
	is( 'excel: old price is removed', $plan['change'][ $ids['PE-20'] ]['old'], array( '126000', '' ) );
	is( 'excel: unknown SKU', $plan['missing'], array( array( 8, 'ZZ-99' ) ) );
	is( 'excel: errors', array_column( $plan['wrong'], 0 ), array( 9, 10 ) );
	is( 'nothing is changed by the check', cp_get( $ids['PD-25'], 'price' ), '13900' );
	is( 'saved', cp_apply( $plan['change'] ), 3 );
	is( 'new price', cp_get( $ids['PD-25'], 'price' ), '14500' );
	is( 'second time: nothing to change', count( cp_compare( $rows )['change'] ), 0 );
	is( 'undone', cp_undo(), 3 );
	is( 'price is back', array( cp_get( $ids['PD-25'], 'price' ), cp_get( $ids['PE-20'], 'old' ) ), array( '13900', '126000' ) );
	$csv = CP_Table::read_csv( mb_convert_encoding( "Код;Цена;Старая цена\nPD-25;15 000,00;\n", 'Windows-1251', 'UTF-8' ) );
	is( 'csv from Excel on Windows', cp_compare( $csv )['change'][ $ids['PD-25'] ]['price'][1], 15000.0 );
	is( 'no needed columns', cp_compare( array( array( 'a', 'b' ), array( 1, 2 ) ) )->get_error_code(), 'columns' );
	is( 'a broken file', CP_Table::read( __FILE__, 'x.xlsx' )->get_error_code(), 'broken' );
	is( 'a wrong type', CP_Table::read( __FILE__, 'x.php' )->get_error_code(), 'type' );
	$tmp = tempnam( sys_get_temp_dir(), 'x' ); file_put_contents( $tmp, CP_Table::xlsx( array( array( 'Артикул', 'Ціна' ), array( 'A & <b>', 12.5 ) ) ) );
	is( 'own xlsx is read back', CP_Table::read( $tmp, 'a.xlsx' ), array( array( 'Артикул', 'Ціна' ), array( 'A & <b>', '12.5' ) ) );
	copy( $tmp, '/tmp/own.xlsx' );
}
wp_delete_post( $id, true );
foreach ( array( 1 ) as $_ ) { global $wpdb; $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '%transient%sl_%'" ); }
echo "$site: $ok passed, $bad failed\n";
exit( $bad ? 1 : 0 );
