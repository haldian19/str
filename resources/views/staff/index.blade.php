@extends('layouts.app')

@section('title', 'Starbas Coffee - Staff')

@section('content')
    <script nonce="{{ $cspNonce ?? '' }}">
      (function () {
        function closeNav() {
          var sidebar = document.getElementById('app-sidebar');
          var bd = document.getElementById('sidebar-backdrop');
          var toggles = [document.getElementById('mobile-nav-toggle'), document.getElementById('mobile-nav-toggle-inline')].filter(Boolean);
          if (sidebar) { sidebar.classList.remove('open'); sidebar.setAttribute('aria-hidden', 'false'); }
          if (bd) bd.classList.remove('show');
          document.body.classList.remove('nav-open');
          toggles.forEach(function (btn) { btn.setAttribute('aria-expanded', 'false'); });
        }
        function openNav() {
          var sidebar = document.getElementById('app-sidebar');
          var bd = document.getElementById('sidebar-backdrop');
          var toggles = [document.getElementById('mobile-nav-toggle'), document.getElementById('mobile-nav-toggle-inline')].filter(Boolean);
          if (sidebar) sidebar.classList.add('open');
          if (bd) bd.classList.add('show');
          document.body.classList.add('nav-open');
          toggles.forEach(function (btn) { btn.setAttribute('aria-expanded', 'true'); });
        }
        window.__toggleStaffNav = function (event) {
          if (event) {
            if (event.preventDefault) event.preventDefault();
            if (event.stopPropagation) event.stopPropagation();
          }
          var sidebar = document.getElementById('app-sidebar');
          if (!sidebar) return false;
          if (sidebar.classList.contains('open')) closeNav(); else openNav();
          return false;
        };
        window.__closeStaffNav = closeNav;
        document.addEventListener('click', function (event) {
          var t = event.target;
          if (!t || !t.closest) return;
          if (t.closest('#mobile-nav-toggle, #mobile-nav-toggle-inline')) {
            window.__toggleStaffNav(event);
            return;
          }
          if (t.closest('#sidebar-close') || t.closest('#sidebar-backdrop')) {
            closeNav();
            return;
          }
          var navItem = t.closest('#main-nav .nav-item');
          if (navItem) {
            if (typeof window.__setStaffView === 'function' && navItem.dataset.view) {
              window.__setStaffView(navItem.dataset.view);
            }
            if (window.innerWidth <= 860) closeNav();
          }
        }, false);
      })();
    </script>
    <button type="button" class="mobile-nav-toggle" id="mobile-nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="main-nav">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>
