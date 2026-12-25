/* Starbas Coffee - Staff POS (Laravel AJAX client) */
(() => {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const state = {
        user: null,
        settings: {},
        categories: [],
        menus: [],
        incoming: [],
        shifts: [],
        ingredients: [],
        recipes: [],
        cashEntries: [],
        inventorySummary: {},
        cart: new Map(),
        category: 'Semua',
        paymentMethod: 'Tunai',
        view: 'kasir',
        shiftFilter: 'all',
        reportPeriod: 'daily',
        invSearch: '',
    };

    const titleMap = {
        kasir: ['Operasional', 'Kasir'],
        pesanan: ['Operasional', 'Pesanan Masuk'],
        stok: ['Inventori', 'Stok & Resep'],
        shift: ['Operasional', 'Shift Harian'],
        laporan: ['Owner', 'Laporan'],
        history: ['Owner', 'History Pesanan'],
        keuangan: ['Owner', 'Keuangan'],
        pengaturan: ['Owner', 'Pengaturan'],
    };

    // ---------- Helpers ----------
    const $ = (id) => document.getElementById(id);
    const money = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    const compactMoney = (value) => {
        const amount = Number(value || 0);
        if (amount >= 1000000) return (amount / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + 'jt';
        if (amount >= 1000) return (amount / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + 'rb';
        return amount.toLocaleString('id-ID');
    };
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[ch]));
    const num = (value) => Number(value || 0);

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

        const response = await fetch(url, {
            ...options,
            headers: { ...headers, ...(options.headers || {}) },
        });

        let data = {};
        try { data = await response.json(); } catch (_) { /* no body */ }

        if (!response.ok) {
            throw new Error(firstError(data, 'Terjadi kesalahan. Coba lagi.'));
        }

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
        }, 3200);
    }

    function openModal(id) { $(id).classList.remove('hidden'); }
    function closeModal(id) { $(id).classList.add('hidden'); }

    document.querySelectorAll('[data-close]').forEach((button) => {
        button.addEventListener('click', () => closeModal(button.dataset.close));
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) backdrop.classList.add('hidden');
        });
    });

    function formatTime(iso) {
        if (!iso) return '-';
        const date = new Date(iso);
        if (Number.isNaN(date.getTime())) return iso;
        return date.toLocaleString('id-ID', {
            day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit',
        });
    }

    // ---------- Bootstrap ----------
    async function loadBootstrap() {
        const data = await api(window.STARBAS.bootstrapUrl);
        state.user = data.user;
        state.settings = data.settings;
        state.categories = data.categories || [];
        state.menus = data.menus || [];
        state.incoming = data.incoming || [];
        state.shifts = data.shifts || [];
        state.ingredients = data.ingredients || [];
        state.recipes = data.recipes || [];
        state.cashEntries = data.cash_entries || [];
        state.inventorySummary = data.inventory_summary || {};

        applyUser();
        applySettings();
        renderCategoryChips();
        renderProducts();
        renderCart();
        renderIncoming();
        renderMenuStockTable();
        renderIngredients();
        renderRecipes();
        renderShiftTable();
        renderCashTable();
        fillSettingsForm();
        initInvTabs();
        initMobileNav();
    }

    function applyUser() {
        const isOwner = state.user && state.user.role === 'owner';
        document.body.classList.toggle('is-owner', isOwner);

        $('sidebar-role').textContent = isOwner ? 'Owner' : 'Kasir';

        document.querySelectorAll('[data-owner="1"]').forEach((element) => {
            element.style.display = isOwner ? '' : 'none';
        });
    }

    function applySettings() {
        $('cart-tax-rate').textContent = (Number(state.settings.tax_rate || 0)) + '%';
    }

    // ---------- Navigation ----------
    function initMobileNav() {
        const sidebar = $('app-sidebar');
        const backdrop = $('sidebar-backdrop');
        const toggles = [$('mobile-nav-toggle'), $('mobile-nav-toggle-inline')].filter(Boolean);
        if (!sidebar || toggles.length === 0) return;
        const close = () => { if (typeof window.__closeStaffNav === 'function') return window.__closeStaffNav(); sidebar.classList.remove('open'); if (backdrop) backdrop.classList.remove('show'); document.body.classList.remove('nav-open'); toggles.forEach((b) => b.setAttribute('aria-expanded', 'false')); };
        if (!window.__toggleStaffNav) {
            const open = () => { sidebar.classList.add('open'); if (backdrop) backdrop.classList.add('show'); document.body.classList.add('nav-open'); toggles.forEach((b) => b.setAttribute('aria-expanded', 'true')); };
            window.__toggleStaffNav = (event) => {
                if (event) { event.preventDefault(); event.stopPropagation(); }
                sidebar.classList.contains('open') ? close() : open();
                return false;
            };
            window.__closeStaffNav = close;
            toggles.forEach((btn) => { if (btn.dataset.boundNav !== '1') { btn.dataset.boundNav = '1'; btn.addEventListener('click', window.__toggleStaffNav); } });
            const closeBtn = $('sidebar-close');
            if (closeBtn && closeBtn.dataset.boundNav !== '1') { closeBtn.dataset.boundNav = '1'; closeBtn.addEventListener('click', close); }
            if (backdrop && backdrop.dataset.boundNav !== '1') { backdrop.dataset.boundNav = '1'; backdrop.addEventListener('click', close); }
        }
        if (!window.__starbasNavResizeBound) {
            window.__starbasNavResizeBound = true;
            window.addEventListener('resize', () => { if (window.innerWidth > 860) close(); });
        }
    }

    function openProofModal(orderId) {
        const order = state.incoming.find((item) => Number(item.id) === Number(orderId));
        if (!order) return;
        $('proof-modal-title').textContent = 'Detail Pesanan ' + (order.code || '-');
        $('proof-order-code').textContent = order.code || '-';
        $('proof-order-name').textContent = order.customer_name || '-';
        $('proof-order-phone').textContent = order.customer_phone || '-';
        $('proof-order-method').textContent = order.payment_method || '-';
        $('proof-order-total').textContent = money(order.total);
        const statusMap = { pending_verification: 'Menunggu verifikasi', processing: 'Sedang diproses', completed: 'Selesai', cancelled: 'Dibatalkan' };
        $('proof-order-status').textContent = statusMap[order.status] || order.status || '-';
        const items = (order.items || []).map((item) => `
            <div class="proof-item-row">
                <span>${esc(item.menu_name)} <span class="muted">x${num(item.qty)}</span></span>
                <strong>${money(item.line_total || (num(item.price) * num(item.qty)))}</strong>
            </div>`).join('');
        $('proof-order-items').innerHTML = items || '<div class="muted">Tidak ada item.</div>';
        const noteWrap = $('proof-order-note-wrap');
        if (order.note) {
            noteWrap.style.display = '';
            $('proof-order-note').textContent = order.note;
        } else {
            noteWrap.style.display = 'none';
            $('proof-order-note').textContent = '';
        }
        $('proof-modal-image').src = order.proof_url || '';
        openModal('proof-modal');
    }

    function setView(view) {
        state.view = view;
        document.querySelectorAll('.nav-item').forEach((item) => {
            const active = item.dataset.view === view;
            item.classList.toggle('active', active);
            if (active && item.scrollIntoView) {
                item.scrollIntoView({ block: 'nearest', inline: 'center' });
            }
        });
        document.querySelectorAll('.view').forEach((section) => {
            section.classList.toggle('active', section.id === 'view-' + view);
        });

        const meta = titleMap[view] || ['Starbas', 'Starbas'];
        $('page-eyebrow').textContent = meta[0];
        $('page-title').textContent = meta[1];

        if (window.innerWidth <= 860 && typeof window.__closeStaffNav === 'function') window.__closeStaffNav();

        if (view === 'pesanan') refreshIncoming();
        if (view === 'laporan') loadReport();
        if (view === 'history') loadHistory();
        if (view === 'keuangan') loadFinance();
        if (view === 'stok') { renderMenuStockTable(); renderIngredients(); renderRecipes(); initInvTabs(); }
        if (view === 'pengaturan') { fillSettingsForm(); }
        if (view === 'keamanan') { loadAuditLogs(); }
    }

    let userSelectedView = false;
    window.__setStaffView = (view) => { userSelectedView = true; setView(view); };
    document.querySelectorAll('.nav-item').forEach((item) => {
        if (item.dataset.boundView === '1') return;
        item.dataset.boundView = '1';
        item.addEventListener('click', (event) => {
            event.preventDefault();
            const view = item.dataset.view;
            if (view) window.__setStaffView(view);
        });
    });

    $('logout-btn').addEventListener('click', async () => {
        try {
            const data = await api(window.STARBAS.logoutUrl, { method: 'POST' });
            window.location.href = data.redirect || '/login';
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    // ---------- POS ----------
    function renderCategoryChips() {
        const wrap = $('category-chips');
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
        const grid = $('product-grid');
        const items = state.menus.filter((menu) => {
            return state.category === 'Semua' || menu.category === state.category;
        });

        if (!items.length) {
            grid.innerHTML = '<div class="empty-state st-068a8ddc">Belum ada menu pada kategori ini.</div>';
            return;
        }

        grid.innerHTML = items.map((menu) => {
            const stock = num(menu.stock);
            const badgeClass = stock <= 0 ? 'out' : (stock <= num(menu.min_stock) ? 'low' : '');
            const badgeText = stock <= 0 ? 'Habis' : `${stock} porsi`;
            const image = menu.image_url
                ? `<img src="${esc(menu.image_url)}" alt="${esc(menu.name)}" loading="lazy" data-menu-image class="st-04bf3611">`
                : '<div class="product-icon"><i class="fa-solid fa-mug-hot"></i></div>';

            return `
                <button class="product-card ${stock <= 0 ? 'out' : ''}" data-menu="${menu.id}" ${stock <= 0 ? 'disabled' : ''}>
                    <span class="stock-badge ${badgeClass}">${badgeText}</span>
                    ${image}
                    <div class="product-name">${esc(menu.name)}</div>
                    <div class="product-meta">${esc(menu.category)}</div>
                    <div class="product-price">${money(menu.price)}</div>
                </button>`;
        }).join('');

        grid.querySelectorAll('[data-menu]').forEach((card) => {
            card.addEventListener('click', () => addToCart(Number(card.dataset.menu)));
        });
        grid.querySelectorAll('img[data-menu-image]').forEach((img) => {
            img.addEventListener('error', () => { img.style.display = 'none'; });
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

    function cartTotals() {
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
        const wrap = $('cart-items');
        if (!state.cart.size) {
            wrap.innerHTML = `<div class="cart-empty"><div class="empty-icon"><i class="fa-solid fa-basket-shopping"></i></div>Keranjang masih kosong.<br>Pilih menu di sebelah kiri.</div>`;
        } else {
            const rows = [];
            state.cart.forEach((qty, menuId) => {
                const menu = menuById(menuId);
                if (!menu) return;
                rows.push(`
                    <div class="cart-item">
                        <div>
                            <div class="cart-item-name">${esc(menu.name)}</div>
                            <div class="cart-item-price">${money(menu.price)} x ${qty}</div>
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

        const totals = cartTotals();
        $('cart-subtotal').textContent = money(totals.subtotal);
        $('cart-tax').textContent = money(totals.tax);
        $('cart-total').textContent = money(totals.total);
        updateChange();
    }

    function updateStaffQris() {
        const row = $('staff-qris-row');
        const img = $('staff-qris-image');
        const fallback = $('staff-qris-fallback');
        const totalEl = $('staff-qris-total');
        if (!row) return;
        const totals = cartTotals();
        if (totalEl) totalEl.textContent = money(totals.total);
        const isQris = state.paymentMethod === 'QRIS';
        row.style.display = isQris ? 'block' : 'none';
        const cashRow = $('cash-row');
        if (cashRow) cashRow.style.display = isQris ? 'none' : '';
        if (!isQris || !img) return;
        // Jangan kirim PII ke layanan QR pihak ketiga.
        const data = 'STARBAS-COFFEE|QRIS|TOTAL=' + totals.total;
        const url = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' + encodeURIComponent(data);
        const alt = 'https://quickchart.io/qr?size=240&margin=1&text=' + encodeURIComponent(data);
        if (fallback) fallback.style.display = 'none';
        img.style.display = 'block';
        img.onerror = () => {
            if (img.dataset.fallbackTried === '1') {
                img.style.display = 'none';
                if (fallback) fallback.style.display = 'block';
                return;
            }
            img.dataset.fallbackTried = '1';
            img.src = alt;
        };
        img.onload = () => { img.style.display = 'block'; if (fallback) fallback.style.display = 'none'; };
        img.dataset.fallbackTried = '';
        img.referrerPolicy = 'no-referrer';
        img.src = url;
        if (img.complete && img.naturalWidth > 0) { img.style.display = 'block'; if (fallback) fallback.style.display = 'none'; }
    }

    function updateChange() {
        const totals = cartTotals();
        const paid = num($('staff-cash').value);
        $('cart-change').textContent = money(Math.max(0, paid - totals.total));
        updateStaffQris();
    }

    document.querySelectorAll('.pay-btn').forEach((button) => {
        button.addEventListener('click', () => {
            state.paymentMethod = button.dataset.method;
            document.querySelectorAll('.pay-btn').forEach((item) => {
                item.classList.toggle('active', item === button);
            });
            updateStaffQris();
        });
    });

    $('staff-cash').addEventListener('input', updateChange);

    $('clear-cart').addEventListener('click', () => {
        state.cart.clear();
        renderCart();
    });

    $('checkout-btn').addEventListener('click', async () => {
        if (!state.cart.size) {
            toast('Keranjang masih kosong.', 'error');
            return;
        }

        const totals = cartTotals();
        const payload = {
            customer_name: $('staff-customer-name').value.trim(),
            customer_phone: $('staff-customer-phone').value.trim(),
            payment_method: state.paymentMethod,
            cash_paid: state.paymentMethod === 'Tunai' ? num($('staff-cash').value) : null,
            note: $('staff-note').value.trim() || null,
            items: [...state.cart.entries()].map(([menuId, qty]) => ({ menu_id: menuId, qty })),
        };

        if (state.paymentMethod === 'Tunai' && payload.cash_paid < totals.total) {
            toast('Uang tunai yang diterima kurang dari total pembayaran.', 'error');
            return;
        }

        const button = $('checkout-btn');
        button.disabled = true;
        button.textContent = 'Menyimpan...';

        try {
            const data = await api(window.STARBAS.staffOrderUrl, {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            toast(data.message || 'Transaksi berhasil disimpan.');
            const order = data.order;

            state.cart.clear();
            $('staff-cash').value = '';
            $('staff-note').value = '';
            $('staff-customer-name').value = '';
            $('staff-customer-phone').value = '';

            await loadBootstrap();
            showReceipt(order);
        } catch (exception) {
            toast(exception.message, 'error');
        } finally {
            button.disabled = false;
            button.textContent = 'Simpan Transaksi';
        }
    });

    // ---------- Receipt ----------
    function receiptHtml(order) {
        const rows = (order.items || []).map((item) => `
            <div class="receipt-row"><span>${esc(item.menu_name)} x${item.qty}</span><span>${money(item.line_total)}</span></div>`).join('');

        return `
            <div class="receipt-center">
                <div class="receipt-title">${esc(state.settings.store_name || 'STARBAS COFFEE')}</div>
                <div>${esc(state.settings.store_address || '')}</div>
                <div>${esc(state.settings.store_phone || '')}</div>
            </div>
            <hr class="receipt-hr">
            <div class="receipt-row"><span>${esc(order.code)}</span><span>${formatTime(order.created_at)}</span></div>
            <div class="receipt-row"><span>Pelanggan</span><span>${esc(order.customer_name || 'Pelanggan')}</span></div>
            <div class="receipt-row"><span>Metode</span><span>${esc(order.payment_method)}</span></div>
            <hr class="receipt-hr">
            <div class="receipt-items">${rows}</div>
            <hr class="receipt-hr">
            <div class="receipt-row"><span>Subtotal</span><span>${money(order.subtotal)}</span></div>
            <div class="receipt-row"><span>PPN ${Number(order.tax_rate)}%</span><span>${money(order.tax)}</span></div>
            <div class="receipt-row receipt-total"><span>Total</span><span>${money(order.total)}</span></div>
            <div class="receipt-row"><span>Dibayar</span><span>${money(order.cash_paid ?? order.total)}</span></div>
            ${order.change_amount != null ? `<div class="receipt-row"><span>Kembalian</span><span>${money(order.change_amount)}</span></div>` : ''}
            <hr class="receipt-hr">
            <div class="receipt-center receipt-footer">${esc(state.settings.receipt_footer || '')}</div>
            <div class="receipt-center">Starbas Coffee</div>`;
    }

    function showReceipt(order) {
        $('receipt-content').innerHTML = receiptHtml(order);
        openModal('receipt-modal');
    }

    $('print-receipt').addEventListener('click', () => {
        const content = $('receipt-content').innerHTML;
        const win = window.open('', '_blank', 'width=420,height=640');
        if (!win) { toast('Izinkan pop-up untuk mencetak struk.', 'error'); return; }
        win.document.write(`<!DOCTYPE html><html><head><title>Struk</title>
            <link rel="stylesheet" href="${window.location.origin}/css/app.css">
            <style>body{padding:16px;background:#fff}.receipt{width:80mm;margin:0 auto}</style>
            </head><body><div class="receipt">${content}</div></body></html>`);
        win.document.close();
        win.focus();
        setTimeout(() => { win.print(); }, 300);
    });

    // ---------- Incoming orders ----------
    async function refreshIncoming() {
        try {
            const data = await api(window.STARBAS.ordersUrl);
            state.incoming = data.orders || [];
            renderIncoming();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    function renderIncoming() {
        const grid = $('incoming-grid');
        $('incoming-updated').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

        if (!state.incoming.length) {
            grid.innerHTML = '<div class="empty-state st-068a8ddc">Belum ada pesanan masuk. Pesanan pengunjung akan tampil otomatis di sini.</div>';
            return;
        }

        grid.innerHTML = state.incoming.map((order) => {
            const status = order.status;
            const isPending = status === 'pending_verification';
            const items = (order.items || []).map((item) => {
                return `<div>${esc(item.menu_name)} <strong>x${item.qty}</strong></div>`;
            }).join('');

            const proof = order.proof_url
                ? `<button type="button" class="order-proof-link proof-btn" data-proof-order="${order.id}"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Lihat bukti pembayaran</button>`
                : (isPending ? '<span class="order-proof-link st-497726e8">Belum ada bukti</span>' : '');

            const badge = isPending
                ? '<span class="badge badge-low">Menunggu Verifikasi</span>'
                : '<span class="badge badge-ok">Sedang Diproses</span>';

            const actions = [];
            if (isPending) {
                actions.push(`<button class="btn btn-primary btn-sm" data-verify="${order.id}">Verifikasi &amp; Proses</button>`);
            }
            if (status === 'processing') {
                actions.push(`<button class="btn btn-primary btn-sm" data-complete="${order.id}">Selesaikan</button>`);
            }
            actions.push(`<button class="btn btn-danger btn-sm" data-cancel="${order.id}">Batalkan</button>`);

            return `
                <div class="order-card">
                    <div class="order-card-head">
                        <div>
                            <div class="st-e3ec02ac">${esc(order.code)}</div>
                            <div class="muted">${esc(order.customer_name || 'Pelanggan')}${order.customer_phone ? ' &middot; ' + esc(order.customer_phone) : ''}</div>
                            ${order.customer_address ? `<div class="muted">Alamat: ${esc(order.customer_address)}</div>` : ''}
                            <div class="muted">${formatTime(order.created_at)}</div>
                        </div>
                        ${badge}
                    </div>
                    <div class="order-items">${items}</div>
                    ${order.note ? `<div class="muted">Catatan: ${esc(order.note)}</div>` : ''}
                    <div class="muted">Metode: <strong>${esc(order.payment_method)}</strong>${order.source === 'visitor' ? ' &middot; Pesanan QR Pengunjung' : ''}</div>
                    ${proof}
                    <div class="order-foot">
                        <div class="st-08bdae6f">${money(order.total)}</div>
                        <div class="actions">${actions.join('')}</div>
                    </div>
                </div>`;
        }).join('');

        grid.querySelectorAll('[data-verify]').forEach((button) => {
            button.addEventListener('click', () => orderAction(button.dataset.verify, 'verify'));
        });
        grid.querySelectorAll('[data-complete]').forEach((button) => {
            button.addEventListener('click', () => orderAction(button.dataset.complete, 'complete'));
        });
        grid.querySelectorAll('[data-cancel]').forEach((button) => {
            button.addEventListener('click', () => orderAction(button.dataset.cancel, 'cancel', true));
        });
        grid.querySelectorAll('[data-proof-order]').forEach((button) => {
            button.addEventListener('click', () => openProofModal(button.dataset.proofOrder));
        });
    }


    async function confirmDialog({ title, text, confirmText = 'Ya', cancelText = 'Batal', icon = 'warning', confirmColor = '#dc2626' }) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            const result = await window.Swal.fire({
                title,
                text,
                icon,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                reverseButtons: true,
                focusCancel: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#64748b',
                background: '#fffaf6',
                color: '#2b211d',
            });
            return !!result.isConfirmed;
        }
        return window.confirm(text || title || 'Lanjutkan?');
    }
    async function orderAction(orderId, action, confirmFirst = false) {
        if (confirmFirst) {
            const ok = await confirmDialog({
                title: 'Batalkan pesanan?',
                text: 'Pesanan ini akan dibatalkan dan stok akan dikembalikan.',
                confirmText: 'Ya, batalkan',
                cancelText: 'Tidak',
                icon: 'warning',
                confirmColor: '#dc2626',
            });
            if (!ok) return;
        }

        const labels = {
            verify: { title: 'Verifikasi pembayaran?', text: 'Pembayaran akan diverifikasi dan pesanan diproses.', confirmText: 'Ya, verifikasi', confirmColor: '#16a34a', icon: 'question' },
            complete: { title: 'Selesaikan pesanan?', text: 'Pesanan akan ditandai selesai.', confirmText: 'Ya, selesaikan', confirmColor: '#0f766e', icon: 'question' },
        };
        if (labels[action]) {
            const ok = await confirmDialog(labels[action]);
            if (!ok) return;
        }

        try {
            const data = await api(`${window.STARBAS.ordersUrl}/${orderId}/${action}`, { method: 'POST' });
            toast(data.message || 'Pesanan diperbarui.');
            await refreshIncoming();
            await loadBootstrap();
            renderIncoming();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    $('refresh-incoming').addEventListener('click', refreshIncoming);

    // ---------- Stok & resep ----------
    function setInvTab(tab) {
        document.querySelectorAll('[data-inv-tab]').forEach((button) => {
            button.classList.toggle('active', button.dataset.invTab === tab);
        });
        document.querySelectorAll('[data-inv-panel]').forEach((panel) => {
            const show = panel.dataset.invPanel === tab;
            panel.style.display = show ? '' : 'none';
            panel.classList.toggle('st-6b99de8b', !show);
        });
    }

    function initInvTabs() {
        document.querySelectorAll('[data-inv-tab]').forEach((button) => {
            if (button.dataset.boundInvTab === '1') return;
            button.dataset.boundInvTab = '1';
            button.addEventListener('click', (event) => {
                event.preventDefault();
                setInvTab(button.dataset.invTab);
            });
        });
        const search = $('inv-search');
        if (search && search.dataset.boundInvSearch !== '1') {
            search.dataset.boundInvSearch = '1';
            const applySearch = (event) => {
                state.invSearch = String((event.target && event.target.value) || '').trim().toLowerCase();
                renderMenuStockTable();
                renderIngredients();
                renderRecipes();
            };
            search.addEventListener('input', applySearch);
            search.addEventListener('keyup', applySearch);
        }
        const active = document.querySelector('.inv-card.active')?.dataset.invTab || 'menu';
        setInvTab(active);
    }

    function updateInvCounts() {
        const menuCount = state.menus.length;
        const lowMenus = state.menus.filter((menu) => Number(menu.stock || 0) <= Number(menu.min_stock || 0)).length;
        const menuLabel = $('inv-count-menu');
        if (menuLabel) {
            menuLabel.textContent = menuCount + ' menu' + (lowMenus ? ' · ' + lowMenus + ' perlu perhatian' : ' · siap dijual');
        }

        const ingredientCount = state.ingredients.length;
        const lowIngredients = state.ingredients.filter((item) => Boolean(item.low_stock)).length;
        const ingredientLabel = $('inv-count-ingredient');
        if (ingredientLabel) {
            ingredientLabel.textContent = ingredientCount + ' bahan' + (lowIngredients ? ' · ' + lowIngredients + ' stok menipis' : ' · aman');
        }

        const recipeCount = state.recipes.length;
        const recipeLabel = $('inv-count-recipe');
        if (recipeLabel) {
            recipeLabel.textContent = recipeCount + ' takaran resep';
        }
    }

    function renderMenuStockTable() {
        updateInvCounts();
        const body = $('menu-stock-body');
        if (!body) return;

        const q = (state.invSearch || '').toLowerCase();
        const menus = state.menus.filter((menu) => {
            if (!q) return true;
            return [menu.name, menu.code, menu.category, menu.station].some((v) => String(v || '').toLowerCase().includes(q));
        });

        if (!menus.length) {
            body.innerHTML = '<tr><td colspan="8" class="table-empty">' + (q ? 'Menu tidak ditemukan.' : 'Belum ada menu.') + '</td></tr>';
        } else {
            body.innerHTML = menus.map((menu) => `
                <tr data-row="${menu.id}">
                    <td><strong>${esc(menu.name)}</strong><div class="muted">${esc(menu.code)}</div></td>
                    <td>${esc(menu.category)}</td>
                    <td class="num">${money(menu.price)}</td>
                    <td class="num"><input class="input input-sm st-50a66781" type="number" min="0" value="${num(menu.cost)}" data-cost="${menu.id}" ${menu.has_recipe ? 'readonly title="HPP dihitung dari resep"' : ''}></td>
                    <td class="num"><input class="input input-sm" type="number" min="0" value="${num(menu.stock)}" data-stock="${menu.id}"></td>
                    <td class="num"><input class="input input-sm" type="number" min="0" value="${num(menu.min_stock)}" data-min="${menu.id}"></td>
                    <td>${esc(menu.station)}</td>
                    <td class="actions">
                        <button class="icon-btn" title="Ubah menu" data-edit-menu="${menu.id}"><i class="fa-solid fa-pen"></i></button>
                        <button class="icon-btn st-497726e8" title="Hapus menu" data-delete-menu="${menu.id}"><i class="fa-solid fa-trash"></i></button>
                    </td>
                </tr>`).join('');

            body.querySelectorAll('[data-edit-menu]').forEach((button) => {
                button.addEventListener('click', () => openMenuModal(menuById(button.dataset.editMenu)));
            });
            body.querySelectorAll('[data-delete-menu]').forEach((button) => {
                button.addEventListener('click', () => deleteMenu(Number(button.dataset.deleteMenu)));
            });
        }

        const summary = state.inventorySummary || {};
        $('stock-summary').innerHTML = `
            <div>Total bahan: <strong>${summary.total_ingredients ?? state.ingredients.length}</strong></div>
            <div>Stok menipis: <strong>${summary.low_stock_count ?? 0}</strong></div>
            <div>Nilai stok bahan: <strong>${money(summary.stock_value ?? 0)}</strong></div>`;
    }

    $('save-menu-stock').addEventListener('click', async () => {
        const items = [...document.querySelectorAll('[data-cost]')].map((input) => {
            const id = Number(input.dataset.cost);
            return {
                id,
                cost: num(input.value),
                stock: num(document.querySelector(`[data-stock="${id}"]`).value),
                min_stock: num(document.querySelector(`[data-min="${id}"]`).value),
            };
        });

        try {
            const data = await api(window.STARBAS.menusStockUrl, { method: 'PUT', body: JSON.stringify({ items }) });
            toast(data.message || 'Stok menu disimpan.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    function openMenuModal(menu) {
        $('menu-modal-title').textContent = menu ? 'Ubah Menu' : 'Tambah Menu';
        $('menu-id').value = menu ? menu.id : '';
        $('menu-name').value = menu ? menu.name : '';
        $('menu-price').value = menu ? num(menu.price) : '';
        $('menu-cost').value = menu ? num(menu.cost) : 0;
        $('menu-stock').value = menu ? num(menu.stock) : 10;
        $('menu-min').value = menu ? num(menu.min_stock) : 2;
        $('menu-image').value = '';
        $('menu-description').value = menu ? (menu.description || '') : '';
        $('menu-active').checked = menu ? !!menu.is_active : true;
        $('menu-station').value = menu ? menu.station : 'Bar';

        const currentWrap = $('menu-image-current-wrap');
        const preview = $('menu-image-preview');
        const clear = $('menu-image-clear');
        if (menu && menu.image_url) {
            preview.src = menu.image_url;
            currentWrap.style.display = '';
            currentWrap.classList.remove('st-6b99de8b');
            clear.checked = false;
        } else {
            preview.removeAttribute('src');
            currentWrap.style.display = 'none';
            currentWrap.classList.add('st-6b99de8b');
            clear.checked = false;
        }

        const select = $('menu-category');
        select.innerHTML = state.categories.map((category) => {
            const selected = menu && Number(menu.category_id) === Number(category.id) ? 'selected' : '';
            return `<option value="${category.id}" ${selected}>${esc(category.name)}</option>`;
        }).join('');

        openModal('menu-modal');
    }

    $('add-menu-btn').addEventListener('click', () => openMenuModal(null));

    $('menu-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = $('menu-id').value;
        const form = new FormData();
        form.append('category_id', $('menu-category').value);
        form.append('name', $('menu-name').value.trim());
        form.append('description', $('menu-description').value.trim());
        form.append('price', $('menu-price').value);
        form.append('cost', $('menu-cost').value);
        form.append('stock', $('menu-stock').value);
        form.append('min_stock', $('menu-min').value);
        form.append('station', $('menu-station').value);
        form.append('is_active', $('menu-active').checked ? '1' : '0');
        if ($('menu-image').files[0]) {
            form.append('image', $('menu-image').files[0]);
        }
        if (id && $('menu-image-clear').checked) {
            form.append('remove_image', '1');
        }
        if (id) {
            form.append('_method', 'PUT');
        }

        try {
            const data = await api(id ? `${window.STARBAS.menusUrl}/${id}` : window.STARBAS.menusUrl, {
                method: 'POST',
                body: form,
            });
            closeModal('menu-modal');
            toast(data.message || 'Menu disimpan.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    async function deleteMenu(id) {
        const ok = await confirmDialog({
            title: 'Hapus menu?',
            text: 'Menu ini akan dihapus. Riwayat transaksi tetap tersimpan.',
            confirmText: 'Ya, hapus',
            icon: 'warning',
        });
        if (!ok) return;
        try {
            const data = await api(`${window.STARBAS.menusUrl}/${id}`, { method: 'DELETE' });
            toast(data.message || 'Menu dihapus.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    function renderIngredients() {
        updateInvCounts();
        const body = $('ingredient-body');
        if (!body) return;

        const q = (state.invSearch || '').toLowerCase();
        const ingredients = state.ingredients.filter((ingredient) => {
            if (!q) return true;
            return [ingredient.name, ingredient.unit].some((v) => String(v || '').toLowerCase().includes(q));
        });

        if (!ingredients.length) {
            body.innerHTML = '<tr><td colspan="8" class="table-empty">' + (q ? 'Bahan baku tidak ditemukan.' : 'Belum ada bahan baku.') + '</td></tr>';
            return;
        }

        body.innerHTML = ingredients.map((ingredient) => {
            const low = !!ingredient.low_stock;
            return `
                <tr>
                    <td><strong>${esc(ingredient.name)}</strong></td>
                    <td>${esc(ingredient.unit)}</td>
                    <td class="num">${num(ingredient.stock).toLocaleString('id-ID')}</td>
                    <td class="num">${num(ingredient.min_stock).toLocaleString('id-ID')}</td>
                    <td class="num">${money(ingredient.cost_per_unit)}</td>
                    <td class="num">${money(ingredient.value)}</td>
                    <td>${low ? '<span class="badge badge-low">Menipis</span>' : '<span class="badge badge-ok">Aman</span>'}</td>
                    <td class="actions">
                        <button class="btn btn-secondary btn-sm" data-adjust="${ingredient.id}">Tambah Stok</button>
                        <button class="icon-btn" title="Ubah bahan" data-edit-ingredient="${ingredient.id}"><i class="fa-solid fa-pen"></i></button>
                    </td>
                </tr>`;
        }).join('');

        body.querySelectorAll('[data-adjust]').forEach((button) => {
            button.addEventListener('click', () => openStockAdjust(Number(button.dataset.adjust)));
        });
        body.querySelectorAll('[data-edit-ingredient]').forEach((button) => {
            button.addEventListener('click', () => openIngredientModal(Number(button.dataset.editIngredient)));
        });
    }

    function ingredientById(id) {
        return state.ingredients.find((ingredient) => Number(ingredient.id) === Number(id));
    }

    function openIngredientModal(id) {
        const ingredient = id ? ingredientById(id) : null;
        $('ingredient-modal-title').textContent = ingredient ? 'Ubah Bahan' : 'Tambah Bahan';
        $('ingredient-id').value = ingredient ? ingredient.id : '';
        $('ingredient-name').value = ingredient ? ingredient.name : '';
        $('ingredient-unit').value = ingredient ? ingredient.unit : '';
        $('ingredient-cost').value = ingredient ? ingredient.cost_per_unit : '';
        $('ingredient-stock').value = ingredient ? ingredient.stock : 0;
        $('ingredient-min').value = ingredient ? ingredient.min_stock : 0;
        openModal('ingredient-modal');
    }

    $('add-ingredient-btn').addEventListener('click', () => openIngredientModal(null));

    $('ingredient-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = $('ingredient-id').value;
        const payload = {
            name: $('ingredient-name').value.trim(),
            unit: $('ingredient-unit').value.trim(),
            cost_per_unit: num($('ingredient-cost').value),
            stock: num($('ingredient-stock').value),
            min_stock: num($('ingredient-min').value),
        };

        try {
            const data = await api(id ? `${window.STARBAS.ingredientsUrl}/${id}` : window.STARBAS.ingredientsUrl, {
                method: id ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            closeModal('ingredient-modal');
            toast(data.message || 'Bahan disimpan.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    function openStockAdjust(id) {
        const ingredient = ingredientById(id);
        if (!ingredient) return;

        $('stock-adjust-id').value = ingredient.id;
        $('stock-adjust-name').value = `${ingredient.name} (${ingredient.unit})`;
        $('stock-adjust-qty').value = '100';
        $('stock-adjust-note').value = '';
        openModal('stock-adjust-modal');
        $('stock-adjust-qty').focus();
        $('stock-adjust-qty').select();
    }

    $('stock-adjust-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = Number($('stock-adjust-id').value);
        const qty = num($('stock-adjust-qty').value);

        if (!Number.isFinite(qty) || qty <= 0) {
            toast('Jumlah stok harus lebih dari 0.', 'error');
            return;
        }

        try {
            const data = await api(`${window.STARBAS.ingredientsUrl}/${id}/adjust`, {
                method: 'POST',
                body: JSON.stringify({
                    qty,
                    note: $('stock-adjust-note').value.trim() || null,
                }),
            });
            closeModal('stock-adjust-modal');
            toast(data.message || 'Stok ditambahkan.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    function renderRecipes() {
        updateInvCounts();
        const body = $('recipe-body');
        if (!body) return;

        const q = (state.invSearch || '').toLowerCase();
        const recipes = state.recipes.filter((recipe) => {
            if (!q) return true;
            return [recipe.menu_name, recipe.ingredient_name, recipe.unit].some((v) => String(v || '').toLowerCase().includes(q));
        });

        if (!recipes.length) {
            body.innerHTML = '<tr><td colspan="5" class="table-empty">' + (q ? 'Resep tidak ditemukan.' : 'Belum ada takaran resep.') + '</td></tr>';
            return;
        }

        body.innerHTML = recipes.map((recipe) => `
            <tr>
                <td><strong>${esc(recipe.menu_name)}</strong></td>
                <td>${esc(recipe.ingredient_name)}</td>
                <td class="num">${num(recipe.qty).toLocaleString('id-ID')} ${esc(recipe.unit)}</td>
                <td class="num">${money(recipe.line_cost)}</td>
                <td class="actions">
                    <button class="icon-btn" title="Ubah takaran" data-edit-recipe="${recipe.id}"><i class="fa-solid fa-pen"></i></button>
                    <button class="icon-btn st-497726e8" title="Hapus takaran" data-delete-recipe="${recipe.id}"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>`).join('');

        body.querySelectorAll('[data-edit-recipe]').forEach((button) => {
            button.addEventListener('click', () => {
                const recipe = state.recipes.find((item) => Number(item.id) === Number(button.dataset.editRecipe));
                openRecipeModal(recipe);
            });
        });
        body.querySelectorAll('[data-delete-recipe]').forEach((button) => {
            button.addEventListener('click', () => deleteRecipe(Number(button.dataset.deleteRecipe)));
        });
    }

    function openRecipeModal(recipe = null) {
        if (!state.menus.length || !state.ingredients.length) {
            toast('Tambahkan menu dan bahan baku terlebih dahulu.', 'error');
            return;
        }

        $('recipe-modal-title').textContent = recipe ? 'Ubah Takaran Resep' : 'Tambah Takaran Resep';
        $('recipe-menu').value = recipe ? String(recipe.menu_id) : ($('recipe-menu').options[0]?.value || '');
        $('recipe-ingredient').value = recipe ? String(recipe.ingredient_id) : ($('recipe-ingredient').options[0]?.value || '');
        $('recipe-qty').value = recipe ? num(recipe.qty) : '';
        openModal('recipe-modal');
        $('recipe-qty').focus();
    }

    $('add-recipe-btn').addEventListener('click', () => openRecipeModal());

    $('recipe-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            menu_id: num($('recipe-menu').value),
            ingredient_id: num($('recipe-ingredient').value),
            qty: num($('recipe-qty').value),
        };

        try {
            const data = await api(window.STARBAS.recipesUrl, { method: 'POST', body: JSON.stringify(payload) });
            closeModal('recipe-modal');
            toast(data.message || 'Takaran resep disimpan.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    async function deleteRecipe(id) {
        const ok = await confirmDialog({
            title: 'Hapus resep?',
            text: 'Takaran resep ini akan dihapus dari menu.',
            confirmText: 'Ya, hapus',
            icon: 'warning',
        });
        if (!ok) return;
        try {
            const data = await api(`${window.STARBAS.recipesUrl}/${id}`, { method: 'DELETE' });
            toast(data.message || 'Takaran resep dihapus.');
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    // ---------- Shift ----------
    $('shift-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            employee_name: $('shift-employee').value.trim(),
            role: $('shift-role').value,
            note: $('shift-note').value.trim() || null,
        };

        try {
            const data = await api(window.STARBAS.shiftsUrl + '/clock-in', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            toast(data.message || 'Jam masuk dicatat.');
            $('shift-employee').value = '';
            $('shift-note').value = '';
            await loadBootstrap();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    function renderShiftTable() {
        const body = $('shift-body');
        if (!body) return;

        if (!state.shifts.length) {
            body.innerHTML = '<tr><td colspan="7" class="table-empty">Belum ada catatan shift.</td></tr>';
            return;
        }

        body.innerHTML = state.shifts.map((shift) => `
            <tr>
                <td>${esc(shift.work_date || '-')}</td>
                <td><strong>${esc(shift.employee_name)}</strong></td>
                <td>${esc(shift.role)}</td>
                <td>${esc(shift.clock_in || '-')}</td>
                <td>${esc(shift.clock_out || '-')}</td>
                <td>${esc(shift.duration)}</td>
                <td class="actions">${shift.clock_out ? '' : `<button class="btn btn-secondary btn-sm" data-clock-out="${shift.id}">Catat Keluar</button>`}</td>
            </tr>`).join('');

        body.querySelectorAll('[data-clock-out]').forEach((button) => {
            button.addEventListener('click', () => clockOut(Number(button.dataset.clockOut)));
        });
    }

    async function clockOut(id) {
        const ok = await confirmDialog({
            title: 'Catat jam keluar?',
            text: 'Jam keluar shift akan dicatat sekarang.',
            confirmText: 'Ya, catat',
            cancelText: 'Batal',
            icon: 'question',
            confirmColor: '#0f766e',
        });
        if (!ok) return;
        try {
            const data = await api(window.STARBAS.shiftsUrl + '/clock-out', {
                method: 'POST',
                body: JSON.stringify({ shift_id: id }),
            });
            toast(data.message || 'Jam keluar dicatat.');
            await loadShifts();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    async function loadShifts() {
        try {
            const data = await api(window.STARBAS.shiftsUrl + '?filter=' + state.shiftFilter);
            state.shifts = data.shifts || [];
            renderShiftTable();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    document.querySelectorAll('[data-shift-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            state.shiftFilter = button.dataset.shiftFilter;
            document.querySelectorAll('[data-shift-filter]').forEach((item) => {
                item.classList.toggle('active', item === button);
            });
            loadShifts();
        });
    });

    // ---------- Reports ----------
    async function loadReport() {
        try {
            const data = await api(window.STARBAS.reportsUrl + '?period=' + state.reportPeriod);
            renderReport(data);
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    function renderReport(data) {
        const kpi = data.kpis || {};
        $('report-stats').innerHTML = [
            ['Pendapatan', money(kpi.revenue), data.range_label || ''],
            ['Transaksi', String(kpi.orders || 0), 'Rata-rata ' + money(kpi.avg_order)],
            ['Laba Kotor', money(kpi.gross_profit), 'Margin ' + (kpi.margin || 0) + '%'],
            ['Laba Bersih', money(kpi.net_profit), 'Pengeluaran ' + money(kpi.expenses)],
        ].map(([label, value, sub]) => `
            <div class="stat-card">
                <div class="stat-label">${esc(label)}</div>
                <div class="stat-value">${esc(value)}</div>
                <div class="stat-sub">${esc(sub)}</div>
            </div>`).join('');

        const trend = data.trend || [];
        const max = Math.max(1, ...trend.map((point) => num(point.total)));
        $('report-trend').innerHTML = trend.map((point) => {
            const height = Math.max(2, Math.round(num(point.total) / max * 100));
            return `<div class="chart-col">
                <div class="chart-val">${num(point.total) ? compactMoney(point.total) : ''}</div>
                <div class="chart-bar-wrap"><div class="chart-bar" data-height="${height}"></div></div>
                <div class="chart-label">${esc(point.label)}</div>
            </div>`;
        }).join('');

        $('report-trend').querySelectorAll('.chart-bar[data-height]').forEach((bar) => { bar.style.height = bar.dataset.height + '%'; });

        renderBreakdown($('report-payments'), (data.payments || []).map((row) => ({
            name: row.method, value: row.total, label: row.count + 'x',
        })), 'Belum ada transaksi.');

        renderBreakdown($('report-top-menus'), (data.top_menus || []).map((row) => ({
            name: row.name, value: row.revenue, label: row.qty + ' porsi',
        })), 'Belum ada penjualan.');

        const low = data.low_stock || [];
        $('report-low-stock').innerHTML = low.length
            ? low.map((item) => `<div class="summary-row"><span>${esc(item.name)}</span><span>${num(item.stock).toLocaleString('id-ID')} / ${num(item.min_stock).toLocaleString('id-ID')} ${esc(item.unit)}</span></div>`).join('')
            : '<div class="muted">Semua stok bahan aman.</div>';
    }

    function renderBreakdown(element, rows, emptyText) {
        if (!rows.length) {
            element.innerHTML = `<div class="muted">${esc(emptyText)}</div>`;
            return;
        }
        const max = Math.max(1, ...rows.map((row) => num(row.value)));
        element.innerHTML = rows.map((row) => `
            <div class="breakdown-row">
                <span>${esc(row.name)}</span>
                <div class="breakdown-bar"><div class="breakdown-fill" data-width="${Math.round(num(row.value) / max * 100)}"></div></div>
                <span class="breakdown-val">${money(row.value)} <span class="muted">${esc(row.label || '')}</span></span>
            </div>`).join('');
        element.querySelectorAll('.breakdown-fill[data-width]').forEach((bar) => { bar.style.width = bar.dataset.width + '%'; });
    }

    document.querySelectorAll('[data-period]').forEach((button) => {
        button.addEventListener('click', () => {
            state.reportPeriod = button.dataset.period;
            document.querySelectorAll('[data-period]').forEach((item) => {
                item.classList.toggle('active', item === button);
            });
            loadReport();
        });
    });

    const historySearch = $('history-search');
    const historyRefresh = $('history-refresh-btn');
    if (historyRefresh) historyRefresh.addEventListener('click', loadHistory);
    if (historySearch) {
        let t;
        historySearch.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(loadHistory, 300);
        });
        historySearch.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') { clearTimeout(t); loadHistory(); }
        });
    }

    async function loadHistory() {
        const q = historySearch ? historySearch.value.trim() : '';
        const body = $('history-body');
        if (!body) return;
        try {
            const data = await api(window.STARBAS.historyUrl + '?q=' + encodeURIComponent(q));
            const orders = data.orders || [];
            body.innerHTML = orders.length
                ? orders.map((order) => `
                    <tr>
                        <td><strong>${esc(order.code)}</strong></td>
                        <td>${esc(order.customer_name || '-')}${order.customer_phone ? '<div class="muted">' + esc(order.customer_phone) + '</div>' : ''}</td>
                        <td>${esc(order.payment_method || '-')}</td>
                        <td class="num">${money(order.total)}</td>
                        <td>${esc(order.status)}</td>
                        <td>${formatTime(order.created_at)}</td>
                    </tr>`).join('')
                : '<tr><td colspan="6" class="table-empty">Belum ada riwayat pesanan.</td></tr>';
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    // ---------- Finance ----------
    async function loadFinance() {
        try {
            const data = await api(window.STARBAS.financeUrl);
            $('finance-stats').innerHTML = [
                ['Modal Awal', money(data.capital_total)],
                ['Total Pengeluaran', money(data.expense_total)],
                ['Pendapatan', money(data.revenue_total)],
                ['Saldo Kas', money(data.balance)],
            ].map(([label, value]) => `
                <div class="stat-card">
                    <div class="stat-label">${esc(label)}</div>
                    <div class="stat-value">${esc(value)}</div>
                </div>`).join('');

            state.cashEntries = data.entries || [];
            renderCashTable();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    function renderCashTable() {
        const body = $('cash-body');
        if (!body) return;

        if (!state.cashEntries.length) {
            body.innerHTML = '<tr><td colspan="5" class="table-empty">Belum ada catatan keuangan.</td></tr>';
            return;
        }

        body.innerHTML = state.cashEntries.map((entry) => `
            <tr>
                <td>${esc(entry.occurred_on || '-')}</td>
                <td>${entry.type === 'capital' ? '<span class="badge badge-ok">Modal</span>' : '<span class="badge badge-low">Pengeluaran</span>'}</td>
                <td>${esc(entry.note)}</td>
                <td>${esc(entry.created_by || '-')}</td>
                <td class="num">${money(entry.amount)}</td>
            </tr>`).join('');
    }

    $('cash-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            type: $('cash-type').value,
            amount: num($('cash-amount').value),
            note: $('cash-note').value.trim(),
        };

        try {
            const data = await api(window.STARBAS.cashUrl, { method: 'POST', body: JSON.stringify(payload) });
            toast(data.message || 'Catatan disimpan.');
            $('cash-amount').value = '';
            $('cash-note').value = '';
            await loadFinance();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    // ---------- Settings ----------
    function fillSettingsForm() {
        if (!$('set-name')) return;
        $('set-name').value = state.settings.store_name || '';
        $('set-address').value = state.settings.store_address || '';
        $('set-phone').value = state.settings.store_phone || '';
        $('set-tax').value = state.settings.tax_rate ?? 11;
        $('set-distance').value = state.settings.max_distance_m ?? 20;
        $('set-footer').value = state.settings.receipt_footer || '';
        $('set-lat').value = state.settings.store_lat ?? '';
        $('set-lng').value = state.settings.store_lng ?? '';
        if (state.settings.store_lat != null && state.settings.store_lng != null && String(state.settings.store_lat) !== '' && String(state.settings.store_lng) !== '') {
            setLocationStatus('Koordinat tersimpan. Pembatasan jarak aktif.', 'ok');
        } else {
            setLocationStatus('Koordinat toko belum diisi. Isi manual lalu Simpan, atau gunakan tombol Ambil Lokasi GPS.');
        }
    }

    function auditMetaText(meta) {
        if (!meta || typeof meta !== 'object') return '-';
        const entries = Object.entries(meta).filter(([, v]) => v !== null && v !== undefined && v !== '');
        if (!entries.length) return '-';
        return entries.map(([k, v]) => {
            const val = typeof v === 'object' ? JSON.stringify(v) : String(v);
            return k + ': ' + val;
        }).join(' · ');
    }

    function auditEventLabel(event) {
        const map = {
            'auth.login.succeeded': 'Login berhasil',
            'auth.login.failed': 'Login gagal',
            'auth.login.throttled': 'Login dibatasi',
            'auth.login.locked': 'Akun terkunci sementara',
            'auth.logout': 'Logout',
            'order.visitor_created': 'Order visitor dibuat',
            'order.staff_created': 'Order kasir dibuat',
            'order.verified': 'Pembayaran diverifikasi',
            'order.completed': 'Order selesai',
            'order.cancelled': 'Order dibatalkan',
            'order.proof_viewed': 'Bukti bayar dilihat',
            'visitor.status_lookup_failed': 'Cek status gagal',
            'settings.updated': 'Pengaturan diubah',
            'menu.created': 'Menu ditambah',
            'menu.updated': 'Menu diubah',
            'menu.stock_updated': 'Stok menu diubah',
            'ingredient.created': 'Bahan ditambah',
            'ingredient.updated': 'Bahan diubah',
            'recipe.saved': 'Resep disimpan',
            'cash_entry.created': 'Catatan kas dibuat',
            'shift.clock_in': 'Clock in',
            'shift.clock_out': 'Clock out',
            'privacy.purged': 'Pembersihan data',
        };
        return map[event] || event || '-';
    }

    function auditMatchesFilter(log, filter) {
        const sev = String(log.severity || 'info').toLowerCase();
        const event = String(log.event || '').toLowerCase();
        if (filter === 'warning') return sev === 'warning' || sev === 'critical';
        if (filter === 'failed') return event.startsWith('auth.login.') && (event.includes('failed') || event.includes('throttled') || event.includes('locked'));
        return true;
    }

    function renderAuditLogs() {
        const body = $('audit-log-body');
        if (!body) return;
        const logs = state.auditLogs || [];
        const filter = state.auditFilter || 'all';
        const filtered = logs.filter((log) => auditMatchesFilter(log, filter));

        const summary = $('audit-summary');
        if (summary) {
            const warn = logs.filter((l) => ['warning', 'critical'].includes(String(l.severity || '').toLowerCase())).length;
            const failed = logs.filter((l) => {
                const e = String(l.event || '').toLowerCase();
                return e.startsWith('auth.login.') && (e.includes('failed') || e.includes('throttled') || e.includes('locked'));
            }).length;
            const cards = [
                { key: 'all', label: 'Total log', value: logs.length, tone: '' },
                { key: 'warning', label: 'Peringatan/Kritis', value: warn, tone: warn ? 'is-warn' : '' },
                { key: 'failed', label: 'Login gagal/dibatasi', value: failed, tone: failed ? 'is-danger' : '' },
            ];
            summary.innerHTML = cards.map((c) => {
                const active = filter === c.key ? ' is-active' : '';
                return '<button type="button" class="audit-stat audit-stat-btn' + active + '" data-audit-filter="' + esc(c.key) + '">' +
                    '<span class="audit-stat-label">' + esc(c.label) + '</span>' +
                    '<strong class="audit-stat-value ' + c.tone + '">' + c.value + '</strong>' +
                    '<span class="audit-stat-hint">' + (active ? 'Sedang ditampilkan' : 'Klik untuk filter') + '</span>' +
                '</button>';
            }).join('');
            summary.querySelectorAll('[data-audit-filter]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const next = btn.dataset.auditFilter || 'all';
                    state.auditFilter = state.auditFilter === next && next !== 'all' ? 'all' : next;
                    renderAuditLogs();
                });
            });
        }

        if (!filtered.length) {
            const msg = logs.length ? 'Tidak ada log untuk filter ini.' : 'Belum ada audit log.';
            body.innerHTML = '<tr><td colspan="6" class="table-empty">' + esc(msg) + '</td></tr>';
            return;
        }

        body.innerHTML = filtered.map((log) => {
            const when = log.created_at ? new Date(log.created_at).toLocaleString('id-ID', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }) : '-';
            const meta = auditMetaText(log.meta);
            const detail = esc(meta.length > 160 ? meta.slice(0, 157) + '...' : meta);
            const sev = String(log.severity || 'info').toLowerCase();
            const sevClass = sev === 'critical' ? 'danger' : (sev === 'warning' ? 'warn' : (sev === 'notice' ? 'notice' : 'info'));
            const sevLabel = sev === 'critical' ? 'Kritis' : (sev === 'warning' ? 'Warning' : (sev === 'notice' ? 'Notice' : 'Info'));
            const event = String(log.event || '-');
            const label = auditEventLabel(event);
            const target = (log.target || '-') + (log.target_id ? ' #' + esc(String(log.target_id)) : '');
            return '<tr>' +
                '<td class="audit-time">' + esc(when) + '</td>' +
                '<td><div class="audit-event"><span class="audit-event-name">' + esc(label) + '</span><code class="audit-event-code">' + esc(event) + '</code></div></td>' +
                '<td>' + esc(log.actor || 'sistem/visitor') + '</td>' +
                '<td>' + esc(target) + '</td>' +
                '<td><span class="audit-ip">' + esc(log.ip || '-') + '</span></td>' +
                '<td><div class="audit-detail-wrap"><span class="sev-pill sev-' + sevClass + '">' + esc(sevLabel) + '</span><span class="audit-detail">' + (detail || '-') + '</span></div></td>' +
            '</tr>';
        }).join('');
    }

    async function loadAuditLogs() {
        if (!window.STARBAS.auditUrl) return;
        const body = $('audit-log-body');
        if (!body) return;
        body.innerHTML = '<tr><td colspan="6" class="table-empty">Memuat log...</td></tr>';
        try {
            const data = await api(window.STARBAS.auditUrl);
            state.auditLogs = data.logs || [];
            const retention = data.retention_days || {};
            const note = $('audit-retention-note');
            if (note && retention.orders) note.textContent = 'Pesanan ' + retention.orders + ' hari · Log audit ' + retention.audit + ' hari. Pembersihan bisa manual atau otomatis (scheduler mingguan).';
            renderAuditLogs();
        } catch (exception) {
            body.innerHTML = '<tr><td colspan="6" class="table-empty">Gagal memuat log.</td></tr>';
            toast(exception.message, 'error');
        }
    }

    async function purgeOldData() {
        if (!window.STARBAS.purgeUrl) return;
        const ok = await confirmDialog({
            title: 'Bersihkan data lama?',
            text: 'Pesanan selesai/batal lama beserta bukti bayar akan dihapus permanen sesuai kebijakan retensi.',
            confirmText: 'Ya, bersihkan',
            cancelText: 'Batal',
            icon: 'warning',
            confirmColor: '#dc2626',
        });
        if (!ok) return;
        try {
            const data = await api(window.STARBAS.purgeUrl, { method: 'POST', body: JSON.stringify({ confirm: true }) });
            toast(data.message || 'Pembersihan selesai.');
            await loadAuditLogs();
        } catch (exception) {
            toast(exception.message, 'error');
        }
    }

    $('settings-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            store_name: $('set-name').value.trim(),
            store_address: $('set-address').value.trim(),
            store_phone: $('set-phone').value.trim(),
            tax_rate: num($('set-tax').value),
            max_distance_m: num($('set-distance').value),
            store_lat: $('set-lat').value || null,
            store_lng: $('set-lng').value || null,
            receipt_footer: $('set-footer').value.trim(),
        };

        try {
            const data = await api(window.STARBAS.settingsUrl, { method: 'PUT', body: JSON.stringify(payload) });
            state.settings = data.settings;
            applySettings();
            toast(data.message || 'Pengaturan disimpan.');
        } catch (exception) {
            toast(exception.message, 'error');
        }
    });

    function setLocationStatus(message, type = '') {
        const element = $('settings-location-status');
        element.textContent = message;
        element.className = 'location-status ' + type;
    }

    const refreshAuditBtn = $('refresh-audit-btn');
    if (refreshAuditBtn) refreshAuditBtn.addEventListener('click', loadAuditLogs);
    const purgeBtn = $('purge-data-btn');
    if (purgeBtn) purgeBtn.addEventListener('click', purgeOldData);

    $('detect-location').addEventListener('click', async () => {
        if (!navigator.geolocation) {
            setLocationStatus('Browser tidak mendukung GPS. Isi latitude/longitude manual lalu Simpan.', 'error');
            return;
        }

        const secure = window.isSecureContext || ['localhost', '127.0.0.1'].includes(window.location.hostname);
        if (!secure) {
            setLocationStatus('Akses GPS butuh HTTPS atau localhost. Isi latitude/longitude manual lalu Simpan.', 'error');
            return;
        }

        if (navigator.permissions && navigator.permissions.query) {
            try {
                const permission = await navigator.permissions.query({ name: 'geolocation' });
                if (permission.state === 'denied') {
                    setLocationStatus('Izin lokasi diblokir. Aktifkan izin lokasi situs ini dari ikon kunci di address bar, atau isi latitude/longitude manual.', 'error');
                    return;
                }
            } catch (_) { /* Permissions API opsional */ }
        }

        setLocationStatus('Mengambil lokasi...');

        const getPosition = (options) => new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, options);
        });

        try {
            let position;
            try {
                position = await getPosition({ enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
            } catch (firstError) {
                position = await getPosition({ enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 });
            }

            const { latitude, longitude, accuracy } = position.coords;
            $('set-lat').value = latitude.toFixed(7);
            $('set-lng').value = longitude.toFixed(7);
            const acc = accuracy ? Math.round(accuracy) : null;
            const accText = acc ? ` (akurasi ±${acc} m)` : '';
            const warn = acc && acc > 50 ? ' Akurasi GPS rendah; sebaiknya cek titik di peta/isi manual jika perlu.' : '';
            setLocationStatus(`Lokasi terdeteksi: ${latitude.toFixed(6)}, ${longitude.toFixed(6)}${accText}. Klik Simpan Pengaturan.${warn}`, acc && acc > 100 ? '' : 'ok');
        } catch (error) {
            let message = 'Gagal mengambil lokasi. Coba lagi atau isi latitude/longitude manual.';
            if (error && error.code === 1) {
                message = 'Izin lokasi ditolak. Buka izin situs (ikon kunci di address bar), pilih Izinkan untuk Lokasi, lalu coba lagi. Atau isi latitude/longitude manual.';
            } else if (error && error.code === 2) {
                message = 'Lokasi tidak tersedia. Pastikan layanan lokasi aktif, lalu coba lagi atau isi manual.';
            } else if (error && error.code === 3) {
                message = 'Permintaan lokasi timeout. Coba lagi atau isi latitude/longitude manual.';
            }
            setLocationStatus(message, 'error');
        }
    });

    // ---------- Clock & polling ----------
    function tickClock() {
        const now = new Date();
        $('live-clock').textContent = now.toLocaleString('id-ID', {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
            hour: '2-digit', minute: '2-digit',
        });
    }

    setInterval(tickClock, 1000);
    setInterval(() => {
        if (state.view === 'pesanan' || state.view === 'kasir') {
            refreshIncoming();
        }
    }, 20000);

    // ---------- Init ----------
    tickClock();
    loadBootstrap().then(() => {
        if (!userSelectedView) setView('kasir');
        refreshIncoming();
    }).catch((exception) => {
        toast(exception.message || 'Gagal memuat data.', 'error');
    });
})();
