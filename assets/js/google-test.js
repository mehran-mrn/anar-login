(function () {
	'use strict';
	const root = document.querySelector('[data-google-test]');
	if (!root) return;
	const card = root.closest('[data-method="google"]');
	const id = card.querySelector('#anar-google-id');
	const secret = card.querySelector('#anar-google-secret');
	const button = root.querySelector('[data-google-test-start]');
	const result = root.querySelector('[data-google-test-result]');
	const initial = {text: result.textContent, status: result.dataset.status};
	const dirty = () => id.value.trim() !== root.dataset.savedId || secret.value !== '';
	const ready = () => !!root.dataset.savedId && secret.dataset.savedValue === '1';
	let timer = 0;
	let deadline = 0;
	let busy = false;
	let currentAttempt = root.dataset.attempt;
	let startedAttempt = currentAttempt;
	const show = (text, status) => { result.textContent = text; result.dataset.status = status; };
	const sync = () => {
		button.disabled = dirty() || !ready() || busy;
		if (dirty()) show(root.dataset.saveFirst, 'stale');
		else if (!busy) show(initial.text, initial.status);
	};
	id.addEventListener('input', sync);
	secret.addEventListener('input', sync);
	const poll = async () => {
		const controller = new AbortController();
		const timeout = window.setTimeout(() => controller.abort(), 10000);
		try {
			const response = await fetch(root.dataset.statusUrl, {method: 'POST', credentials: 'same-origin', signal: controller.signal, body: new URLSearchParams({action: 'anar_google_test_status', nonce: root.dataset.nonce})});
			const body = await response.json();
			if (!response.ok || !body.success) throw new Error('status');
			const value = body.data;
			const pending = ['pending', 'processing'].includes(value.status);
			// The first poll can arrive before the new tab has started the test.
			if (!busy || value.attempt !== startedAttempt) {
				currentAttempt = value.attempt;
				initial.text = value.text; initial.status = value.status;
				if (!dirty()) show(value.text, value.status);
				if (!pending && value.attempt !== startedAttempt) busy = false;
			}
		} catch (_) {
			if (!dirty()) show(root.dataset.unknown, 'unknown');
		} finally {
			window.clearTimeout(timeout);
		}
		if (busy && Date.now() < deadline) timer = window.setTimeout(poll, 2000);
		else {
			if (busy && !dirty()) show(root.dataset.unknown, 'unknown');
			busy = false; button.disabled = dirty() || !ready();
		}
	};
	button.addEventListener('click', () => {
		if (dirty() || !ready() || busy) return;
		window.clearTimeout(timer);
		startedAttempt = currentAttempt;
		busy = true; deadline = Date.now() + 120000;
		button.disabled = true; show(root.dataset.pending, 'pending');
		window.open(root.dataset.testUrl, '_blank', 'noopener');
		timer = window.setTimeout(poll, 1500);
	});
	window.addEventListener('focus', () => { if (!busy && !dirty()) poll(); });
	sync();
})();