<div class="app-shell">
    <aside class="sidebar" id="app-sidebar">
        <div class="sidebar-top">
            <div class="brand">
                <div class="brand-mark">S</div>
                <div>
                    <div class="brand-name">Starbas</div>
                    <div class="brand-sub">Coffee POS</div>
                </div>
            </div>
            <button type="button" class="sidebar-close" id="sidebar-close" aria-label="Tutup menu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="nav" id="main-nav">
            <button class="nav-item active" data-view="kasir"><span class="nav-icon"><i class="fa-solid fa-cash-register"></i></span><span>Kasir</span></button>
            <button class="nav-item" data-view="pesanan"><span class="nav-icon"><i class="fa-solid fa-inbox"></i></span><span>Pesanan Masuk</span></button>
            <button class="nav-item" data-view="stok" data-owner="1"><span class="nav-icon"><i class="fa-solid fa-boxes-stacked"></i></span><span>Stok &amp; Resep</span></button>
            <button class="nav-item" data-view="shift"><span class="nav-icon"><i class="fa-solid fa-clock"></i></span><span>Shift Harian</span></button>
            <button class="nav-item" data-view="laporan" data-owner="1"><span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span><span>Laporan</span></button>
            <button class="nav-item" data-view="history" data-owner="1"><span class="nav-icon"><i class="fa-solid fa-receipt"></i></span><span>History Pesanan</span></button>
            <button class="nav-item" data-view="keuangan" data-owner="1"><span class="nav-icon"><i class="fa-solid fa-wallet"></i></span><span>Keuangan</span></button>
            <button class="nav-item" data-view="pengaturan" data-owner="1"><span class="nav-icon"><i class="fa-solid fa-gear"></i></span><span>Pengaturan</span></button>
            <button class="nav-item" data-view="keamanan" data-owner="1"><span class="nav-icon"><i class="fa-solid fa-shield-halved"></i></span><span>Logs Keamanan</span></button>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-stat"><span>Peran</span><strong id="sidebar-role">-</strong></div>
            <button class="btn btn-secondary btn-sm" id="logout-btn"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Keluar</button>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-nav-toggle inline" id="mobile-nav-toggle-inline" aria-label="Buka menu" aria-expanded="false" aria-controls="main-nav">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <div>
                    <p class="eyebrow" id="page-eyebrow">Operasional</p>
                    <h1 id="page-title">Kasir</h1>
                </div>
            </div>
            <div class="clock" id="live-clock">-</div>
        </header>

        <!-- KASIR -->
        <section class="view active" id="view-kasir">
            <div class="pos-layout">
                <div class="panel catalog-panel">
                    <div class="panel-head">
                        <div class="category-chips" id="category-chips"></div>
                    </div>
                    <div class="product-grid" id="product-grid"></div>
                </div>

                <div class="panel cart-panel">
                    <div class="cart-head">
                        <h2>Pesanan</h2>
                        <button class="btn btn-ghost btn-sm" id="clear-cart">Kosongkan</button>
                    </div>

                    <div class="identity-grid st-cf29108b">
                        <input class="input" id="staff-customer-name" maxlength="40" placeholder="Nama pelanggan (opsional)">
                        <input class="input" id="staff-customer-phone" maxlength="20" inputmode="tel" placeholder="Nomor HP (opsional)">
                    </div>

                    <div class="cart-items" id="cart-items"></div>

                    <div class="cart-summary">
                        <div class="summary-row"><span>Subtotal</span><span id="cart-subtotal">Rp 0</span></div>
                        <div class="summary-row"><span>PPN <span id="cart-tax-rate">0%</span></span><span id="cart-tax">Rp 0</span></div>
                        <div class="summary-row total-row"><span>Total</span><span id="cart-total">Rp 0</span></div>

                        <div class="payment-methods st-33e95ec3">
                            <button type="button" class="pay-btn active" data-method="Tunai">Tunai</button>
                            <button type="button" class="pay-btn" data-method="QRIS">QRIS</button>
                        </div>

                        <div id="cash-row">
                            <label class="muted" for="staff-cash">Uang diterima</label>
                            <input class="input" id="staff-cash" type="number" min="0" step="500" placeholder="0">
                            <div class="summary-row st-8a77e5a3"><span>Kembalian</span><span id="cart-change">Rp 0</span></div>
                        </div>

                        <div id="staff-qris-row" class="qris-box st-113c89b1">
                            <div class="st-a848666e">Scan QRIS</div>
                            <img id="staff-qris-image" class="qris-image" src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=STARBAS-COFFEE-QRIS&margin=10" alt="QRIS Starbas Coffee" loading="eager" decoding="async">
                            <div id="staff-qris-fallback" class="qris-fallback">QR tidak bisa dimuat. Coba refresh halaman.</div>
                            <p class="muted st-82460327">Total bayar: <strong id="staff-qris-total">Rp 0</strong></p>
                        </div>

                        <input class="input" id="staff-note" maxlength="200" placeholder="Catatan pesanan (opsional)">
                        <button class="btn btn-primary btn-block" id="checkout-btn">Simpan Transaksi</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- PESANAN MASUK -->
        <section class="view" id="view-pesanan">
            <div class="panel">
                <div class="toolbar">
                    <h3>Pesanan Masuk</h3>
                    <div class="toolbar-left">
                        <span class="pill-note" id="incoming-updated">Belum dimuat</span>
                        <button class="btn btn-secondary btn-sm" id="refresh-incoming">Muat ulang</button>
                    </div>
                </div>
                <div class="orders-grid" id="incoming-grid"></div>
            </div>
        </section>

        <!-- STOK & RESEP -->
        <section class="view" id="view-stok">
            <div class="inv-search-wrap">
                <input class="input" id="inv-search" placeholder="Cari menu, bahan baku, atau resep..." autocomplete="off">
            </div>
            <div class="inv-cards">
                <button type="button" class="inv-card active" data-inv-tab="menu">
                    <div class="inv-card-icon"><i class="fa-solid fa-utensils"></i></div>
                    <div class="inv-card-body">
                        <div class="inv-card-title">Stok Menu</div>
                        <div class="inv-card-sub" id="inv-count-menu">Harga, HPP, dan stok jual</div>
                    </div>
                </button>
                <button type="button" class="inv-card" data-inv-tab="ingredient">
                    <div class="inv-card-icon"><i class="fa-solid fa-box-open"></i></div>
                    <div class="inv-card-body">
                        <div class="inv-card-title">Bahan Baku</div>
                        <div class="inv-card-sub" id="inv-count-ingredient">Stok bahan dan nilai persediaan</div>
                    </div>
                </button>
                <button type="button" class="inv-card" data-inv-tab="recipe">
                    <div class="inv-card-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                    <div class="inv-card-body">
                        <div class="inv-card-title">Resep &amp; Takaran</div>
                        <div class="inv-card-sub" id="inv-count-recipe">Takaran bahan per menu</div>
                    </div>
                </button>
            </div>

            <div class="inv-panel" data-inv-panel="menu">
                <div class="panel">
                    <div class="toolbar">
                        <h3>Stok Menu</h3>
                        <div class="toolbar-left">
                            <button class="btn btn-secondary btn-sm" id="add-menu-btn">Tambah Menu</button>
                            <button class="btn btn-primary btn-sm" id="save-menu-stock">Simpan Stok Menu</button>
                        </div>
                    </div>
                    <div class="summary-strip" id="stock-summary"></div>
                    <p class="pill-note st-e5a397fa">HPP menu yang sudah punya resep dihitung otomatis dari takaran bahan. HPP manual dipakai jika menu belum punya resep.</p>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Menu</th><th>Kategori</th><th class="num">Harga</th><th class="num">HPP</th><th class="num">Stok</th><th class="num">Min</th><th>Stasiun</th><th></th></tr>
                            </thead>
                            <tbody id="menu-stock-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="inv-panel st-6b99de8b" data-inv-panel="ingredient">
                <div class="panel">
                    <div class="toolbar">
                        <h3>Bahan Baku</h3>
                        <div class="toolbar-left"><button class="btn btn-secondary btn-sm" id="add-ingredient-btn">Tambah Bahan</button></div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Bahan</th><th>Satuan</th><th class="num">Stok</th><th class="num">Min</th><th class="num">Biaya/Unit</th><th class="num">Nilai</th><th>Status</th><th></th></tr>
                            </thead>
                            <tbody id="ingredient-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="inv-panel st-6b99de8b" data-inv-panel="recipe">
                <div class="panel">
                    <div class="toolbar">
                        <h3>Resep &amp; Takaran</h3>
                        <div class="toolbar-left"><button class="btn btn-secondary btn-sm" id="add-recipe-btn">Tambah Takaran</button></div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Menu</th><th>Bahan</th><th class="num">Takaran</th><th class="num">Biaya</th><th></th></tr>
                            </thead>
                            <tbody id="recipe-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- SHIFT -->
        <section class="view" id="view-shift">
            <div class="st-2b4ce432">
                <div class="panel">
                    <div class="toolbar"><h3>Catat Jam Masuk</h3></div>
                    <form id="shift-form" class="st-0b9dcdb0">
                        <div class="field"><label for="shift-employee">Nama Karyawan</label><input class="input" id="shift-employee" maxlength="80" required></div>
                        <div class="field"><label for="shift-role">Posisi</label>
                            <select class="input" id="shift-role">
                                <option>Kasir</option><option>Owner</option><option>Barista</option><option>Kitchen</option>
                            </select>
                        </div>
                        <div class="field"><label for="shift-note">Catatan</label><input class="input" id="shift-note" maxlength="160" placeholder="Opsional"></div>
                        <button class="btn btn-primary" type="submit">Catat Masuk</button>
                    </form>
                </div>

                <div class="panel">
                    <div class="toolbar">
                        <h3>Riwayat Shift</h3>
                        <div class="toolbar-left">
                            <button class="chip active" data-shift-filter="all">Semua</button>
                            <button class="chip" data-shift-filter="open">Berjalan</button>
                            <button class="chip" data-shift-filter="closed">Selesai</button>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Tanggal</th><th>Karyawan</th><th>Posisi</th><th>Masuk</th><th>Keluar</th><th>Durasi</th><th></th></tr>
                            </thead>
                            <tbody id="shift-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- LAPORAN -->
        <section class="view" id="view-laporan">
            <div class="panel">
                <div class="toolbar">
                    <h3>Ringkasan Penjualan</h3>
                    <div class="toolbar-left" id="report-periods">
                        <button class="chip active" data-period="daily">Harian</button>
                        <button class="chip" data-period="weekly">Mingguan</button>
                        <button class="chip" data-period="monthly">Bulanan</button>
                        <button class="chip" data-period="yearly">Tahunan</button>
                    </div>
                </div>
                <div class="stats-grid" id="report-stats"></div>
                <div class="report-grid st-c6394404">
                    <div class="report-card">
                        <h3>Tren 7 Hari</h3>
                        <div class="daily-chart" id="report-trend"></div>
                    </div>
                    <div class="report-card">
                        <h3>Metode Pembayaran</h3>
                        <div class="breakdown" id="report-payments"></div>
                    </div>
                    <div class="report-card">
                        <h3>Menu Terlaris</h3>
                        <div class="breakdown" id="report-top-menus"></div>
                    </div>
                    <div class="report-card">
                        <h3>Stok Menipis</h3>
                        <div class="breakdown" id="report-low-stock"></div>
                    </div>
                </div>

            </div>
        </section>

        <!-- HISTORY PESANAN -->
        <section class="view" id="view-history">
            <div class="panel">
                <div class="toolbar">
                    <h3>History Pesanan</h3>
                    <div class="toolbar-left">
                        <input class="input" id="history-search" placeholder="Cari kode / nama / nomor HP">
                        <button class="btn btn-secondary btn-sm" id="history-refresh-btn"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Muat</button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Metode</th><th class="num">Total</th><th>Status</th><th>Waktu</th></tr></thead>
                        <tbody id="history-body"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- KEUANGAN -->
        <section class="view" id="view-keuangan">
            <div class="st-2b4ce432">
                <div class="panel">
                    <div class="toolbar"><h3>Ringkasan Keuangan</h3></div>
                    <div class="stats-grid" id="finance-stats"></div>
                </div>
                <div class="panel">
                    <div class="toolbar"><h3>Catat Modal / Pengeluaran</h3></div>
                    <form id="cash-form" class="st-4500351f">
                        <div class="field"><label for="cash-type">Jenis</label>
                            <select class="input" id="cash-type">
                                <option value="capital">Modal Awal</option>
                                <option value="expense">Pengeluaran Tak Terduga</option>
                            </select>
                        </div>
                        <div class="field"><label for="cash-amount">Nominal (Rp)</label><input class="input" id="cash-amount" type="number" min="1" step="1" required></div>
                        <div class="field"><label for="cash-note">Keterangan</label><input class="input" id="cash-note" maxlength="160" required></div>
                        <button class="btn btn-primary" type="submit">Simpan</button>
                    </form>
                </div>
                <div class="panel">
                    <div class="toolbar"><h3>Riwayat Keuangan</h3></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Dicatat oleh</th><th class="num">Nominal</th></tr></thead>
                            <tbody id="cash-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- PENGATURAN -->
        <section class="view" id="view-pengaturan">
            <div class="panel settings-panel">
                <h3>Pengaturan Toko</h3>
                <form id="settings-form">
                    <div class="form-grid">
                        <div class="field field-wide"><label for="set-name">Nama Toko</label><input class="input" id="set-name" maxlength="80" required></div>
                        <div class="field field-wide"><label for="set-address">Alamat</label><input class="input" id="set-address" maxlength="200"></div>
                        <div class="field"><label for="set-phone">Telepon</label><input class="input" id="set-phone" maxlength="30"></div>
                        <div class="field"><label for="set-tax">PPN (%)</label><input class="input" id="set-tax" type="number" min="0" max="100" step="0.5" required></div>
                        <div class="field"><label for="set-distance">Jarak Maksimal Order (meter)</label><input class="input" id="set-distance" type="number" min="1" max="10000" required></div>
                        <div class="field"><label for="set-footer">Catatan Struk</label><input class="input" id="set-footer" maxlength="200"></div>
                        <div class="field"><label for="set-lat">Latitude Toko</label><input class="input" id="set-lat" type="number" step="any" min="-90" max="90" placeholder="-6.2088"></div>
                        <div class="field"><label for="set-lng">Longitude Toko</label><input class="input" id="set-lng" type="number" step="any" min="-180" max="180" placeholder="106.8456"></div>
                    </div>
                    <div class="location-card st-d6f2af6e">
                        <div class="st-00d4b9da">
                            <button type="button" class="btn btn-secondary btn-sm" id="detect-location">Ambil Lokasi GPS</button>
                            <span class="pill-note">Lokasi toko diatur khusus admin/owner. Pengunjung tidak perlu mengisi koordinat.</span>
                        </div>
                        <div class="location-status" id="settings-location-status">Bisa ambil lokasi otomatis (GPS) atau isi latitude/longitude manual lalu Simpan.</div>
                    </div>
                    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Pengaturan</button></div>
                </form>
            </div>

        </section>

        <!-- LOGS KEAMANAN -->
        <section id="view-keamanan" class="view">
            <div class="view-header st-88fe1e67">
                <div>
                    <h2>Logs Keamanan</h2>
                    <p class="sub">Audit aktivitas penting, jejak login/order/perubahan data, dan kontrol retensi privasi.</p>
                </div>
                <span class="badge-pill owner">OWNER ONLY</span>
            </div>

            <div class="audit-hero panel">
                <div class="audit-hero-main">
                    <div class="audit-hero-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <div class="audit-hero-title">Pusat Audit & Privasi</div>
                        <div class="audit-hero-sub">Memantau login, order, perubahan data, dan pembersihan data sensitif. PIN/token/bukti pembayaran tidak disimpan di log.</div>
                    </div>
                </div>
                <div class="audit-hero-actions">
                    <button type="button" class="btn btn-secondary btn-sm" id="refresh-audit-btn"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Muat Log</button>
                    <button type="button" class="btn btn-danger btn-sm" id="purge-data-btn"><i class="fa-solid fa-broom" aria-hidden="true"></i> Bersihkan Data Lama</button>
                </div>
            </div>

            <div class="audit-stats" id="audit-summary">
                <div class="audit-stat"><span class="audit-stat-label">Total log</span><strong class="audit-stat-value">-</strong></div>
                <div class="audit-stat"><span class="audit-stat-label">Peringatan/Kritis</span><strong class="audit-stat-value">-</strong></div>
                <div class="audit-stat"><span class="audit-stat-label">Login gagal/dibatasi</span><strong class="audit-stat-value">-</strong></div>
            </div>

            <div class="panel audit-panel">
                <div class="panel-head audit-panel-head">
                    <div>
                        <h3><i class="fa-solid fa-clock-rotate-left st-4b743e9e" aria-hidden="true"></i>Riwayat Aktivitas</h3>
                        <p class="muted" id="audit-retention-note">Pesanan 90 hari · Log audit 180 hari. Pembersihan bisa manual atau otomatis (scheduler mingguan).</p>
                    </div>
                    <div class="audit-legend">
                        <span class="sev-pill sev-info">Info</span>
                        <span class="sev-pill sev-notice">Notice</span>
                        <span class="sev-pill sev-warn">Warning</span>
                        <span class="sev-pill sev-danger">Kritis</span>
                    </div>
                </div>
                <div class="table-wrap audit-table-wrap">
                    <table class="data-table audit-table">
                        <thead><tr><th>Waktu</th><th>Event</th><th>Aktor</th><th>Target</th><th>IP</th><th>Detail</th></tr></thead>
                        <tbody id="audit-log-body"><tr><td colspan="6" class="table-empty">Klik "Muat Log" untuk melihat audit.</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- MODAL: MENU -->
