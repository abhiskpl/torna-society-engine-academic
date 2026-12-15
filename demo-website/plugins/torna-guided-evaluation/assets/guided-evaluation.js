(() => {
	'use strict';

	const forms = document.querySelectorAll('[data-torna-guided-evaluation]');
	forms.forEach((form) => {
		const accountSelect = form.querySelector('#evaluation-role');
		const roleDescription = form.querySelector('#role-description');
		const passwordWrap = form.querySelector('[data-evaluation-password]');
		const password = form.querySelector('#evaluation-password');
		const passwordToggle = form.querySelector('.evaluation-password-toggle');
		const submit = form.querySelector('[data-evaluation-submit]');
		const loading = form.querySelector('[data-evaluation-loading]');
		const error = form.querySelector('.evaluation-error');

		if (!accountSelect || !roleDescription || !passwordWrap || !password || !submit) return;

		const updateAccount = () => {
			const option = accountSelect.options[accountSelect.selectedIndex];
			const selected = Boolean(accountSelect.value && option && !option.disabled);
			const requiresPassword = selected && option.dataset.requiresPassword === 'true';

			passwordWrap.hidden = !requiresPassword;
			password.disabled = !requiresPassword;
			password.required = requiresPassword;
			if (!requiresPassword) {
				password.value = '';
				password.type = 'password';
				if (passwordToggle) {
					passwordToggle.textContent = 'Show';
					passwordToggle.setAttribute('aria-pressed', 'false');
				}
			}

			roleDescription.textContent = selected
				? option.dataset.description || 'Selected evaluation account.'
				: 'Choose an available evaluation account to see its access description.';
			submit.disabled = !selected || (requiresPassword && !password.value);
			if (error) error.hidden = true;
		};

		accountSelect.addEventListener('change', updateAccount);
		password.addEventListener('input', updateAccount);

		if (passwordToggle) {
			passwordToggle.addEventListener('click', () => {
				const show = password.type === 'password';
				password.type = show ? 'text' : 'password';
				passwordToggle.textContent = show ? 'Hide' : 'Show';
				passwordToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
			});
		}

		form.addEventListener('submit', (event) => {
			const option = accountSelect.options[accountSelect.selectedIndex];
			const requiresPassword = option && option.dataset.requiresPassword === 'true';
			if (submit.disabled || !accountSelect.value || (requiresPassword && !password.value)) {
				event.preventDefault();
				return;
			}

			if (form.dataset.previewOnly === 'true') {
				event.preventDefault();
				let previewError = form.querySelector('.evaluation-error');
				if (!previewError) {
					previewError = document.createElement('p');
					previewError.className = 'evaluation-error';
					previewError.setAttribute('role', 'alert');
					form.prepend(previewError);
				}
				previewError.textContent = 'This local preview does not authenticate users.';
				return;
			}

			submit.disabled = true;
			submit.setAttribute('aria-busy', 'true');
			if (loading) loading.hidden = false;
		});

		updateAccount();
	});
})();