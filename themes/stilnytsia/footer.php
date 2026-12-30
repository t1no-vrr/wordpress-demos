<?php $c = st_company(); ?>
</main>
<footer class="bottom" id="contacts">
	<p class="bottom-name"><?php echo esc_html( $c['name'] ); ?></p>
	<p><?php echo esc_html( $c['address'] ); ?><br><?php echo esc_html( $c['hours'] ); ?></p>
	<p><a href="tel:<?php echo esc_attr( str_replace( ' ', '', $c['phone'] ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a><br><a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a></p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
