/* Menu, windows with forms and the choice of a machine by weight and height. */
const menuButton = document.querySelector('.menu-button');
menuButton.addEventListener('click', () => {
	const open = menuButton.getAttribute('aria-expanded') !== 'true';
	menuButton.setAttribute('aria-expanded', open);
	document.getElementById('menu').classList.toggle('is-open', open);
});

for (const button of document.querySelectorAll('[data-dialog]')) {
	const dialog = document.getElementById(button.dataset.dialog);
	button.addEventListener('click', () => dialog.showModal());
	dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
}

const pick = document.querySelector('.pick');
if (pick) {
	const svg = pick.querySelector('.rack');
	const [w, h] = [pick.querySelector('#pick-w'), pick.querySelector('#pick-h')];
	const zones = [...svg.querySelectorAll('.reach rect')];
	const cards = [...document.querySelectorAll('.machine')];
	const empty = document.querySelector('.empty');
	const result = pick.querySelector('.pick-result a');
	const locale = document.documentElement.lang === 'uk' ? 'uk-UA' : 'en-GB';
	const X = (kg) => 60 + (kg / 3500) * 720;
	const Y = (mm) => 520 - (mm / 9000) * 480;
	let all = true;

	const draw = () => {
		const [kg, mm] = [Number(w.value), Number(h.value)];
		for (const input of [w, h]) {
			const v = Number(input.value) / (input.dataset.divide || 1);
			const text = `${v.toLocaleString(locale)} ${input.dataset.unit}`;
			input.previousElementSibling.textContent = text;
			input.setAttribute('aria-valuetext', text);
			input.style.setProperty('--at', `${((input.value - input.min) / (input.max - input.min)) * 100}%`);
		}
		svg.querySelector('.pallet-box').setAttribute('transform', `translate(${X(kg)} ${Y(mm)})`);
		svg.querySelector('.pallet-line').setAttribute('d', `M60 ${Y(mm)}H${X(kg)}V520`);
		const fits = (el, a, b) => Number(el.dataset[a]) >= kg && Number(el.dataset[b]) >= mm;
		zones.forEach((z) => z.classList.toggle('fits', fits(z, 'w', 'h')));
		const good = cards.filter((c) => fits(c, 'capacity', 'lift'));
		cards.forEach((c) => { c.hidden = !all && !good.includes(c); });
		result.textContent = good.length ? pick.dataset.count.replace('%d', good.length) : pick.dataset.none;
		empty.hidden = all || good.length > 0;
		empty.textContent = pick.dataset.none;
		document.getElementById('show-all').hidden = all;
	};
	const change = () => { all = false; draw(); };
	w.addEventListener('input', change);
	h.addEventListener('input', change);
	result.addEventListener('click', change);
	document.getElementById('show-all').addEventListener('click', () => { all = true; draw(); });

	const move = (e) => {
		const p = new DOMPoint(e.clientX, e.clientY).matrixTransform(svg.getScreenCTM().inverse());
		w.value = ((p.x - 60) / 720) * 3500;
		h.value = ((520 - p.y - 20) / 480) * 9000;
		change();
	};
	svg.addEventListener('pointerdown', (e) => {
		if (e.pointerType === 'touch' && !e.target.closest('.pallet-box')) { move(e); return; }
		svg.setPointerCapture(e.pointerId);
		svg.addEventListener('pointermove', move);
		move(e);
	});
	for (const end of ['pointerup', 'pointercancel']) svg.addEventListener(end, () => svg.removeEventListener('pointermove', move));
	draw();
}
