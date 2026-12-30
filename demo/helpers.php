<?php
/** Fills a clean WordPress with demo content. Used by the blueprints and by the tests. */

function demo_clean() {
	foreach ( get_posts( array( 'post_type' => array( 'post', 'page', 'machine', 'kitchen', 'site_lead' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'default_comment_status', 'closed' );
	update_option( 'timezone_string', 'Europe/Kyiv' );
	update_option( 'demo_note', 1 );
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
}

function demo_image( $file, $alt ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( basename( $file ) );
	copy( $file, $tmp );
	$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), 0, $alt );
	if ( is_wp_error( $id ) ) {
		throw new Exception( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
}

/** A post with its second language: [ title, content, excerpt, description ] twice. */
function demo_post( $type, $slug, $main, $second, $meta = array(), $order = 0 ) {
	$id = wp_insert_post( wp_slash( array( 'post_type' => $type, 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $main[0], 'post_content' => $main[1], 'post_excerpt' => isset( $main[2] ) ? $main[2] : '', 'menu_order' => $order ) ), true );
	if ( is_wp_error( $id ) ) {
		throw new Exception( $id->get_error_message() );
	}
	$meta += array( '_main_desc' => isset( $main[3] ) ? $main[3] : '' );
	foreach ( TL_META as $i => $f ) {
		$meta[ '_tl_' . $f ] = isset( $second[ $i ] ) ? $second[ $i ] : '';
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, wp_slash( $v ) );
	}
	return $id;
}

function demo_front( $id, $name, $tagline ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $id );
	update_option( 'blogname', $name );
	update_option( 'blogdescription', $tagline );
	delete_option( 'rewrite_rules' ); // WordPress builds them again on the next visit, when all post types are known.
}
