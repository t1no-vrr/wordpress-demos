/* Sends the form without reloading the page. Without JavaScript the form still works. */
document.addEventListener('submit', async (event) => {
	const form = event.target.closest('.sl-form');
	if (!form) return;
	event.preventDefault();
	const button = form.querySelector('[type=submit]');
	const message = form.querySelector('.sl-message');
	button.disabled = true;
	message.className = 'sl-message';
	message.textContent = '';
	try {
		const answer = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
		const data = await answer.json();
		message.textContent = data.ok ? message.dataset.ok : data.message;
		message.classList.add(data.ok ? 'is-ok' : 'is-error');
		if (data.ok) {
			form.classList.add('is-sent');
			form.dispatchEvent(new CustomEvent('lead-sent', { bubbles: true }));
		}
	} catch (e) {
		form.submit(); // The usual way, with a page load.
		return;
	}
	button.disabled = false;
	message.scrollIntoView({ block: 'nearest' });
});
