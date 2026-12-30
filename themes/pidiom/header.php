<?php $c = pd_company(); $menu = array( '/tekhnika/' => tl_t( 'Техніка', 'Machines' ), '/optom/' => tl_t( 'Оптом', 'Trade' ), '/pro-nas/' => tl_t( 'Чому ми', 'Why us' ), '/kontakty/' => tl_t( 'Контакти', 'Contacts' ) ); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preload" href="<?php echo esc_url( get_theme_file_uri( 'fonts/sofia-sans-extra-condensed-' . tl_t( 'cyrillic', 'latin' ) . '-wght-normal.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php echo esc_html( tl_t( 'До змісту', 'Skip to content' ) ); ?></a>
<?php if ( get_option( 'demo_note' ) ) : ?>
<p class="demo"><?php echo esc_html( tl_t( 'Демонстраційний сайт: компанія, товари й ціни вигадані.', 'Demo site: the company, machines and prices are invented.' ) ); ?></p>
<?php endif; ?>
<header class="top wrap">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $c['name'] ); ?></a>
	<nav aria-label="<?php echo esc_attr( tl_t( 'Головне меню', 'Main menu' ) ); ?>">
		<button type="button" class="menu-button" aria-expanded="false" aria-controls="menu"><?php echo esc_html( tl_t( 'Меню', 'Menu' ) ); ?></button>
		<ul id="menu">
		<?php foreach ( $menu as $url => $name ) : $here = false !== strpos( trailingslashit( strtok( $_SERVER['REQUEST_URI'], '?' ) ), $url ); // phpcs:ignore ?>
			<li><a href="<?php echo esc_url( home_url( $url ) ); ?>"<?php echo $here ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $name ); ?></a></li>
		<?php endforeach; ?>
		</ul>
	</nav>
	<a class="top-phone" href="tel:<?php echo esc_attr( str_replace( ' ', '', $c['phone'] ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a>
	<?php tl_switch(); ?>
</header>
<main id="main">
