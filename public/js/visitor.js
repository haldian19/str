/* Starbas Coffee - Visitor ordering (Laravel AJAX client) */
(() => {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const state = {
        settings: {},
        categories: [],
        menus: [],
        cart: new Map(),
        category: 'Semua',
        proofFile: null,
        step: 1,
        orders: [],
    };

    const $ = (id) => document.getElementById(id);
    const money = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    const num = (value) => Number(value || 0);
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[ch]));

    function firstError(data, fallback) {
        if (data && data.errors) {
            const values = Object.values(data.errors).flat();
            if (values.length) return values[0];
        }
        return (data && data.message) || fallback;
    }

    async function api(url, options = {}) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
        if (options.body && !(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(url, { ...options, headers: { ...headers, ...(options.headers || {}) } });
        let data = {};
        try { data = await response.json(); } catch (_) { /* no body */ }

        if (!response.ok) throw new Error(firstError(data, 'Terjadi kesalahan. Coba lagi.'));

        return data;
    }

    function toast(message, type = 'success') {
        const wrap = $('toast-container');
        const element = document.createElement('div');
        element.className = 'toast ' + type;
        element.textContent = message;
        wrap.appendChild(element);
        setTimeout(() => {
            element.style.opacity = '0';
            element.style.transition = 'opacity .25s ease';
            setTimeout(() => element.remove(), 260);
        }, 3500);
    }

    // ---------- Bootstrap ----------
    async function boot() {
        try {
            const data = await api(window.STARBAS_VISITOR.bootstrapUrl);
            state.settings = data.settings || {};
            state.categories = data.categories || [];
            state.menus = data.menus || [];

            const storeInfo = $('visitor-store-info');
            if (storeInfo) {
                const address = (state.settings.store_address || '').trim();
                storeInfo.textContent = address ? 'Lokasi toko: ' + address : '';
                storeInfo.style.display = address ? '' : 'none';
            }
            $('visitor-tax-rate').textContent = num(state.settings.tax_rate) + '%';
            renderCategoryChips();
            renderProducts();
            renderCart();
            setStep(1);
        } catch (exception) {
            toast(exception.message || 'Gagal memuat menu.', 'error');
        }
    }

    // ---------- Steps ----------
    function setStep(step) {
        state.step = step;

        const sections = {
            1: 'visitor-step-menu',
            2: 'visitor-step-identity',
            3: 'visitor-step-payment',
            4: 'visitor-step-success',
        };

        Object.entries(sections).forEach(([key, id]) => {
            $(id).style.display = Number(key) === step ? '' : 'none';
        });

        document.querySelectorAll('[data-step-label]').forEach((label) => {
            const value = Number(label.dataset.stepLabel);
            label.classList.toggle('active', value === step);
            label.classList.toggle('done', value < step);
        });

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // ---------- Identity ----------
    function identity() {
        return {
            name: $('visitor-name').value.trim(),
            phone: $('visitor-phone').value.trim(),
            address: '',
        };
    }

    function identityValid() {
        const value = identity();
        return value.name.length > 0
            && value.phone.replace(/\D+/g, '').length >= 8;
    }

    function updateGreeting() {
        const value = identity();
        $('visitor-greeting').textContent = value.name
            ? `Halo ${value.name}, silakan pilih menu favorit Anda.`
            : 'Pilih menu favorit Anda terlebih dahulu.';
    }

    $('visitor-to-payment').addEventListener('click', () => {
        if (!state.cart.size) {
            toast('Pilih minimal satu menu.', 'error');
            return;
        }

        updateGreeting();
        setStep(2);

        if (!identity().name) {
            $('visitor-name').focus();
        }
    });

    $('visitor-back-menu').addEventListener('click', () => {
        updateGreeting();
        setStep(1);
    });

    $('visitor-to-payment-confirm').addEventListener('click', () => {
        if (!state.cart.size) {
            toast('Pilih minimal satu menu.', 'error');
            setStep(1);
            return;
        }

        const value = identity();

        if (!value.name) {
            toast('Nama wajib diisi.', 'error');
            $('visitor-name').focus();
            return;
        }
        if (value.phone.replace(/\D+/g, '').length < 8) {
            toast('Nomor HP minimal 8 digit.', 'error');
            $('visitor-phone').focus();
            return;
        }

        renderPayment();
        setStep(3);
    });

    // ---------- Menu ----------
    function renderCategoryChips() {
        const wrap = $('visitor-category-chips');
        const names = ['Semua', ...state.categories.map((category) => category.name)];
        wrap.innerHTML = names.map((name) => {
            return `<button class="chip ${name === state.category ? 'active' : ''}" data-category="${esc(name)}">${esc(name)}</button>`;
        }).join('');

        wrap.querySelectorAll('[data-category]').forEach((chip) => {
            chip.addEventListener('click', () => {
                state.category = chip.dataset.category;
                renderCategoryChips();
                renderProducts();
            });
        });
    }

    function menuById(id) {
        return state.menus.find((menu) => Number(menu.id) === Number(id));
    }

    function renderProducts() {
        const grid = $('visitor-product-grid');
        const items = state.menus.filter((menu) => {
            return state.category === 'Semua' || menu.category === state.category;
        });

        if (!items.length) {
            grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1">Belum ada menu pada kategori ini.</div>';
            return;
        }

        grid.innerHTML = items.map((menu) => {
            const stock = num(menu.stock);
            const disabled = stock <= 0;
            const image = menu.image_url
                ? `<img src="${esc(menu.image_url)}" alt="${esc(menu.name)}" loading="lazy" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'product-icon',innerHTML:'<i class=\'fa-solid fa-mug-hot\'></i>',style:'font-size:34px;padding:18px 0;text-align:center;color:var(--brand)'}))">`
                : '<div class="product-icon" style="font-size:34px;padding:18px 0;text-align:center;color:var(--brand)"><i class="fa-solid fa-mug-hot"></i></div>';

            return `
                <div class="visitor-product ${disabled ? 'out' : ''}">
                    ${image}
                    <div class="visitor-product-body">
                        <div class="visitor-product-name">${esc(menu.name)}</div>
                        <div class="visitor-product-desc">${esc(menu.description || menu.category)}</div>
                        <div class="visitor-product-foot">
                            <span class="visitor-price">${money(menu.price)}</span>
                            ${disabled
                                ? '<span class="badge badge-out">Habis</span>'
                                : `<button class="btn btn-primary btn-sm" data-add="${menu.id}">Tambah</button>`}
                        </div>
                    </div>
                </div>`;
        }).join('');

        grid.querySelectorAll('[data-add]').forEach((button) => {
            button.addEventListener('click', () => addToCart(Number(button.dataset.add)));
        });
    }

    function addToCart(menuId) {
        const menu = menuById(menuId);
        if (!menu) return;
        const current = state.cart.get(menuId) || 0;
        if (current + 1 > num(menu.stock)) {
            toast(`Stok ${menu.name} tidak mencukupi.`, 'error');
            return;
        }
        state.cart.set(menuId, current + 1);
        renderCart();
        toast(`${menu.name} ditambahkan.`);
    }

    function changeQty(menuId, delta) {
        const menu = menuById(menuId);
        const current = state.cart.get(menuId) || 0;
        const next = current + delta;

        if (next <= 0) {
            state.cart.delete(menuId);
        } else if (menu && next > num(menu.stock)) {
            toast(`Stok ${menu.name} hanya ${menu.stock} porsi.`, 'error');
            return;
        } else {
            state.cart.set(menuId, next);
        }

        renderCart();
    }

    function totals() {
        let subtotal = 0;
        state.cart.forEach((qty, menuId) => {
            const menu = menuById(menuId);
            if (menu) subtotal += num(menu.price) * qty;
        });
        const rate = num(state.settings.tax_rate);
        const tax = Math.round(subtotal * rate / 100);
        return { subtotal, tax, rate, total: subtotal + tax };
    }

    function renderCart() {
        const wrap = $('visitor-cart-items');
        let count = 0;
        state.cart.forEach((qty) => { count += qty; });
        $('visitor-cart-count').textContent = count + ' item';

        if (!state.cart.size) {
            wrap.innerHTML = '<div class="cart-empty"><div class="empty-icon"><i class="fa-solid fa-basket-shopping"></i></div>Belum ada menu dipilih.</div>';
        } else {
            const rows = [];
            state.cart.forEach((qty, menuId) => {
                const menu = menuById(menuId);
                if (!menu) return;
                rows.push(`
                    <div class="cart-item">
                        <div>
                            <div class="cart-item-name">${esc(menu.name)}</div>
                            <div class="cart-item-price">${money(menu.price)}</div>
                        </div>
                        <div class="cart-item-right">
                            <div class="qty-control">
                                <button class="qty-btn" data-minus="${menuId}" aria-label="Kurangi">&minus;</button>
                                <span class="qty-val">${qty}</span>
                                <button class="qty-btn" data-plus="${menuId}" aria-label="Tambah">+</button>
                            </div>
                            <div class="cart-line-total">${money(num(menu.price) * qty)}</div>
                        </div>
                    </div>`);
            });
            wrap.innerHTML = rows.join('');
            wrap.querySelectorAll('[data-minus]').forEach((button) => {
                button.addEventListener('click', () => changeQty(Number(button.dataset.minus), -1));
            });
            wrap.querySelectorAll('[data-plus]').forEach((button) => {
                button.addEventListener('click', () => changeQty(Number(button.dataset.plus), 1));
            });
        }

        const value = totals();
        const hasItems = state.cart.size > 0;

        $('visitor-subtotal').textContent = hasItems ? money(value.subtotal) : '-';
        $('visitor-tax').textContent = hasItems ? money(value.tax) : '-';
        $('visitor-total').textContent = hasItems ? money(value.total) : '-';
        $('visitor-to-payment').disabled = !hasItems;
    }

    // ---------- Payment ----------
    function renderPayment() {
        const value = identity();
        if (!identityValid()) {
            toast('Lengkapi nama dan nomor HP terlebih dahulu.', 'error');
            setStep(2);
            return;
        }

        const summary = totals();
        $('payment-customer').textContent = `${value.name} - ${value.phone}`;
        $('payment-subtotal').textContent = money(summary.subtotal);
        $('payment-tax').textContent = `${money(summary.tax)} (${summary.rate}%)`;
        $('payment-total').textContent = money(summary.total);
        $('qris-total-hint').textContent = money(summary.total);

        const rows = [];
        state.cart.forEach((qty, menuId) => {
            const menu = menuById(menuId);
            if (!menu) return;
            rows.push(`<div class="visitor-line"><span>${esc(menu.name)} x ${qty}</span><strong>${money(num(menu.price) * qty)}</strong></div>`);
        });
        $('payment-items').innerHTML = rows.join('');

        $('qris-image').src = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=0&data='
            + encodeURIComponent(`STARBAS-COFFEE-QRIS|${value.name}|${summary.total}`);

        renderCart();
    }

    $('visitor-back-data').addEventListener('click', () => setStep(2));

    // Proof upload
    const dropzone = $('proof-dropzone');
    const proofInput = $('proof-input');
    const preview = $('proof-preview');
    const hint = $('proof-hint');

    function acceptProof(file) {
        if (!file) return;

        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) {
            toast('Bukti harus berformat JPG, PNG, atau WEBP.', 'error');
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            toast('Ukuran bukti pembayaran maksimal 2 MB.', 'error');
            return;
        }

        state.proofFile = file;

        const reader = new FileReader();
        reader.onload = (event) => {
            preview.src = event.target.result;
            preview.style.display = 'block';
            hint.innerHTML = `<strong>${esc(file.name)}</strong><br><span class="muted">${file.size < 1024 ? '1' : (file.size / 1024).toFixed(0)} KB - klik untuk mengganti</span>`;
        };
        reader.readAsDataURL(file);
    }

    dropzone.addEventListener('click', () => proofInput.click());
    dropzone.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            proofInput.click();
        }
    });
    proofInput.addEventListener('change', () => acceptProof(proofInput.files[0]));

    ['dragenter', 'dragover'].forEach((name) => {
        dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            dropzone.classList.add('drag');
        });
    });
    ['dragleave', 'drop'].forEach((name) => {
        dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            dropzone.classList.remove('drag');
        });
    });
    dropzone.addEventListener('drop', (event) => {
        const file = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files[0] : null;
        acceptProof(file);
    });

    // Submit
    $('visitor-submit').addEventListener('click', async () => {
        if (!state.cart.size) {
            toast('Keranjang masih kosong.', 'error');
            setStep(1);
            return;
        }
        if (!identityValid()) {
            toast('Lengkapi nama dan nomor HP terlebih dahulu.', 'error');
            setStep(2);
            return;
        }
        if (!state.proofFile) {
            toast('Unggah bukti pembayaran QRIS terlebih dahulu.', 'error');
            dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const value = identity();
        const form = new FormData();
        form.append('customer_name', value.name);
        form.append('customer_phone', value.phone);
        form.append('note', $('payment-note').value.trim());
        form.append('proof', state.proofFile);

        let index = 0;
        state.cart.forEach((qty, menuId) => {
            form.append(`items[${index}][menu_id]`, menuId);
            form.append(`items[${index}][qty]`, qty);
            index += 1;
        });

        const button = $('visitor-submit');
        button.disabled = true;
        button.textContent = 'Mengirim...';

        try {
            const data = await api(window.STARBAS_VISITOR.orderUrl, { method: 'POST', body: form });
            const order = data.order || {};

            state.orders.push(order);
            $('success-code').textContent = order.code || '-';
            $('success-message').textContent = data.message || 'Menunggu verifikasi pembayaran oleh kasir.';
            setStep(4);

            state.cart.clear();
            state.proofFile = null;
            proofInput.value = '';
            preview.style.display = 'none';
            preview.removeAttribute('src');
            hint.innerHTML = 'Klik atau seret foto/screenshot bukti QRIS ke sini.<br><span class="muted">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>';
            $('payment-note').value = '';
            renderCart();
        } catch (exception) {
            toast(exception.message, 'error');
        } finally {
            button.disabled = false;
            button.textContent = 'Kirim Pesanan & Bukti';
        }
    });

    $('visitor-new-order').addEventListener('click', () => {
        state.cart.clear();
        state.category = 'Semua';
        renderCategoryChips();
        renderProducts();
        renderCart();
        updateGreeting();
        setStep(1);
    });

    // ---------- Init ----------
    boot();
})();
