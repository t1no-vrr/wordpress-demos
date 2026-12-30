/* Photo picker for a finished kitchen: the usual WordPress media window. */
document.getElementById('kw-pick').addEventListener('click', () => {
	const field = document.getElementById('kw-ids');
	const list = document.getElementById('kw-list');
	const frame = wp.media({ multiple: 'add', library: { type: 'image' } });
	frame.on('open', () => {
		field.value.split(',').filter(Boolean).forEach((id) => frame.state().get('selection').add(wp.media.attachment(id)));
	});
	frame.on('select', () => {
		const photos = frame.state().get('selection').toJSON();
		field.value = photos.map((p) => p.id).join(',');
		list.replaceChildren(...photos.map((p) => {
			const img = new Image(120);
			img.src = (p.sizes && (p.sizes.medium || p.sizes.full).url) || p.url;
			img.alt = '';
			return img;
		}));
	});
	frame.open();
});
