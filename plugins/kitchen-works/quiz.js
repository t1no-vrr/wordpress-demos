/* Step-by-step estimate. Without JavaScript all steps are visible at once and the form still works. */
function kwEstimate(rates, shape, length, fronts, top) {
	const l = Math.max(1.5, Math.min(12, Number(length)));
	const value = l * (Number(rates[fronts]) + Number(rates[top])) + (shape === 'corner' ? Number(rates.corner) : 0) + (shape === 'island' ? Number(rates.island) : 0);
	const spread = rates.spread / 100;
	return [value * (1 - spread), value * (1 + spread)].map((n) => Math.round(n / 1000) * 1000);
}

if (typeof document !== 'undefined') {
	for (const form of document.querySelectorAll('.quiz')) {
		const steps = [...form.querySelectorAll('.quiz-step')];
		const [back, next, send] = ['.quiz-back', '.quiz-next', '[type=submit]'].map((s) => form.querySelector(s));
		const where = form.querySelector('.quiz-where');
		const price = form.querySelector('.quiz-price');
		const range = form.querySelector('[type=range]');
		const locale = document.documentElement.lang === 'uk' ? 'uk-UA' : 'en-GB';
		const unit = locale === 'uk-UA' ? ' м' : ' m';
		let now = 0;

		const value = (name) => new FormData(form).get(`f[${name}]`);
		const showLength = () => {
			form.querySelector('output').textContent = Number(range.value).toLocaleString(locale, { minimumFractionDigits: 1 }) + unit;
			form.style.setProperty('--length', (range.value - range.min) / (range.max - range.min));
		};
		const show = (n, focus) => {
			now = n;
			steps.forEach((s, i) => { s.hidden = i !== n; });
			back.hidden = n === 0;
			next.hidden = n === steps.length - 1;
			send.hidden = !next.hidden;
			where.textContent = where.dataset.text.replace('%1', n + 1).replace('%2', steps.length);
			form.style.setProperty('--done', (n + 1) / steps.length);
			if (n === steps.length - 1) {
				const [from, to] = kwEstimate(window.kwRates, value('shape'), value('length'), value('fronts'), value('top'));
				price.textContent = `${from.toLocaleString(locale)}–${to.toLocaleString(locale)} ${price.dataset.currency}`;
			}
			if (focus) {
				const field = steps[n].querySelector('input:checked') || steps[n].querySelector('input');
				field.focus({ preventScroll: true });
			}
		};
		const valid = () => [...steps[now].querySelectorAll('input')].every((f) => f.reportValidity());

		next.addEventListener('click', () => { if (valid()) show(now + 1, true); });
		back.addEventListener('click', () => show(now - 1, true));
		range.addEventListener('input', showLength);
		// A click on an answer goes on; arrow keys only choose, so that the keyboard does not jump.
		form.addEventListener('click', (e) => {
			if (e.target.type === 'radio' && e.detail > 0) setTimeout(() => show(now + 1), 180);
		});
		form.addEventListener('keydown', (e) => {
			if (e.key === 'Enter' && !next.hidden && e.target.tagName !== 'BUTTON') { e.preventDefault(); next.click(); }
		});
		form.addEventListener('lead-sent', () => { form.querySelector('.quiz-contacts').hidden = true; form.querySelector('.quiz-nav').hidden = true; });
		showLength();
		show(0);
	}
}
if (typeof module !== 'undefined') module.exports = { kwEstimate };