<div class="modal-backdrop hidden" id="menu-modal">
    <div class="modal">
        <div class="modal-head"><h3 id="menu-modal-title">Tambah Menu</h3><button class="icon-btn" data-close="menu-modal"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal-body">
            <form id="menu-form" class="modal-form">
                <input type="hidden" id="menu-id">
                <div class="field field-wide"><label for="menu-name">Nama Menu</label><input class="input" id="menu-name" maxlength="100" required></div>
                <div class="field"><label for="menu-category">Kategori</label><select class="input" id="menu-category"></select></div>
                <div class="field"><label for="menu-station">Stasiun</label><select class="input" id="menu-station"><option>Bar</option><option>Kitchen</option></select></div>
                <div class="field"><label for="menu-price">Harga (Rp)</label><input class="input" id="menu-price" type="number" min="0" step="1" required></div>
                <div class="field"><label for="menu-cost">HPP (Rp)</label><input class="input" id="menu-cost" type="number" min="0" step="1" value="0"></div>
                <div class="field"><label for="menu-stock">Stok Porsi</label><input class="input" id="menu-stock" type="number" min="0" required></div>
                <div class="field"><label for="menu-min">Stok Minimum</label><input class="input" id="menu-min" type="number" min="0" required></div>
                <div class="field field-wide"><label for="menu-image">Gambar Menu</label><input class="input" id="menu-image" type="file" accept="image/jpeg,image/png,image/webp"><p class="pill-note st-fe7b4979">JPG, PNG, atau WEBP. Maks. 2 MB. Kosongkan jika tidak ingin mengubah gambar.</p></div>
                <div class="field field-wide st-6b99de8b" id="menu-image-current-wrap">
                    <label>Gambar Saat Ini</label>
                    <div class="st-be9931bf">
                        <img id="menu-image-preview" alt="Pratinjau gambar menu" class="st-aaa62a8a">
                        <label class="check-field st-4260ebea"><input type="checkbox" id="menu-image-clear">Hapus gambar</label>
                    </div>
                </div>
                <div class="field field-wide"><label for="menu-description">Deskripsi</label><input class="input" id="menu-description" maxlength="500"></div>
                <div class="check-field"><input type="checkbox" id="menu-active" checked><label for="menu-active">Menu aktif dijual</label></div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" data-close="menu-modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Menu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: BAHAN -->
