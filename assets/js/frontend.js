(function () {
	'use strict';

	const config = window.AnarLogin || {};
	const strings = config.strings || {};
	const otpLength = Number(config.otpLength) || 5;
	const params = new URLSearchParams(window.location.search);
	const redirectTo = params.get('redirect_to') || '';

	let numbers;
	try {
		numbers = new Intl.NumberFormat(config.locale || undefined, { useGrouping: false });
	} catch (error) {
		numbers = new Intl.NumberFormat(undefined, { useGrouping: false });
	}

	// Persian and Arabic-Indic digits typed on mobile keyboards become ASCII digits.
	const latinDigits = (value) => String(value || '')
		.replace(/[۰-۹]/g, (digit) => String(digit.charCodeAt(0) - 0x06F0))
		.replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660));

	const formatSeconds = (total) => {
		const minutes = Math.floor(total / 60);
		const seconds = total % 60;
		const padded = numbers.format(Math.floor(seconds / 10)) + numbers.format(seconds % 10);
		return minutes ? `${numbers.format(minutes)}:${padded}` : numbers.format(seconds);
	};

	// Loads the puzzle solver only when the server asks for it.
	const solveChallenge = async (challenge) => {
		try {
			await import(challenge.script);
			return await window.AnarChallenge.solve(challenge);
		} catch (error) {
			throw new Error(strings.network);
		}
	};

	const request = async (path, payload, authenticated) => {
		const headers = { 'Content-Type': 'application/json' };
		// Sign-in requests deliberately omit the nonce: a stale one from a cached page would be rejected.
		if (authenticated && config.nonce) headers['X-WP-Nonce'] = config.nonce;

		let response;
		try {
			response = await fetch(config.restUrl + path, {
				method: 'POST',
				credentials: 'same-origin',
				headers,
				body: JSON.stringify(payload)
			});
		} catch (error) {
			throw new Error(strings.network);
		}

		let body = {};
		try {
			body = await response.json();
		} catch (error) {
			body = {};
		}
		// The server may ask for the invisible bot check; solve it once and resend.
		if (428 === response.status && body.data && body.data.challenge && !payload.proof) {
			const proof = await solveChallenge(body.data.challenge);
			return request(path, Object.assign({}, payload, { proof }), authenticated);
		}
		if (!response.ok) {
			const failure = new Error(body.message || strings.network);
			failure.code = body.code || '';
			throw failure;
		}
		return body;
	};

	const loading = (button, active, text) => {
		if (!button) return;
		const label = button.querySelector('span');
		button.classList.toggle('is-loading', active);
		button.setAttribute('aria-busy', active ? 'true' : 'false');
		button.disabled = active;
		if (!label) return;
		if (active) {
			if (!button.dataset.label) button.dataset.label = label.textContent;
			label.textContent = text || strings.processing;
		} else if (button.dataset.label) {
			label.textContent = button.dataset.label;
			delete button.dataset.label;
		}
	};

	// Consume an error only after the server-rendered form actually displays it.
	const errorNotice = document.querySelector('.anar-login-card .anar-notice.is-error:not([hidden])');
	if (errorNotice?.textContent.trim() && !window.anarLoginErrorCleared) {
		window.anarLoginErrorCleared = true;
		if (config.errorArg) {
			[...params.keys()].forEach(key => { if (key === config.errorArg || key.startsWith(config.errorArg + '[')) params.delete(key); });
		}
		const query = params.toString();
		window.history.replaceState(null, '', window.location.pathname + (query ? `?${query}` : '') + window.location.hash);
		errorNotice.tabIndex = -1;
		errorNotice.focus();
	}

	document.querySelectorAll('.anar-login-card').forEach((card) => {
		// The popup may load this script on a page that already ran it; bind each card once.
		if (card.dataset.anarReady) return;
		card.dataset.anarReady = '1';
		// Read on use: the popup updates data-redirect to match the link that opened it.
		const cardRedirect = () => card.dataset.redirect || redirectTo;
		card.querySelectorAll('[data-firebase]').forEach(root => {
			root.addEventListener('submit', event => event.preventDefault());
			root.addEventListener('toggle', async () => {
				if (!root.open || root.dataset.ready) return;
				root.dataset.ready = '1'; const button = root.querySelector('button'); button.disabled = true;
				try { const module = await import(config.firebaseScript); await module.connect(root, request, cardRedirect); }
				catch (error) { root.dataset.ready = ''; root.querySelector('[data-firebase-status]').textContent = strings.network; }
				finally { button.disabled = false; }
			});
		});
		const identityForm = card.querySelector('.anar-form--identity');
		const codeForm = card.querySelector('.anar-form--code');
		card.querySelectorAll('[data-social-login]').forEach(button => button.addEventListener('click', () => {
			const url = new URL(button.href); url.searchParams.set('return', window.location.href);
			if (cardRedirect()) url.searchParams.set('redirect', cardRedirect());
			else url.searchParams.delete('redirect');
			button.href = url.toString();
		}));
		const google = card.querySelector('.anar-btn--google');
		if (google) {
			google.addEventListener('click', () => {
				const url = new URL(google.href);
				if (cardRedirect()) url.searchParams.set('redirect', cardRedirect());
				else url.searchParams.delete('redirect');
				url.searchParams.set('return', window.location.href);
				google.href = url.toString();
				google.classList.add('is-loading');
				google.setAttribute('aria-busy', 'true');
			});
		}

		// Returning through the back/forward cache must not leave the Google button spinning.
		window.addEventListener('pageshow', () => {
			if (google) {
				google.classList.remove('is-loading');
				google.removeAttribute('aria-busy');
			}
		});
		if (!identityForm || !codeForm) return;
		const identityInput = identityForm.querySelector('[name="identity"]');
		const country = identityForm.querySelector('[data-phone-country]');
		if (identityInput.type === 'tel') {
			const normalizePhone = () => {
				const raw = identityInput.value;
				// Preserve the international prefix, leading zeros and caret during edits.
				const clean = value => latinDigits(value).replace(/[^\d+]/g, '').replace(/(?!^)\+/g, '');
				const phone = clean(raw);
				if (phone === raw) return;
				const caret = clean(raw.slice(0, identityInput.selectionStart)).length;
				identityInput.value = phone;
				identityInput.setSelectionRange(caret, caret);
			};
			identityInput.addEventListener('input', normalizePhone);
			identityInput.addEventListener('change', normalizePhone);
			normalizePhone();
		}
		if (country) {
			const prefix = identityForm.querySelector('[data-phone-country-label]');
			const syncCountry = () => {
				const value = latinDigits(identityInput.value).trim();
				country.closest('.anar-country').hidden = value.includes('@');
				const international = value.replace(/^00/, '+').replace(/[\s().-]/g, '');
				if (international.startsWith('+')) {
					const match = [...country.options].filter(option => international.startsWith(option.value)).sort((a, b) => b.value.length - a.value.length)[0];
					if (match) {
						country.value = match.value;
						identityInput.value = international.slice(match.value.length);
					}
				}
				prefix.textContent = country.value;
			};
			country.addEventListener('change', () => { prefix.textContent = country.value; });
			identityInput.addEventListener('input', syncCountry);
			syncCountry();
		}
		const identitySubmit = identityForm.querySelector('[type="submit"]');
		const honeypot = identityForm.querySelector('[name="website"]');
		const codeInput = codeForm.querySelector('[name="code"]');
		const codeSubmit = codeForm.querySelector('[type="submit"]');
		// One real input preserves paste, password-manager autofill and WebOTP.
		if (codeInput.dataset.codeStyle === 'boxes') {
			const wrap = document.createElement('div'); wrap.className = 'anar-otp-boxes';
			wrap.style.setProperty('--anar-digits', otpLength);
			const cells = document.createElement('div'); cells.className = 'anar-otp-boxes__cells';
			cells.setAttribute('aria-hidden', 'true');
			for (let i = 0; i < otpLength; i++) cells.appendChild(document.createElement('span'));
			codeInput.before(wrap); wrap.append(cells, codeInput);
			const sync = () => {
				const value = latinDigits(codeInput.value).replace(/\D/g, '').slice(0, otpLength);
				[...cells.children].forEach((cell, index) => {
					cell.textContent = value[index] || '';
					cell.classList.toggle('is-current', document.activeElement === codeInput && index === Math.min(codeInput.selectionStart || 0, otpLength - 1));
				});
			};
			['input', 'focus', 'blur', 'keyup', 'click'].forEach(name => codeInput.addEventListener(name, sync));
			new MutationObserver(sync).observe(codeForm, { attributes: true, attributeFilter: ['hidden'] }); sync();
		}
		const remember = codeForm.querySelector('[name="remember"]');
		const sentLabel = card.querySelector('.anar-code-copy__identity');
		const notice = card.querySelector('.anar-notice');
		const resend = card.querySelector('.anar-resend');
		const resendTimer = resend.querySelector('.anar-resend__timer');
		let identity = '';
		let sentTo = '';
		let deadline = 0;
		let interval = 0;
		let verifying = false;
		let otpRequest = null;

		const message = (text, type) => {
			const link = card.querySelector('[data-billing-login]');
			if (link) link.hidden = true;
			notice.textContent = text || '';
			notice.className = 'anar-notice' + (type ? ' is-' + type : '');
			notice.hidden = !text;
		};

		const cooldownLeft = () => Math.max(0, Math.ceil((deadline - Date.now()) / 1000));

		const showStep = (step) => {
			const isCode = step === 'code';
			identityForm.hidden = isCode;
			codeForm.hidden = !isCode;
			card.classList.toggle('is-code-step', isCode);
			(isCode ? codeInput : identityInput).focus({ preventScroll: true });
		};

		// A deadline instead of a decrementing counter stays correct when background tabs throttle timers.
		const countdown = (seconds) => {
			window.clearInterval(interval);
			deadline = Date.now() + (Number(seconds) || 60) * 1000;
			const tick = () => {
				const left = cooldownLeft();
				resend.disabled = left > 0;
				resendTimer.textContent = left > 0 ? formatSeconds(left) : '';
				if (!left) window.clearInterval(interval);
			};
			tick();
			interval = window.setInterval(tick, 500);
		};

		const stopOtpListener = () => {
			if (otpRequest) otpRequest.abort();
			otpRequest = null;
		};

		// Android Chrome fills the code when the SMS ends with "@domain #code" (WebOTP).
		const listenForOtp = () => {
			if (!('OTPCredential' in window) || !window.AbortController) return;
			stopOtpListener();
			otpRequest = new AbortController();
			navigator.credentials.get({ otp: { transport: ['sms'] }, signal: otpRequest.signal })
				.then((otp) => {
					if (otp && otp.code && !codeForm.hidden) {
						codeInput.value = otp.code;
						codeInput.dispatchEvent(new Event('input'));
					}
				})
				.catch(() => {});
		};

		const sendCode = async (trigger) => {
			loading(trigger, true);
			message('');
			let result;
			try {
				result = await request('auth/request', { identity, website: honeypot.value });
			} catch (error) {
				loading(trigger, false);
				message(error.message, 'error');
				return;
			}
			loading(trigger, false);
			sentTo = identity;
			sentLabel.textContent = result.masked_identity || identity;
			codeInput.value = '';
			codeInput.classList.remove('is-invalid');
			showStep('code');
			message(result.message, 'success');
			countdown(result.resend_after);
			listenForOtp();
		};

		// Built from text nodes only, so server strings can never inject markup.
		const profileStep = (result) => {
			const text = result.profile.strings || {};
			const form = document.createElement('form');
			form.className = 'anar-form anar-form--profile';
			const title = document.createElement('p');
			title.className = 'anar-code-copy';
			title.textContent = text.title || '';
			form.appendChild(title);
			// Same markup and styles as the account page name fields.
			const fields = document.createElement('div');
			fields.className = 'anar-fields';
			form.appendChild(fields);
			const field = (name, label, autocomplete) => {
				const wrap = document.createElement('label');
				wrap.textContent = label || '';
				const input = document.createElement('input');
				input.type = 'text';
				input.name = name;
				input.required = result.profile.fields?.[name] !== 'optional';
				if (input.required) wrap.append(' *');
				input.maxLength = 60;
				input.autocomplete = autocomplete;
				wrap.appendChild(input);
				fields.appendChild(wrap);
				return input;
			};
			const autocomplete = { first_name: 'given-name', last_name: 'family-name', city: 'address-level2', company: 'organization' };
			const labels = result.profile.labels || { first_name: text.first, last_name: text.last };
			for (const name of Object.keys(result.profile.fields || labels)) {
				field(name, labels[name], autocomplete[name]);
			}
			const first = fields.querySelector('input');
			const save = document.createElement('button');
			save.type = 'submit';
			save.className = 'anar-btn anar-btn--primary';
			const saveLabel = document.createElement('span');
			saveLabel.textContent = text.save || '';
			save.appendChild(saveLabel);
			form.appendChild(save);
			const go = () => {
				card.classList.add('is-success');
				loading(save, true, strings.redirecting);
				window.location.assign(result.redirect || window.location.href);
			};
			if (!result.profile.required) {
				const skip = document.createElement('button');
				skip.type = 'button';
				skip.className = 'anar-auth__back';
				skip.textContent = text.skip || '';
				skip.addEventListener('click', go);
				form.appendChild(skip);
			}
			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				loading(save, true);
				message('');
				try {
					await request('profile/complete', { token: result.profile.token, ...Object.fromEntries(new FormData(form)) });
					go();
				} catch (error) {
					loading(save, false);
					message(error.message, 'error');
				}
			});
			codeForm.hidden = true;
			codeForm.after(form);
			message(result.message, 'success');
			first.focus({ preventScroll: true });
		};

		const verify = async () => {
			if (verifying) return;
			const code = latinDigits(codeInput.value).replace(/\D/g, '');
			if (code.length !== otpLength) {
				message(strings.codeRequired, 'error');
				codeInput.focus();
				return;
			}

			verifying = true;
			loading(codeSubmit, true);
			message('');
			try {
				const result = await request('auth/verify', {
					identity: sentTo,
					code,
					remember: remember ? remember.checked : true,
					redirect_to: cardRedirect()
				});
				stopOtpListener();
				window.clearInterval(interval);
				if (result.profile && result.profile.token) {
					// New accounts: ask for a name now that the number is proven, then continue.
					verifying = false;
					loading(codeSubmit, false);
					profileStep(result);
					return;
				}
				card.classList.add('is-success');
				message(result.message, 'success');
				// The button stays busy while the browser navigates, so the used code cannot be resubmitted.
				loading(codeSubmit, true, strings.redirecting);
				window.location.assign(result.redirect || window.location.href);
			} catch (error) {
				verifying = false;
				loading(codeSubmit, false);
				message(error.message, 'error');
				if (error.code === 'anar_billing_match') {
					const link = card.querySelector('[data-billing-login]');
					if (link) { link.hidden = false; link.focus(); }
					return;
				}
				codeInput.classList.remove('is-invalid');
				void codeInput.offsetWidth; // Restart the shake animation.
				codeInput.classList.add('is-invalid');
				if (error.code === 'anar_too_many_attempts') codeInput.value = '';
				codeInput.select();
			}
		};

		identityForm.addEventListener('submit', (event) => {
			event.preventDefault();
			identity = latinDigits(identityInput.value).trim();
			if (country && identity && !identity.includes('@') && !/^(?:\+|00)/.test(identity)) {
				identity = country.value + identity.replace(/^0/, '').replace(/[\s().-]/g, '');
			}
			if (!identity) {
				message(strings.identityRequired, 'error');
				identityInput.focus();
				return;
			}
			// Coming back with the same details during the cooldown reopens the code step instead of failing.
			if (identity === sentTo && cooldownLeft() > 0) {
				message('');
				showStep('code');
				return;
			}
			sendCode(identitySubmit);
		});

		codeForm.addEventListener('submit', (event) => {
			event.preventDefault();
			verify();
		});

		codeForm.querySelector('.anar-auth__back').addEventListener('click', () => {
			stopOtpListener();
			message('');
			showStep('identity');
			identityInput.select();
		});

		resend.addEventListener('click', () => {
			if (resend.disabled) return;
			identity = sentTo;
			sendCode(resend);
		});

		codeInput.addEventListener('input', () => {
			const digits = latinDigits(codeInput.value).replace(/\D/g, '').slice(0, otpLength);
			if (codeInput.value !== digits) codeInput.value = digits;
			codeInput.classList.remove('is-invalid');
			if (digits.length === otpLength) verify();
		});
	});

	document.querySelectorAll('.anar-panel').forEach((panel) => {
		if (panel.dataset.anarReady) return;
		panel.dataset.anarReady = '1';
		const activate = (name) => {
			panel.querySelectorAll('[data-anar-tab]').forEach((button) => {
				const active = button.dataset.anarTab === name;
				button.classList.toggle('is-active', active);
				if (active) button.setAttribute('aria-current', 'page');
				else button.removeAttribute('aria-current');
			});
			panel.querySelectorAll('[data-anar-view]').forEach((view) => {
				const active = view.dataset.anarView === name;
				view.hidden = !active;
				view.classList.toggle('is-active', active);
			});
		};

		panel.querySelectorAll('[data-anar-tab]').forEach((button) => {
			button.addEventListener('click', () => activate(button.dataset.anarTab));
		});
		panel.querySelectorAll('[data-anar-goto]').forEach((button) => {
			button.addEventListener('click', () => activate(button.dataset.anarGoto));
		});

		const form = panel.querySelector('.anar-profile-form');
		if (form) {
			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				const button = form.querySelector('[type="submit"]');
				const status = form.querySelector('.anar-form-status');
				loading(button, true);
				status.textContent = '';
				try {
					const data = Object.fromEntries(new FormData(form).entries());
					const result = await request('profile', data, true);
					status.textContent = result.message;
					status.className = 'anar-form-status is-success';
					if (result.user && result.user.display_name) {
						panel.querySelectorAll('[data-anar-display-name]').forEach((element) => {
							element.textContent = result.user.display_name;
						});
					}
				} catch (error) {
					status.textContent = error.message;
					status.className = 'anar-form-status is-error';
				} finally {
					loading(button, false);
				}
			});
		}
	});

	let passkeyAdapter;
	document.addEventListener('click', async (event) => {
		const button = event.target.closest('[data-passkey="login"]');
		if (!button) return;
		if (!passkeyAdapter) {
			passkeyAdapter = new Promise((resolve, reject) => {
				const script = document.createElement('script');
				script.src = button.dataset.passkeyScript;
				script.onload = resolve;
				script.onerror = reject;
				document.head.appendChild(script);
			});
		}
		try { await passkeyAdapter; await window.AnarPasskeys.run(button); }
		catch (error) { passkeyAdapter = null; const status = button.parentElement.querySelector('[data-passkey-status]'); if (status) status.textContent = button.dataset.passkeyError; }
	});
})();
