(() => {
	const dialog = document.querySelector('#anar-exit-survey');
	if (!dialog?.showModal) return;
	const proceed = dialog.querySelector('[data-continue]');
	const row = [...document.querySelectorAll('tr[data-plugin]')].find(item => item.dataset.plugin === dialog.dataset.plugin);
	const link = row?.querySelector('.deactivate a');
	if (link && proceed) {
		link.addEventListener('click', event => {
			if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
			proceed.href = link.href;
			dialog.showModal();
			event.preventDefault();
		});
	}
	document.querySelector('[data-exit-survey]')?.addEventListener('click', () => dialog.showModal());
	dialog.querySelector('[data-close]').onclick = () => dialog.close();
	dialog.querySelector('a[target]').addEventListener('click', () => {
		const value = [dialog.querySelector('h2').textContent, dialog.querySelector('select').value, dialog.querySelector('textarea').value.trim()].join('\n');
		const fallback = dialog.querySelector('textarea[readonly]');
		fallback.value = value;
		fallback.hidden = false;
		fallback.select();
		navigator.clipboard?.writeText(value).then(() => { fallback.hidden = true; }).catch(() => {});
	});
})();
