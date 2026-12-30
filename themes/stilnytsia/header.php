<?php $c = st_company(); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preload" href="<?php echo esc_url( get_theme_file_uri( 'fonts/geologica-' . tl_t( 'cyrillic', 'latin' ) . '-wght-normal.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php echo esc_html( tl_t( 'До змісту', 'Skip to content' ) ); ?></a>
<?php if ( get_option( 'demo_note' ) ) : ?>
<p class="demo"><?php echo esc_html( tl_t( 'Демонстраційний сайт. Майстерня вигадана, кухні намальовані в 3D.', 'Demo site. The workshop is invented and the kitchens are 3D renders.' ) ); ?></p>
<?php endif; ?>
<header class="top">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $c['name'] ); ?></a>
	<nav aria-label="<?php echo esc_attr( tl_t( 'Головне меню', 'Main menu' ) ); ?>">
		<a href="<?php echo esc_url( home_url( '/kukhni/' ) ); ?>"<?php echo is_post_type_archive( 'kitchen' ) || is_singular( 'kitchen' ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( tl_t( 'Кухні', 'Kitchens' ) ); ?></a>
		<a href="<?php echo esc_url( home_url( '/materialy/' ) ); ?>"<?php echo is_page( 'materialy' ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( tl_t( 'Матеріали', 'Materials' ) ); ?></a>
		<a href="<?php echo esc_url( home_url( '/#price' ) ); ?>"><?php echo esc_html( tl_t( 'Розрахунок', 'Estimate' ) ); ?></a>
	</nav>
	<?php tl_switch(); ?>
</header>
<main id="main">
