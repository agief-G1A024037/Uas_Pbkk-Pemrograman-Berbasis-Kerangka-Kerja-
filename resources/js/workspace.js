if (document.body.classList.contains('workspace')) {
    document.addEventListener('invalid', event => {
        const field = event.target;
        const validity = field.validity;
        if (validity.customError) return;
        const error = validity.valueMissing ? 'Kolom ini wajib diisi.'
            : validity.badInput || validity.stepMismatch ? 'Masukkan bilangan bulat.'
            : validity.rangeUnderflow ? 'Nilai minimal ' + field.min + '.'
            : validity.rangeOverflow ? 'Nilai maksimal ' + field.max + '.' : '';
        if (error) {
            field.setCustomValidity(error);
            field.addEventListener('input', () => field.setCustomValidity(''), { capture: true, once: true });
        }
    }, true);
    setupNavigation();
    setupDialogs();
    setupCategoryEditor();
    const form = document.querySelector('#mutasi');
    if (form) setupMovement(form);
}

function setupNavigation() {
    const button = document.querySelector('.ws-menu');
    const menu = document.querySelector('#navigasi');
    const close = () => button.setAttribute('aria-expanded', 'false');

    button.addEventListener('click', () => {
        button.setAttribute('aria-expanded', String(button.getAttribute('aria-expanded') !== 'true'));
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
            close();
            button.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target) && !button.contains(event.target)) close();
    });
}

function setupDialogs() {
    const dialog = document.querySelector('#konfirmasi');
    const accept = dialog.querySelector('[data-accept]');
    let pending;
    let confirmed;

    document.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
    accept.addEventListener('click', () => {
        dialog.close();
        confirmed = pending;
        pending.requestSubmit();
        confirmed = null;
    });

    // Pulihkan isi tombol jika halaman dibuka lagi dari cache tombol kembali.
    const previous = new WeakMap();
    document.addEventListener('submit', event => {
        const form = event.target;
        if (form.dataset.busy) {
            event.preventDefault();
            return;
        }
        if (form.dataset.confirm && form !== confirmed) {
            event.preventDefault();
            pending = form;
            dialog.querySelector('h2').textContent = form.dataset.confirm;
            dialog.querySelector('p').textContent = form.dataset.message;
            accept.textContent = form.dataset.action;
            dialog.showModal();
            return;
        }
        const submit = form.querySelector('button[type="submit"]');
        if (!submit || form.method !== 'post') return;
        form.dataset.busy = 'true';
        form.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        previous.set(submit, [...submit.childNodes]);
        submit.textContent = 'Memproses…';
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-busy]').forEach(form => {
            const button = form.querySelector('button[type="submit"]');
            button.disabled = false;
            button.replaceChildren(...previous.get(button));
            previous.delete(button);
            delete form.dataset.busy;
            form.removeAttribute('aria-busy');
        });
    });
}

function setupCategoryEditor() {
    const editor = document.querySelector('#kategori');
    if (!editor) return;
    const form = editor.querySelector('form');
    const buttons = [...document.querySelectorAll('[data-category]')];
    const input = form.elements.namedItem('name');

    function open(button, retry = false) {
        const id = button.dataset.category;
        form.action = button.dataset.url;
        form.elements.editing.value = id;
        form.elements._method.value = id ? 'PUT' : 'POST';
        editor.querySelector('h2').textContent = id ? 'Ubah kategori' : 'Tambah kategori';
        if (!retry) {
            input.value = button.dataset.name || '';
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
            const error = editor.querySelector('.ws-error');
            if (error) error.hidden = true;
        }
        editor.showModal();
        input.focus();
    }
    buttons.forEach(button => button.addEventListener('click', () => open(button)));
    if (editor.hasAttribute('data-reopen')) {
        const previous = buttons.find(button => button.dataset.category === form.elements.editing.value);
        if (previous) {
            previous.focus();
            open(previous, true);
        }
    }
}

