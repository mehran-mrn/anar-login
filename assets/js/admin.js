(function () {
	'use strict';

	const config = window.AnarLoginAdmin || {};
	const root = document.querySelector('.anar-admin');
	if (!root) return;

	const revealActiveTab = () => {
		const nav = root.querySelector('.anar-admin__nav');
		const activeButton = nav?.querySelector('[data-tab].is-active');
		if (nav && activeButton && nav.scrollWidth > nav.clientWidth) {
			const bounds = nav.getBoundingClientRect();
			const item = activeButton.getBoundingClientRect();
			if (item.left < bounds.left) nav.scrollBy({ left: item.left - bounds.left - 8 });
			else if (item.right > bounds.right) nav.scrollBy({ left: item.right - bounds.right + 8 });
		}
	};
	window.addEventListener('resize', revealActiveTab);

	// Sections merged in 1.16: old bookmarks and links open the section that now holds their settings.
	const aliases = { google: ['general', 'anar-method-google'], install: ['display', ''], woocommerce: ['display', ''] };
	const resolve = (name) => (aliases[name] ? aliases[name][0] : name);
	const reveal = (id) => {
		const target = id && document.getElementById(id);
		if (target) window.requestAnimationFrame(() => target.scrollIntoView({ block: 'center' }));
	};
	const showTab = (name) => {
		name = resolve(name);
		const available = [...root.querySelectorAll('.anar-admin__nav [data-tab]')];
		if (!available.some(button => button.dataset.tab === name)) name = 'features';
		const connection = root.querySelector('.anar-connection-form');
		if (connection) connection.hidden = ['messages', 'sending', 'features', 'test'].includes(name);
		const save = root.querySelector('.anar-admin__save');
		if (save) save.hidden = name === 'setup' || name === 'sms';
		root.querySelectorAll('[data-tab]').forEach((button) => {
			button.classList.toggle('is-active', button.dataset.tab === name);
			button.setAttribute('aria-current', button.dataset.tab === name ? 'true' : 'false');
		});
		root.querySelectorAll('[data-panel]').forEach((panel) => {
			const active = panel.dataset.panel === name;
			panel.hidden = !active;
			panel.classList.toggle('is-active', active);
		});
		revealActiveTab();
		root.dispatchEvent(new CustomEvent('anar:tab-change', { detail: { name } }));
		try {
			window.sessionStorage.setItem('anarAdminTab', name);
		} catch (error) {
			// Storage can be blocked; the tab simply is not remembered.
		}
		return name;
	};
	const navigateTab = (name) => {
		name = resolve(name);
		const button = [...root.querySelectorAll('.anar-admin__nav [data-tab]')].find(item => item.dataset.tab === name);
		if (button && ![...root.querySelectorAll('[data-panel]')].some(panel => panel.dataset.panel === name)) {
			const address = new URL(window.location.href);
			address.searchParams.set('section', name);
			window.location.assign(address.href);
			return;
		}
		name = showTab(name);
		const address = new URL(window.location.href);
		address.searchParams.set('section', name);
		window.history.replaceState(window.history.state, '', address);
	};

	root.addEventListener('click', event => {
		const button = event.target.closest('[data-tab]');
		if (button && root.contains(button)) navigateTab(button.dataset.tab);
	});
	document.addEventListener('anar:navigation-updated', () => navigateTab(new URL(window.location.href).searchParams.get('section') || 'features'));

	let savedTab = '';
	try {
		savedTab = window.sessionStorage.getItem('anarAdminTab') || '';
	} catch (error) {
		savedTab = '';
	}
	const rawRequest = new URL(window.location.href).searchParams.get('section');
	const requestedTab = rawRequest ? resolve(rawRequest) : '';
	if (requestedTab && root.querySelector(`[data-panel="${requestedTab}"]`)) {
		showTab(requestedTab);
		if (aliases[rawRequest]) reveal(aliases[rawRequest][1]);
	} else if (savedTab && root.querySelector(`[data-panel="${resolve(savedTab)}"]`)) showTab(savedTab);
	else { const first = root.querySelector('[data-tab].is-active') || root.querySelector('[data-tab]'); if (first) showTab(first.dataset.tab); }

	root.querySelectorAll('[data-setup-target]').forEach((button) => {
		button.addEventListener('click', () => {
			const target = button.dataset.setupTarget;
			navigateTab(target);
			if (button.dataset.setupCategory) showCategory(button.dataset.setupCategory);
			const title = root.querySelector(`[data-panel="${resolve(target)}"] h2`);
			if (title) { title.tabIndex = -1; title.focus(); }
			if (aliases[target]) reveal(aliases[target][1]);
		});
	});
	const preview = root.querySelector('[data-login-preview-dialog]');
	if (preview) {
		let trigger;
		root.querySelectorAll('[data-login-preview]').forEach((button) => button.addEventListener('click', () => {
			trigger = button;
			const frame = preview.querySelector('iframe');
			if (!frame.hasAttribute('src')) frame.src = frame.dataset.src;
			preview.showModal();
		}));
		preview.querySelector('[data-login-preview-close]').addEventListener('click', () => preview.close());
		preview.addEventListener('close', () => { if (trigger) trigger.focus(); });
	}

	const registrationRole = root.querySelector('#anar-role');
	const roleWarning = root.querySelector('#anar-role-warning');
	if (registrationRole && roleWarning) {
		registrationRole.addEventListener('change', () => {
			roleWarning.hidden = !registrationRole.selectedOptions[0]?.hasAttribute('data-role-warning');
		});
	}

	const logoMode = root.querySelector('#anar-form-logo');
	const logoCustom = root.querySelector('.anar-logo-picker__custom');
	if (logoMode && logoCustom) {
		const syncLogo = () => {
			logoCustom.hidden = logoMode.value !== 'custom';
			logoCustom.querySelectorAll('input').forEach(field => { field.disabled = logoCustom.hidden; });
		};
		logoMode.addEventListener('change', syncLogo);
		syncLogo();
		const mediaButton = logoCustom.querySelector('[data-anar-media]');
		if (mediaButton && window.wp && window.wp.media) {
			let frame;
			mediaButton.addEventListener('click', () => {
				if (!frame) {
					frame = window.wp.media({ library: { type: 'image' }, multiple: false });
					frame.on('select', () => {
						const image = frame.state().get('selection').first().toJSON();
						logoCustom.querySelector('input').value = (image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url) || '';
						logoCustom.querySelector('input').dispatchEvent(new Event('input', { bubbles: true }));
					});
				}
				frame.open();
			});
		}
	}


	// Each method card opens its own settings when switched on; at least one configured sign-in method is required.
	const methods = root.querySelector('[data-login-methods]');
	const syncMethods = () => {
		if (!methods) return;
		const codes = [...methods.querySelectorAll('[data-code-method]')];
		const required = methods.querySelector('[data-login-methods-required]');

		const google = methods.querySelector('[data-method="google"]');
		if (google) {
			const id = google.querySelector('#anar-google-id');
			const secret = google.querySelector('#anar-google-secret');
			const complete = !!id.value.trim() && (!!secret.value.trim() || secret.dataset.savedValue === '1');
			const toggle = google.querySelector('.anar-method__head input');
			toggle.disabled = !complete;
			if (!complete) toggle.checked = false;
			google.querySelector('[data-google-incomplete]').hidden = complete;
		}
		const googleToggle = methods.querySelector('[data-method="google"] .anar-method__head input');
		const none = !methods.hidden && !codes.some(input => input.checked) && !googleToggle?.checked && !methods.querySelector('[data-social-enabled]:checked');
		codes[0].setCustomValidity(none ? required.textContent : '');
		required.hidden = !none;
		methods.querySelectorAll('[data-method]').forEach(card => {
			const on = card.querySelector('.anar-method__head input').checked;
			card.classList.toggle('is-on', on);
			card.querySelector('.anar-method__body').hidden = card.dataset.method !== 'google' && !on;
		});
	};
	methods?.addEventListener('change', syncMethods);
	methods?.addEventListener('input', syncMethods);
	syncMethods();

	// Settings that only matter when their parent switch is on stay visible but recede; they still save.
	root.querySelectorAll('[data-depends-on]').forEach(group => {
		const parent = document.getElementById(group.dataset.dependsOn);
		if (!parent) return;
		const sync = () => { group.classList.toggle('is-inactive', !parent.checked); };
		parent.addEventListener('change', sync);
		sync();
	});

	const showCategory = name => {
		const form = document.getElementById('anar-connections-form');
		if (form) {
			form.elements.namedItem('anar_login_settings[connection_category]').value = name;
			const selected = root.querySelector('[data-connection-group="' + name + '"] input[type="radio"]:checked');
			if (selected) form.elements.namedItem('anar_login_settings[connection_provider]').value = selected.value;
		}

		root.querySelectorAll('[data-connection-group]').forEach(el => { el.hidden = el.dataset.connectionGroup !== name; });
		root.querySelectorAll('[data-connection-category]').forEach(el => el.setAttribute('aria-pressed', String(el.dataset.connectionCategory === name)));
	};
	root.querySelectorAll('[data-connection-category]').forEach(button => button.addEventListener('click', () => showCategory(button.dataset.connectionCategory)));
	if (requestedTab === 'email') { showTab('sms'); showCategory('email'); }
	root.querySelectorAll('[data-connection-group]').forEach(group => {
		const search = group.querySelector('[data-provider-search]');
		if (!search) return;
		const region = group.querySelector('[data-provider-region]');
		const configured = group.querySelector('[data-provider-configured]');
		const more = group.querySelector('[data-provider-more]');
		const cards = [...group.querySelectorAll('[data-provider-card]')];
		let expanded = false;
		const filter = () => {
			const query = search.value.trim().toLocaleLowerCase(); let count = 0;
			cards.forEach(card => {
				const match = (!query || card.dataset.search.toLocaleLowerCase().includes(query)) && (!region.value || card.dataset.region === region.value) && (!configured.checked || card.dataset.configured === '1');
				const visible = match && (expanded || query || region.value || configured.checked || count < 6 || card.querySelector('input').checked);
				card.hidden = !visible; if (match) count++;
			});
			more.hidden = expanded || !!query || !!region.value || configured.checked || count <= 6;
			group.querySelector('[data-provider-count]').textContent = config.providerCount?.replace('%d', String(count)) || String(count);
		};
		search.addEventListener('input', filter); region.addEventListener('change', filter); configured.addEventListener('change', filter);
		more.addEventListener('click', () => { expanded = true; filter(); }); filter();
	});
	root.querySelectorAll('[data-provider-connections] input[type="radio"]').forEach(radio => {
		radio.addEventListener('change', async () => {
			const group = radio.closest('[data-connection-group]');
			const form = document.getElementById('anar-connections-form');
			form.elements.namedItem('anar_login_settings[connection_provider]').value = radio.value;
			const status = group.querySelector('[data-provider-panel-status]');
			group.querySelectorAll('.anar-provider').forEach(el => el.classList.toggle('is-selected', el.contains(radio)));
			group.querySelectorAll('.anar-provider-settings').forEach(el => { el.hidden = el.dataset.provider !== radio.value; });
			if (group.querySelector('[data-provider="' + radio.value + '"]')) return;
			form.dataset.pendingPanels = String(Number(form.dataset.pendingPanels || 0) + 1);
			status.hidden = false; status.textContent = config.loadingProvider;
			try {
				const url = new URL(config.ajaxUrl); url.searchParams.set('action', 'anar_provider_panel');
				url.searchParams.set('provider', radio.value); url.searchParams.set('nonce', form.elements._wpnonce.value);
				const response = await fetch(url, { credentials: 'same-origin' }); const body = await response.json();
				if (!response.ok || !body.success) throw new Error(config.network);
				const template = document.createElement('template'); template.innerHTML = body.data.html;
				const panel = template.content.firstElementChild; panel.hidden = !radio.checked;
				panel.querySelectorAll('input, select, textarea').forEach(field => { field.dataset.lazyDefault = field.value; });
				group.appendChild(panel); status.hidden = true;
				document.dispatchEvent(new CustomEvent('anar:provider-panel', { detail: { panel, form } }));
			} catch (error) { status.textContent = error.message || config.network; }
			finally { form.dataset.pendingPanels = String(Math.max(0, Number(form.dataset.pendingPanels) - 1)); }
		});
	});
	root.querySelectorAll('[data-setup-provider]').forEach(button => button.addEventListener('click', () => {
		const radio = root.querySelector('[data-provider-connections] input[value="' + button.dataset.setupProvider + '"]');
		if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); }
	}));
	root.querySelectorAll('.anar-provider-settings').forEach(panel => {
		const has = name => {
			const field = panel.querySelector(`[name$="[${name}]"]`);
			return !!field && (!!field.value.trim() || field.dataset.savedValue === '1');
		};
		panel.addEventListener('input', () => {
			let required = JSON.parse(panel.dataset.requiredFields);
			if (panel.dataset.provider === 'bale') required = has('api_key') || has('bot_id') ? ['api_key', 'bot_id'] : ['username', 'password'];
			let ready = required.every(has);
			if (panel.dataset.provider === 'bale' && has('api_key')) {
				const id = panel.querySelector('[name$="[bot_id]"]').value.trim().replace(/[۰-۹٠-٩]/g, digit => digit.charCodeAt(0) & 15);
				ready = ready && /^[1-9][0-9]*$/.test(id);
			}
			if (panel.dataset.provider === 'custom') ready = ready && /^https?:\/\/[^/\s]+/i.test(panel.querySelector('[name$="[url]"]').value.trim());
			const badge = root.querySelector(`[data-connection-state="${panel.dataset.provider}"]`);
			if (badge) badge.textContent = ready ? config.connectionCompleteDraft : 'âš  ' + config.connectionIncomplete;
			badge?.classList.toggle('is-ready', ready);
			badge?.classList.toggle('needs-setup', !ready);
		});
	});
	root.querySelectorAll('[data-copy]').forEach((button) => {
		button.addEventListener('click', async () => {
			const original = button.textContent;
			try {
				await navigator.clipboard.writeText(button.dataset.copy);
				button.textContent = config.copied || 'Copied âœ“';
			} catch (error) {
				button.textContent = config.failed || 'Copy failed';
			}
			window.setTimeout(() => { button.textContent = original; }, 1500);
		});
	});

	const color = root.querySelector('#anar-color');
	if (color) {
		color.addEventListener('input', () => {
			const code = color.closest('.anar-color').querySelector('code');
			if (code) code.textContent = color.value;
			root.querySelector('.anar-presets')?.style.setProperty('--preset-color', color.value);
		});
	}
})();
