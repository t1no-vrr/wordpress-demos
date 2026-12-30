<?php $c = cd_company(); ?>
</main>
<footer class="bottom">
	<div>
		<p class="logo"><?php echo esc_html( $c['name'] ); ?></p>
		<p><?php echo esc_html( $c['address'] ); ?><br><?php echo esc_html( $c['hours'] ); ?></p>
	</div>
	<div>
		<p><a href="tel:<?php echo esc_attr( str_replace( ' ', '', $c['phone'] ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a><br><a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a></p>
		<?php cd_messengers(); ?>
	</div>
	<p class="small"><?php echo esc_html( tl_t( 'Reading this site or sending the form does not make you a client. That starts with a signed agreement.', 'Leer este sitio o enviar el formulario no le convierte en cliente. Eso empieza con un acuerdo firmado.' ) ); ?></p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