function setupMovement(form) {
    const quantity = form.elements.quantity;
    const expected = form.elements.expected_stock;
    const id = form.querySelector('[name="product_id"]');
    const search = form.querySelector('#product_id');
    const text = (key, value) => { form.querySelector('[data-' + key + ']').textContent = value; };
    const max = Number(quantity.max);
    let product;

    function preview() {
        const out = form.elements.type.value === 'OUT';
        const amount = quantity.valueAsNumber;
        form.querySelector('[data-preview]').hidden = !product;
        form.querySelector('[data-placeholder]').hidden = !!product;
        text('unit-label', product?.unit || '');
        quantity.setCustomValidity('');
        if (!product) return;

        const before = Number(product.stock);
        const balance = before + (out ? -amount : amount);
        const units = n => n + ' ' + product.unit;
        let warning = '';
        if (quantity.value && (!Number.isSafeInteger(amount) || amount < 1 || amount > max)) {
            warning = 'Masukkan jumlah bulat antara 1 dan ' + max + '.';
        } else if (balance < 0) {
            warning = 'Jumlah keluar melebihi stok yang tersedia.';
        } else if (balance > max) {
            warning = 'Stok akhir melebihi batas ' + units(max) + '.';
        }
        const valid = !warning && amount > 0;
        text('product', product.name);
        text('before', units(before));
        text('minimum', units(product.min));
        text('type', out ? 'Keluar' : 'Masuk');
        text('amount', valid ? (out ? '−' : '+') + units(amount) : '—');
        text('after', valid ? units(balance) : '—');
        const hint = form.querySelector('[data-warning]');
        hint.hidden = !warning;
        hint.querySelector('span').textContent = warning;
        quantity.setCustomValidity(warning);
        quantity.setAttribute('aria-invalid', String(!!warning));
        form.dataset.message = product.name + ': ' + units(amount) + (out ? ' keluar.' : ' masuk.')
            + ' Stok berubah dari ' + before + ' menjadi ' + units(balance) + '. '
            + (out ? 'Pastikan barang sudah dikeluarkan.' : 'Pastikan barang sudah diterima.');
    }

    function select(item) {
        product = item?.dataset;
        id.value = product?.id || '';
        expected.value = product?.stock || '';
        search.setCustomValidity(product ? '' : 'Pilih satu produk dari daftar.');
        if (product) search.value = product.name + ' · ' + product.sku;
        preview();
    }
    quantity.addEventListener('input', preview);
    form.querySelectorAll('[name="type"]').forEach(radio => radio.addEventListener('change', preview));
    setupProductSearch(search, id.value, select);
}

function setupProductSearch(input, initialId, select) {
    const wrapper = input.closest('.ws-selector');
    const popup = wrapper.querySelector('.ws-options');
    const options = [...popup.querySelectorAll('[role="option"]')];
    let filtered = options;
    let active;
    let selected = options.find(option => option.dataset.id === initialId);

    function highlight(option) {
        active?.setAttribute('aria-selected', 'false');
        active = option;
        if (!active) {
            input.removeAttribute('aria-activedescendant');
            return;
        }
        active.setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', active.id);
        active.scrollIntoView({ block: 'nearest' });
    }

    function show() {
        const term = selected ? '' : input.value.toLowerCase().trim();
        filtered = options.filter(option => {
            option.hidden = !(option.dataset.name + ' ' + option.dataset.sku).toLowerCase().includes(term);
            return !option.hidden;
        });
        popup.hidden = false;
        popup.querySelector('p').hidden = filtered.length !== 0;
        input.setAttribute('aria-expanded', 'true');
        highlight(selected || filtered[0]);
    }

    function close() {
        popup.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        highlight(null);
    }

    function choose(option) {
        selected = option;
        select(option);
        close();
    }

    input.addEventListener('focus', () => {
        if (selected) input.select();
        show();
    });
    input.addEventListener('click', show);
    input.addEventListener('input', () => {
        selected = null;
        select(null);
        show();
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (popup.hidden) return show();
            if (!filtered.length) return;
            const next = filtered.indexOf(active) + (event.key === 'ArrowDown' ? 1 : -1);
            highlight(filtered[(next + filtered.length) % filtered.length]);
        } else if (event.key === 'Enter' && !popup.hidden) {
            event.preventDefault();
            if (active) choose(active);
        } else if (event.key === 'Escape' && !popup.hidden) {
            event.preventDefault();
            close();
        }
    });
    popup.addEventListener('mousedown', event => event.preventDefault());
    popup.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) choose(option);
    });
    input.addEventListener('blur', () => {
        const exact = filtered.find(option => [option.dataset.name, option.dataset.sku]
            .some(value => value.toLowerCase() === input.value.toLowerCase().trim()));
        if (!selected && exact) choose(exact);
        else close();
    });
    select(selected);
}
