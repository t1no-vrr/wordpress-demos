<?php $c = cd_company(); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preload" href="<?php echo esc_url( get_theme_file_uri( 'fonts/besley-latin-wght-normal.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php echo esc_html( tl_t( 'Skip to content', 'Ir al contenido' ) ); ?></a>
<?php if ( get_option( 'demo_note' ) ) : ?>
<p class="demo"><?php echo esc_html( tl_t( 'Demo site. The firm and the people are invented; nothing here is legal advice.', 'Sitio de demostración. El bufete y las personas son inventados; nada de esto es asesoría legal.' ) ); ?></p>
<?php endif; ?>
<header class="top">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $c['name'] ); ?></a>
	<nav aria-label="<?php echo esc_attr( tl_t( 'Main menu', 'Menú principal' ) ); ?>"><ul>
	<?php foreach ( cd_menu() as $url => $name ) : ?>
		<li><a href="<?php echo esc_url( home_url( $url ) ); ?>"<?php echo is_page( trim( $url, '/' ) ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $name ); ?></a></li>
	<?php endforeach; ?>
	</ul></nav>
	<?php tl_switch(); ?>
</header>
<main id="main">
