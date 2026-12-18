document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        button.querySelector('i').className = visible ? 'ti ti-eye-off' : 'ti ti-eye';
    });
});

const form = document.getElementById('formProfile');
if (form) {
    const fields = ['nama', 'email', 'current_password', 'password', 'password_confirmation'];
    const inputs = Object.fromEntries(fields.map(name => [name, form.elements[name]]));
    const timers = {};
    const versions = {};
    const submit = form.querySelector('[type="submit"]');
    let saving = false;

    function show(name, message = '', valid = true) {
        const input = inputs[name];
        input.classList.toggle('is-invalid', Boolean(message));
        input.classList.toggle('is-valid', !message && valid && input.value !== '');
        input.setAttribute('aria-invalid', String(Boolean(message)));
        document.getElementById(`${name}-feedback`).textContent = message;
        return !message;
    }

    function checkPasswords() {
        const current = inputs.current_password.value;
        const password = inputs.password.value;
        const confirmation = inputs.password_confirmation.value;
        const changing = password !== '' || confirmation !== '';
        const length = [...password].length;
        const a = show('current_password', changing && !current ? 'Kata sandi saat ini wajib diisi.' : '', false);
        const b = show('password', changing && !password ? 'Kata sandi baru wajib diisi.' : password && length < 8 ? 'Kata sandi baru minimal 8 karakter.' : length > 72 ? 'Kata sandi baru maksimal 72 karakter.' : '');
        const c = show('password_confirmation', changing && !confirmation ? 'Ulangi kata sandi baru.' : confirmation !== password ? 'Konfirmasi kata sandi tidak sama.' : '');
        return a && b && c;
    }

    async function checkIdentity(name) {
        const input = inputs[name];
        const value = input.value.trim();
        const version = versions[name] = (versions[name] || 0) + 1;
        const label = name === 'nama' ? 'Nama lengkap' : 'Email';
        if (!value) return show(name, `${label} wajib diisi.`);
        if ([...value].length > (name === 'nama' ? 100 : 150)) return show(name, `${label} terlalu panjang.`);
        if (name === 'email' && input.validity.typeMismatch) return show(name, 'Format email tidak valid.');
        const unchanged = () => versions[name] === version && input.value.trim() === value;
        try {
            const response = await fetch(form.dataset.cekUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value},
                body: JSON.stringify({kolom: name, nilai: value})
            });
            if (!unchanged()) return false;
            if (!response.ok) return show(name, '', false);
            const result = await response.json();
            if (!unchanged()) return false;
            return show(name, result.pesan || '');
        } catch {
            return unchanged() && show(name, '', false);
        }
    }

    ['nama', 'email'].forEach(name => {
        inputs[name].addEventListener('input', () => {
            clearTimeout(timers[name]);
            versions[name] = (versions[name] || 0) + 1;
            show(name, '', false);
            timers[name] = setTimeout(() => checkIdentity(name), 400);
        });
        inputs[name].addEventListener('blur', () => {
            clearTimeout(timers[name]);
            checkIdentity(name);
        });
    });
    fields.slice(2).forEach(name => inputs[name].addEventListener('input', checkPasswords));

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        saving = true;
        submit.disabled = true;
        Object.values(timers).forEach(clearTimeout);
        const snapshot = fields.map(name => inputs[name].value);
        const passwordsValid = checkPasswords();
        const identityValid = await Promise.all(['nama', 'email'].map(checkIdentity));
        if (passwordsValid && identityValid.every(Boolean) && fields.every((name, i) => inputs[name].value === snapshot[i])) {
            HTMLFormElement.prototype.submit.call(form);
            return;
        }
        saving = false;
        submit.disabled = false;
        form.querySelector('.is-invalid')?.focus();
    });
}
