/* Loaded only after a visitor chooses Firebase phone sign-in. */
export async function connect(root, request, redirect) {
	const config = JSON.parse(root.dataset.firebase);
	const [{ initializeApp }, api] = await Promise.all([
		import('https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js'),
		import('https://www.gstatic.com/firebasejs/11.10.0/firebase-auth.js')
	]);
	const app = initializeApp(config, 'anar-' + Math.random().toString(36).slice(2));
	const auth = api.getAuth(app);
	const form = root.querySelector('form');
	let verifier = new api.RecaptchaVerifier(auth, root.querySelector('[data-firebase-recaptcha]'), { size: 'invisible' });
	let confirmation;
	let state;
	form.addEventListener('submit', async event => {
		event.preventDefault();
		const button = form.querySelector('button'); const status = root.querySelector('[data-firebase-status]');
		button.disabled = true; status.textContent = '';
		try {
			if (!confirmation) {
				if (!verifier) verifier = new api.RecaptchaVerifier(auth, root.querySelector('[data-firebase-recaptcha]'), { size: 'invisible' });
				const begun = await request('firebase/begin', { phone: form.elements.phone.value });
				state = begun.state;
				confirmation = await api.signInWithPhoneNumber(auth, begun.phone, verifier);
				form.elements.phone.readOnly = true; root.querySelector('[data-firebase-code]').hidden = false;
				form.elements.code.required = true; form.elements.code.focus();
			} else {
				const result = await confirmation.confirm(form.elements.code.value.trim());
				const token = await result.user.getIdToken();
				const completed = await request('firebase/verify', { state, token, redirect_to: redirect() });
				await api.signOut(auth); verifier.clear();
				window.location.assign(completed.redirect || window.location.href);
			}
		} catch (error) {
			status.textContent = window.AnarLogin?.strings?.firebaseFailed || error.message;
			if (!confirmation || !String(error.code || '').startsWith('auth/invalid-verification-code')) {
				if (verifier) verifier.clear(); verifier = null; confirmation = null;
				form.elements.phone.readOnly = false; root.querySelector('[data-firebase-code]').hidden = true; form.elements.code.value = ''; form.elements.code.required = false;
			}
		} finally { button.disabled = false; }
	});
}