<div class="modal-backdrop hidden" id="ingredient-modal">
    <div class="modal">
        <div class="modal-head"><h3 id="ingredient-modal-title">Tambah Bahan</h3><button class="icon-btn" data-close="ingredient-modal"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal-body">
            <form id="ingredient-form" class="modal-form">
                <input type="hidden" id="ingredient-id">
                <div class="field field-wide"><label for="ingredient-name">Nama Bahan</label><input class="input" id="ingredient-name" maxlength="100" required></div>
                <div class="field"><label for="ingredient-unit">Satuan</label><input class="input" id="ingredient-unit" maxlength="20" placeholder="gram / ml / pcs" required></div>
                <div class="field"><label for="ingredient-cost">Biaya per Satuan (Rp)</label><input class="input" id="ingredient-cost" type="number" min="0" required></div>
                <div class="field"><label for="ingredient-stock">Stok</label><input class="input" id="ingredient-stock" type="number" min="0" step="0.01" required></div>
                <div class="field"><label for="ingredient-min">Stok Minimum</label><input class="input" id="ingredient-min" type="number" min="0" step="0.01" required></div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" data-close="ingredient-modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Bahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: TAMBAH STOK BAHAN -->
<div class="modal-backdrop hidden" id="stock-adjust-modal">
    <div class="modal">
        <div class="modal-head"><h3>Tambah Stok Bahan</h3><button class="icon-btn" data-close="stock-adjust-modal"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal-body">
            <form id="stock-adjust-form" class="modal-form">
                <input type="hidden" id="stock-adjust-id">
                <div class="field field-wide"><label for="stock-adjust-name">Bahan</label><input class="input" id="stock-adjust-name" readonly></div>
                <div class="field"><label for="stock-adjust-qty">Jumlah Tambahan</label><input class="input" id="stock-adjust-qty" type="number" min="0.01" step="0.01" required></div>
                <div class="field"><label for="stock-adjust-note">Catatan</label><input class="input" id="stock-adjust-note" maxlength="160" placeholder="Opsional"></div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" data-close="stock-adjust-modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Stok</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: BUKTI PEMBAYARAN -->
