<?php $c = pd_company(); ?>
</main>
<footer class="bottom">
	<div class="wrap bottom-in">
		<div>
			<p class="logo"><?php echo esc_html( $c['name'] ); ?></p>
			<p><?php echo esc_html( $c['city'] . ', ' . $c['hours'] ); ?></p>
		</div>
		<ul>
		<?php foreach ( pd_types() as $t ) : ?>
			<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
		<?php endforeach; ?>
		</ul>
		<div>
			<p><a href="tel:<?php echo esc_attr( str_replace( ' ', '', $c['phone'] ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a><br>
			<a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a></p>
			<?php pd_dialog( 'call', tl_t( 'Замовити дзвінок', 'Request a call' ), '', 'button light' ); ?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
