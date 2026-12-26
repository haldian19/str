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
        lastOrder: null,
        statusTimer: null,
        coords: null,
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

    const LAST_ORDER_KEY = 'starbas_visitor_last_order';

    function normalizeLastOrder(order) {
        if (!order || !order.code) return null;
        const phone = order.customer_phone || order.phone || '';
        if (!phone) return null;
        return { ...order, customer_phone: phone, phone };
    }
    function saveLastOrder(order) {
        const normalized = normalizeLastOrder(order);
        if (!normalized) return;
        try { localStorage.setItem(LAST_ORDER_KEY, JSON.stringify(normalized)); } catch (_) {}
    }
    function loadLastOrder() {
        try {
            const raw = localStorage.getItem(LAST_ORDER_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return normalizeLastOrder(parsed);
        } catch (_) { return null; }
    }
    function clearLastOrder() {
        try { localStorage.removeItem(LAST_ORDER_KEY); } catch (_) {}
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

            const saved = loadLastOrder();
            if (saved) {
                state.lastOrder = saved;
                renderOrderStatus(saved, 'Memuat status pesanan terakhir...');
                setStep(4);
                startStatusPolling();
                return;
            }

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
            const el = $(id);
            const show = Number(key) === step;
            el.style.display = show ? '' : 'none';
            el.classList.toggle('st-6b99de8b', !show);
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

    function storeCoordsConfigured() {
        return state.settings && state.settings.store_lat != null && state.settings.store_lng != null
            && state.settings.store_lat !== '' && state.settings.store_lng !== '';
    }

    async function getVisitorCoords() {
        if (!storeCoordsConfigured()) return null;
        if (state.coords && typeof state.coords.lat === 'number' && typeof state.coords.lng === 'number') return state.coords;
        if (!navigator.geolocation) {
            throw new Error('Perangkat Anda tidak mendukung lokasi. Aktifkan lokasi untuk melanjutkan pemesanan.');
        }
        const getPos = (opts) => new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, opts);
        });
        let position;
        try {
            position = await getPos({ enableHighAccuracy: true, timeout: 12000, maximumAge: 0 });
        } catch (firstErr) {
            try {
                position = await getPos({ enableHighAccuracy: false, timeout: 12000, maximumAge: 60000 });
            } catch (err) {
                const msg = err && err.code === 1
                    ? 'Izin lokasi ditolak. Aktifkan izin lokasi browser untuk melanjutkan pemesanan.'
                    : (err && err.code === 2
                        ? 'Lokasi tidak tersedia. Pastikan GPS/lokasi perangkat aktif.'
                        : 'Gagal mendapatkan lokasi. Pastikan GPS/lokasi aktif lalu coba lagi.');
                throw new Error(msg);
            }
        }
        state.coords = { lat: position.coords.latitude, lng: position.coords.longitude, accuracy: position.coords.accuracy || null };
        return state.coords;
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

    $('visitor-to-payment-confirm').addEventListener('click', async () => {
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

        const btn = $('visitor-to-payment-confirm');
        const original = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Memeriksa lokasi...';
        try {
            const ok = await renderPayment();
            if (ok) setStep(3);
        } finally {
            btn.disabled = false;
            btn.textContent = original;
        }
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
            grid.innerHTML = '<div class="empty-state st-068a8ddc">Belum ada menu pada kategori ini.</div>';
            return;
        }

        grid.innerHTML = items.map((menu) => {
            const stock = num(menu.stock);
            const disabled = stock <= 0;
            const image = menu.image_url
                ? `<img src="${esc(menu.image_url)}" alt="${esc(menu.name)}" loading="lazy" data-visitor-menu-image>`
                : '<div class="product-icon st-9f870e1c"><i class="fa-solid fa-mug-hot"></i></div>';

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
                                : `<button class="btn btn-primary btn-sm visitor-add-btn" data-add="${menu.id}"><i class="fa-solid fa-plus"></i><span>Tambah</span></button>`}
                        </div>
                    </div>
                </div>`;
        }).join('');

        grid.querySelectorAll('[data-add]').forEach((button) => {
            button.addEventListener('click', () => addToCart(Number(button.dataset.add)));
        });
        grid.querySelectorAll('img[data-visitor-menu-image]').forEach((img) => {
            img.addEventListener('error', () => {
                const fallback = document.createElement('div');
                fallback.className = 'product-icon st-9f870e1c';
                fallback.innerHTML = '<i class="fa-solid fa-mug-hot"></i>';
                img.replaceWith(fallback);
            });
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
    async function renderPayment() {
        const value = identity();
        if (!identityValid()) {
            toast('Lengkapi nama dan nomor HP terlebih dahulu.', 'error');
            setStep(2);
            return false;
        }
        try {
            await getVisitorCoords();
        } catch (error) {
            toast(error.message || 'Lokasi diperlukan untuk memesan.', 'error');
            return false;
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

        // Jangan kirim PII (nama/HP) ke layanan QR pihak ketiga.
        const qrData = `STARBAS-COFFEE|QRIS|TOTAL=${summary.total}`;
        const qrImg = $('qris-image');
        const qrFallback = $('qris-fallback');
        const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=10&data=' + encodeURIComponent(qrData);
        const qrAltUrl = 'https://quickchart.io/qr?size=260&margin=1&text=' + encodeURIComponent(qrData);
        if (qrFallback) qrFallback.style.display = 'none';
        if (qrImg) {
            qrImg.style.display = 'block';
            qrImg.referrerPolicy = 'no-referrer';
            qrImg.onerror = () => {
                if (qrImg.dataset.fallbackTried === '1') {
                    qrImg.style.display = 'none';
                    if (qrFallback) qrFallback.style.display = 'block';
                    return;
                }
                qrImg.dataset.fallbackTried = '1';
                qrImg.src = qrAltUrl;
            };
            qrImg.onload = () => { if (qrFallback) qrFallback.style.display = 'none'; qrImg.style.display = 'block'; };
            qrImg.dataset.fallbackTried = '';
            // set src after handlers to avoid missed cached-load edge cases
            qrImg.src = qrUrl;
            if (qrImg.complete && qrImg.naturalWidth > 0) { if (qrFallback) qrFallback.style.display = 'none'; qrImg.style.display = 'block'; }
        }

        renderCart();
        return true;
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


    function stopStatusPolling() {
        if (state.statusTimer) {
            clearInterval(state.statusTimer);
            state.statusTimer = null;
        }
    }

    function statusInfo(status) {
        const map = {
            pending_verification: { label: 'Menunggu verifikasi pembayaran oleh kasir.', step: 1, done: false },
            processing: { label: 'Pembayaran terverifikasi. Pesanan sedang diproses.', step: 2, done: false },
            completed: { label: 'Pesanan selesai. Silakan ambil/terima pesanan Anda.', step: 3, done: true },
            cancelled: { label: 'Pesanan dibatalkan. Silakan hubungi kasir untuk bantuan.', step: 1, done: true, cancelled: true },
        };
        return map[status] || { label: 'Status pesanan diperbarui.', step: 1, done: false };
    }

    function renderOrderStatus(order, message) {
        if (!order) return;
        $('success-code').textContent = order.code || '-';
        const info = statusInfo(order.status);
        const statusEl = $('success-message');
        statusEl.textContent = message || info.label;
        statusEl.style.color = order.status === 'cancelled' ? '#dc2626' : (order.status === 'completed' ? '#15803d' : (order.status === 'processing' ? '#b45309' : '#6b7280'));
        $('status-name').textContent = order.customer_name || state.lastOrder?.name || '-';
        $('status-phone').textContent = order.customer_phone || order.phone || state.lastOrder?.customer_phone || state.lastOrder?.phone || '-';
        $('status-method').textContent = order.payment_method || 'QRIS';
        $('status-total').textContent = money(order.total || 0);

        const items = order.items || [];
        $('status-items').innerHTML = items.length
            ? items.map((item) => `
                <div class="proof-item-row">
                    <span>${esc(item.name || item.menu_name)} <span class="muted">x${num(item.qty)}</span></span>
                    <strong>${money(item.line_total || (num(item.price) * num(item.qty)))}</strong>
                </div>`).join('')
            : '<div class="muted">Detail item tidak tersedia.</div>';

        const noteWrap = $('status-note-wrap');
        if (order.note) {
            noteWrap.style.display = '';
            noteWrap.classList.remove('st-6b99de8b');
            $('status-note').textContent = order.note;
        } else {
            noteWrap.style.display = 'none';
            noteWrap.classList.add('st-6b99de8b');
            $('status-note').textContent = '';
        }

        const steps = ['pending_verification', 'processing', 'completed'];
        const activeIndex = steps.indexOf(order.status);
        document.querySelectorAll('[data-status-step]').forEach((el) => {
            const stepStatus = el.dataset.statusStep;
            const idx = steps.indexOf(stepStatus);
            el.classList.toggle('active', idx === activeIndex);
            el.classList.toggle('done', activeIndex > idx || (order.status === 'completed' && idx === activeIndex));
            el.classList.toggle('cancelled', order.status === 'cancelled');
        });
        document.querySelectorAll('.status-line').forEach((line, idx) => {
            line.classList.toggle('active', activeIndex > idx);
            line.classList.toggle('cancelled', order.status === 'cancelled');
        });
    }

    async function fetchOrderStatus() {
        if (!state.lastOrder || !window.STARBAS_VISITOR.statusUrl) return;
        const phone = state.lastOrder.customer_phone || state.lastOrder.phone || '';
        if (!state.lastOrder.code || !phone) return;
        try {
            const url = window.STARBAS_VISITOR.statusUrl
                + '?code=' + encodeURIComponent(state.lastOrder.code)
                + '&phone=' + encodeURIComponent(phone);
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await response.json().catch(() => ({}));
            if (response.status === 404) {
                // Jangan menimpa status yang sudah tampil; bisa karena data lokal lama/tidak cocok.
                return;
            }
            if (!response.ok) return;
            if (data.order) {
                state.lastOrder = {
                    ...(state.lastOrder || {}),
                    ...data.order,
                    code: data.order.code || state.lastOrder?.code,
                    customer_phone: data.order.customer_phone || state.lastOrder?.customer_phone || state.lastOrder?.phone,
                    phone: data.order.customer_phone || state.lastOrder?.customer_phone || state.lastOrder?.phone,
                    customer_name: data.order.customer_name || state.lastOrder?.customer_name || state.lastOrder?.name,
                };
                saveLastOrder(state.lastOrder);
                renderOrderStatus(state.lastOrder);
                if (['completed', 'cancelled'].includes(state.lastOrder.status)) {
                    stopStatusPolling();
                }
            }
        } catch (error) {
            // silent poll failure
        }
    }

    function startStatusPolling() {
        stopStatusPolling();
        fetchOrderStatus();
        state.statusTimer = setInterval(fetchOrderStatus, 5000);
    }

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
            toast('Unggah bukti pembayaran terlebih dahulu.', 'error');
            dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const value = identity();
        let coords = null;
        try {
            coords = await getVisitorCoords();
        } catch (error) {
            toast(error.message || 'Lokasi diperlukan untuk memesan.', 'error');
            button.disabled = false;
            button.textContent = 'Kirim Pesanan & Bukti';
            return;
        }

        const form = new FormData();
        form.append('customer_name', value.name);
        form.append('customer_phone', value.phone);
        form.append('note', $('payment-note').value.trim());
        form.append('proof', state.proofFile);
        if (coords) {
            form.append('lat', coords.lat);
            form.append('lng', coords.lng);
            if (coords.accuracy != null) form.append('accuracy', coords.accuracy);
        }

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
            const summary = totals();
            const items = [];
            state.cart.forEach((qty, menuId) => {
                const menu = menuById(menuId);
                const price = num(menu?.price);
                items.push({
                    name: menu?.name || 'Menu',
                    qty,
                    price,
                    line_total: price * qty,
                });
            });

            state.orders.push(order);
            state.lastOrder = {
                code: order.code,
                customer_name: value.name,
                customer_phone: value.phone,
                payment_method: 'QRIS',
                total: summary.total,
                note: $('payment-note').value.trim(),
                status: order.status || 'pending_verification',
                items,
            };
            saveLastOrder(state.lastOrder);
            renderOrderStatus(state.lastOrder, data.message || 'Menunggu verifikasi pembayaran oleh kasir.');
            setStep(4);
            startStatusPolling();

            state.cart.clear();
            state.proofFile = null;
            proofInput.value = '';
            preview.style.display = 'none';
            preview.classList.add('st-6b99de8b');
            preview.removeAttribute('src');
            hint.innerHTML = 'Klik atau seret foto/screenshot bukti pembayaran ke sini.<br><span class="muted">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>';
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
        stopStatusPolling();
        clearLastOrder();
        state.lastOrder = null;
        state.cart.clear();
        state.category = 'Semua';
        renderCategoryChips();
        renderProducts();
        renderCart();
        updateGreeting();
        setStep(1);
    });

    const toggleLookupBtn = $('toggle-lookup-btn');
    const lookupFormWrap = $('lookup-form-wrap');
    if (toggleLookupBtn && lookupFormWrap) {
        const setLookupOpen = (open) => {
            lookupFormWrap.style.display = open ? '' : 'none';
            lookupFormWrap.classList.toggle('st-6b99de8b', !open);
            lookupFormWrap.classList.toggle('st-d6d9100d', !open);
            lookupFormWrap.style.marginBottom = open ? '16px' : '';
            toggleLookupBtn.innerHTML = open
                ? '<i class="fa-solid fa-xmark"></i> Tutup'
                : '<i class="fa-solid fa-magnifying-glass"></i> Cek Status Pesanan';
        };
        setLookupOpen(false);
        toggleLookupBtn.addEventListener('click', () => {
            const isOpen = lookupFormWrap.style.display !== 'none' && !lookupFormWrap.classList.contains('st-6b99de8b') && !lookupFormWrap.classList.contains('st-d6d9100d');
            setLookupOpen(!isOpen);
            if (!isOpen) $('lookup-code')?.focus();
        });
    }

    const lookupBtn = $('lookup-order-btn');
    if (lookupBtn) {
        lookupBtn.addEventListener('click', async () => {
            const codeOrName = ($('lookup-code').value || '').trim();
            const phone = ($('lookup-phone').value || '').trim();
            if (!codeOrName || !phone) {
                toast('Masukkan kode pesanan/nama dan nomor HP.', 'error');
                return;
            }
            lookupBtn.disabled = true;
            lookupBtn.textContent = 'Mengecek...';
            try {
                const params = new URLSearchParams();
                if (/^QR-/i.test(codeOrName)) params.set('code', codeOrName);
                else params.set('name', codeOrName);
                // also send as code fallback for mixed input; backend accepts either
                if (!params.has('code')) params.set('code', codeOrName);
                params.set('phone', phone);
                const url = window.STARBAS_VISITOR.statusUrl + '?' + params.toString();
                const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(data.message || 'Pesanan tidak ditemukan.');
                if (data.order) {
                    state.lastOrder = {
                        ...data.order,
                        code: data.order.code || codeOrName,
                        customer_phone: data.order.customer_phone || phone,
                        phone: data.order.customer_phone || phone,
                        customer_name: data.order.customer_name || codeOrName,
                    };
                    saveLastOrder(state.lastOrder);
                    renderOrderStatus(state.lastOrder); // gunakan status sebenarnya dari admin/server
                    setStep(4);
                    startStatusPolling();
                }
            } catch (error) {
                toast(error.message || 'Gagal mengecek status pesanan.', 'error');
            } finally {
                lookupBtn.disabled = false;
                lookupBtn.textContent = 'Cek Status';
            }
        });
    }

    // ---------- Init ----------
    boot();
})();