<div class="modal-backdrop hidden" id="proof-modal">
    <div class="modal proof-modal">
        <div class="modal-head"><h3 id="proof-modal-title">Bukti Pembayaran</h3><button class="icon-btn" data-close="proof-modal"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal-body proof-modal-body">
            <div class="proof-detail-grid">
                <div class="proof-detail">
                    <div class="proof-meta">
                        <div class="proof-meta-row"><span class="muted">No. Pesanan</span><strong id="proof-order-code">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">Nama</span><strong id="proof-order-name">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">No. Telepon</span><strong id="proof-order-phone">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">Metode Bayar</span><strong id="proof-order-method">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">Total</span><strong id="proof-order-total">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">Status</span><strong id="proof-order-status">-</strong></div>
                    </div>
                    <div class="proof-items-block">
                        <div class="muted st-3d2a6da0">Pesanan</div>
                        <div id="proof-order-items" class="proof-items"></div>
                    </div>
                    <div id="proof-order-note-wrap" class="proof-note st-6b99de8b">
                        <div class="muted st-dac38362">Catatan</div>
                        <div id="proof-order-note"></div>
                    </div>
                </div>
                <div class="proof-image-wrap">
                    <div class="muted st-3d2a6da0">Bukti Pembayaran</div>
                    <img id="proof-modal-image" class="proof-image" alt="Bukti pembayaran" src="">
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-primary" data-close="proof-modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<!-- MODAL: RESEP -->
<div class="modal-backdrop hidden" id="recipe-modal">
    <div class="modal">
        <div class="modal-head"><h3 id="recipe-modal-title">Tambah Takaran Resep</h3><button class="icon-btn" data-close="recipe-modal"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal-body">
            <form id="recipe-form" class="modal-form">
                <div class="field"><label for="recipe-menu">Menu</label><select class="input" id="recipe-menu" required></select></div>
                <div class="field"><label for="recipe-ingredient">Bahan</label><select class="input" id="recipe-ingredient" required></select></div>
                <div class="field field-wide"><label for="recipe-qty">Takaran</label><input class="input" id="recipe-qty" type="number" min="0.01" step="0.01" required></div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" data-close="recipe-modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Takaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: STRUK -->
