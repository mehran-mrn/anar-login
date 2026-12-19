(() => {
	'use strict';
	const root = document.querySelector('.anar-admin');
	if (!root) return;
	const mode = root.querySelector('#anar-profile-step');
	const editor = root.querySelector('[data-registration-editor]');
	if (editor && mode) {
		const update = () => {
			editor.hidden = mode.value !== 'custom';
			const sample = editor.querySelector('[data-field-sample]');
			sample.replaceChildren();
			for (const select of editor.querySelectorAll('select')) {
				if (select.value === 'off') continue;
				const field = document.createElement('span');
				field.textContent = select.previousElementSibling.textContent + (select.value === 'required' ? ' *' : '');
				sample.append(field);
			}
			editor.querySelector('.anar-sample').hidden = !sample.childElementCount;
		};
		editor.addEventListener('change', update);
		mode.addEventListener('change', update);
		update();
	}

	const guide = root.querySelector('[data-guide]');
	const allSteps = ['general', 'sms', 'accounts', 'display', 'test'];
	let steps = allSteps;
	let guided = false;
	const remember = enabled => {
		guided = enabled;
		try { sessionStorage.setItem('anarQuickStart', enabled ? '1' : '0'); } catch {}
	};
	try {
		guided = sessionStorage.getItem('anarQuickStart') === '1';
		if (guided && sessionStorage.getItem('anarQuickMethod') === 'email') steps = allSteps.filter(key => key !== 'sms');
	} catch {}
	root.addEventListener('click', event => {
		if (event.target.closest('[data-login-setup] [data-setup-target]')) {
			remember(true);
			const method = event.target.closest('[data-quick]')?.dataset.quick;
			try { sessionStorage.setItem('anarQuickMethod', method || ''); } catch {}
			steps = method === 'email' ? allSteps.filter(key => key !== 'sms') : allSteps;
			if (method) {
				const choices = [
					root.querySelector('[data-code-method][value="' + method + '"]'),
					root.querySelector('#anar-allow_registration'),
					root.querySelector('[name$="[login_display]"][value="popup"]')
				];
				if (choices.every(input => input && !input.disabled)) {
					for (const input of choices) if (!input.checked) input.click();
				}
			}
		}
		if (event.target.closest('.anar-admin__nav') && event.isTrusted) remember(false);
	}, true);
	const display = root.querySelector('[data-panel="display"]');
	const restore = display?.querySelector('[data-restore-design]');
	restore?.addEventListener('click', () => {
		const defaults = JSON.parse(restore.dataset.restoreDesign);
		for (const input of display.querySelectorAll('[name]')) {
			const key = input.name.match(/\[(\w+)\]$/)?.[1];
			if (!Object.prototype.hasOwnProperty.call(defaults, key)) continue;
			if (input.type === 'radio') input.checked = input.value === defaults[key];
			else input.value = defaults[key];
			input.dispatchEvent(new Event('change', { bubbles: true }));
		}
	});
	const frame = display?.querySelector('[data-live-form]');
	const source = root.querySelector('[data-login-preview-dialog] iframe')?.dataset.src;
	let timer;
	const render = () => {
		if (!frame || !source || display.hidden) return;
		const url = new URL(source, location.href);
		for (const input of display.querySelectorAll('[name]')) {
			const key = input.name.match(/\[(brand_color|form_(?:font|family|size|weight|padding|width|title|intro|send|verify|preset|background|text_color|border_color|radius|border_width|input_radius|logo|logo_url))\]$/)?.[1];
			if (!key || (input.type === 'radio' && !input.checked)) continue;
			if (key === 'form_logo_url' && root.querySelector('#anar-form-logo')?.value !== 'custom') continue;
			url.searchParams.set('design[' + key + ']', input.value);
		}
		if (frame.src !== url.href) frame.src = url.href;
	};
	const refresh = () => {
		clearTimeout(timer);
		timer = setTimeout(render, 280);
	};
	display?.addEventListener('input', refresh);
	display?.addEventListener('change', refresh);
	display?.querySelector('[data-device]')?.addEventListener('click', event => {
		event.currentTarget.setAttribute('aria-pressed', String(frame.classList.toggle('is-mobile')));
	});
	const showGuide = name => {
		if (!guide) return;
		if (name === 'setup') remember(false);
		if (name === 'display') render();
		const index = steps.indexOf(name);
		guide.hidden = !guided || index < 0;
		const next = guide.querySelector('[data-next]');
		if (index < 0) return;
		const tab = root.querySelector('.anar-admin__nav [data-tab="' + steps[index + 1] + '"]');
		next.hidden = !tab;
		next.textContent = tab?.textContent || '';
		next.onclick = () => {
			tab?.click();
			root.querySelector('[data-panel="' + steps[index + 1] + '"]')?.scrollIntoView({block: 'start'});
		};
	};
	root.addEventListener('anar:tab-change', event => showGuide(event.detail.name));
	showGuide(root.querySelector('.anar-admin__nav [data-tab].is-active')?.dataset.tab);
	render();
})();
