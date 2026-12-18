import './workspace.js';

const login = document.querySelector('#masuk');
if (login) {
    const email = login.elements.email;
    const password = login.elements.password;
    const passwordField = login.querySelector('[data-password]');
    const emailField = login.querySelector('[data-email]');
    const identity = login.querySelector('.identity');
    const reveal = login.querySelector('.reveal');
    const submit = login.querySelector('[type="submit"]');
    const message = login.querySelector('[role="alert"]');

    function updateVisibility(show) {
        password.type = show ? 'text' : 'password';
        reveal.setAttribute('aria-pressed', String(show));
        reveal.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        reveal.children[0].toggleAttribute('hidden', show);
        reveal.children[1].toggleAttribute('hidden', !show);
    }

    function focusLogin() {
        (passwordField.hidden ? email : password).focus({ preventScroll: true });
    }

    function changeStep(askPassword) {
        passwordField.hidden = identity.hidden = !askPassword;
        emailField.hidden = askPassword;
        identity.querySelector('span').textContent = email.value;
        email.readOnly = askPassword;
        password.required = askPassword;
        submit.querySelector('span').textContent = askPassword ? 'Masuk' : 'Lanjutkan';
        message.hidden = true;
        updateVisibility(false);
        focusLogin();
    }

    login.noValidate = true;
    email.readOnly = emailField.hidden;
    login.addEventListener('submit', (event) => {
        const stepOne = passwordField.hidden;
        const field = stepOne ? email : password;
        email.value = email.value.trim();
        if (!field.validity.valid) {
            event.preventDefault();
            message.querySelector('span').textContent = stepOne
                ? 'Masukkan alamat email yang valid.' : 'Masukkan kata sandi.';
            message.hidden = false;
            field.setAttribute('aria-invalid', 'true');
            field.focus();
        } else if (stepOne) {
            event.preventDefault();
            changeStep(true);
        } else {
            submit.disabled = true;
            submit.querySelector('span').textContent = 'Memeriksa…';
        }
    });

    login.addEventListener('input', (event) => {
        event.target.removeAttribute('aria-invalid');
        message.hidden = true;
    });
    login.querySelector('[data-edit]').addEventListener('click', () => {
        password.value = '';
        changeStep(false);
    });
    reveal.addEventListener('click', () => updateVisibility(password.type === 'password'));

    document.querySelectorAll('a[href="#masuk"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            document.querySelector('.hero').scrollIntoView({ block: 'center' });
            focusLogin();
        });
    });
    if (login.dataset.focus === 'true' || location.hash === '#masuk') focusLogin();
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.querySelector('span').textContent = passwordField.hidden ? 'Lanjutkan' : 'Masuk';
    });
}

const strip = document.querySelector('#prioritas');
if (strip) {
    const [previous, next] = document.querySelectorAll('[data-slide]');
    const update = () => {
        const end = strip.scrollWidth - strip.clientWidth;
        previous.disabled = strip.scrollLeft < 1;
        next.disabled = strip.scrollLeft >= end - 1;
    };
    function slide(direction) {
        const step = strip.children[1].offsetLeft - strip.firstElementChild.offsetLeft;
        strip.scrollBy({ left: step * direction });
    }
    [previous, next].forEach((button) => {
        button.addEventListener('click', () => slide(Number(button.dataset.slide)));
    });
    strip.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            slide(event.key === 'ArrowLeft' ? -1 : 1);
        }
    });
    strip.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(update).observe(strip);
    update();
}