<div class="modal-backdrop hidden" id="receipt-modal">
    <div class="modal">
        <div class="modal-head"><h3>Struk Transaksi</h3><button class="icon-btn" data-close="receipt-modal"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal-body">
            <div class="receipt" id="receipt-content"></div>
            <div class="modal-actions st-f1eb02d2">
                <button type="button" class="btn btn-secondary" data-close="receipt-modal">Tutup</button>
                <button type="button" class="btn btn-primary" id="print-receipt">Cetak Struk</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
window.STARBAS = {
    bootstrapUrl: @json(route('bootstrap')),
    logoutUrl: @json(route('logout')),
    ordersUrl: @json(route('orders.incoming')),
    staffOrderUrl: @json(route('orders.store')),
    menusUrl: @json(route('menus.store')),
    menusStockUrl: @json(route('menus.stock')),
    ingredientsUrl: @json(route('ingredients.store')),
    recipesUrl: @json(route('recipes.store')),
    shiftsUrl: @json(route('shifts.index')),
    reportsUrl: @json(route('reports.summary')),
    financeUrl: @json(route('reports.finance')),
    lookupUrl: @json(route('reports.lookup')),
    historyUrl: @json(route('reports.history')),
    cashUrl: @json(route('cash.store')),
    settingsUrl: @json(route('settings.index')),
    auditUrl: @json(route('audit.index')),
    purgeUrl: @json(route('privacy.purge')),
};
</script>
<script src="{{ asset('js/staff.js') }}?v={{ filemtime(public_path('js/staff.js')) }}"></script>
@endpush
