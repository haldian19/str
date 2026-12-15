@extends('layouts.app')

@section('title', 'Pesan Menu - Starbas Coffee')

@section('content')
<div class="visitor-shell">
    <header class="visitor-header">
        <div class="brand">
            <div class="brand-mark">S</div>
            <div>
                <div class="brand-name">Starbas</div>
                <div class="brand-sub">Coffee &amp; Kitchen</div>
            </div>
        </div>
        <div class="visitor-badge" id="visitor-store-info">Lokasi toko diatur oleh admin</div>
    </header>

    <div class="visitor-steps" id="visitor-steps">
        <span class="visitor-step active" data-step-label="1">1. Pilih Menu</span>
        <span class="visitor-step" data-step-label="2">2. Data Pemesan</span>
        <span class="visitor-step" data-step-label="3">3. Bayar QRIS</span>
        <span class="visitor-step" data-step-label="4">4. Selesai</span>
    </div>

    <!-- STEP 1: MENU -->
    <section id="visitor-step-menu">
        <div class="visitor-menu-layout">
            <div class="panel">
                <div class="panel-head">
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
                        <div>
                            <h2 style="margin:0;font-family:var(--font-display);font-size:26px">Menu Kami</h2>
                            <p class="muted" id="visitor-greeting">Pilih menu favorit Anda terlebih dahulu.</p>
                        </div>
                    </div>
                    <div class="category-chips" id="visitor-category-chips"></div>
                </div>
                <div class="product-grid" id="visitor-product-grid" style="padding:20px"></div>
            </div>

            <div class="panel cart-panel visitor-cart">
                <div class="cart-head">
                    <h2>Keranjang</h2>
                    <span class="muted" id="visitor-cart-count">0 item</span>
                </div>
                <div class="cart-items" id="visitor-cart-items" style="min-height:120px"></div>
                <div class="cart-summary">
                    <div class="summary-row"><span>Subtotal</span><span id="visitor-subtotal">-</span></div>
                    <div class="summary-row"><span>PPN <span id="visitor-tax-rate">-</span></span><span id="visitor-tax">-</span></div>
                    <div class="summary-row total-row"><span>Total</span><span id="visitor-total">-</span></div>
                    <button class="btn btn-primary btn-block" id="visitor-to-payment" disabled>Lanjut ke Pembayaran</button>
                    <p class="muted" style="font-size:12px;margin:8px 0 0;text-align:center">Nama dan nomor HP diisi pada langkah berikutnya.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- STEP 2: DATA PEMESAN -->
    <section id="visitor-step-identity" style="display:none">
        <div class="panel visitor-card">
            <h2>Data Pemesan</h2>
            <p class="sub">Isi nama, nomor HP, dan alamat agar pesanan mudah dipanggil kasir. Pembayaran QRIS dilakukan setelah data ini lengkap.</p>

            <div class="identity-grid">
                <div class="field">
                    <label for="visitor-name">Nama</label>
                    <input class="input" id="visitor-name" maxlength="40" placeholder="Contoh: Andi" autocomplete="name">
                </div>
                <div class="field">
                    <label for="visitor-phone">Nomor HP</label>
                    <input class="input" id="visitor-phone" maxlength="20" inputmode="tel" placeholder="08xxxxxxxxxx" autocomplete="tel">
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;gap:10px;margin-top:20px;flex-wrap:wrap">
                <button class="btn btn-secondary" id="visitor-back-menu">&larr; Kembali ke Menu</button>
                <button class="btn btn-primary" id="visitor-to-payment-confirm">Lanjut ke Pembayaran QRIS</button>
            </div>
        </div>
    </section>

    <!-- STEP 3: PEMBAYARAN -->
    <section id="visitor-step-payment" style="display:none">
        <div class="visitor-menu-layout">
            <div class="panel visitor-card">
                <h2>Pembayaran QRIS</h2>
                <p class="sub">Periksa pesanan Anda, scan QRIS, lalu unggah bukti pembayaran. Kasir akan memverifikasi sebelum pesanan diproses.</p>

                <div class="visitor-line"><strong>Pesanan untuk</strong><span id="payment-customer"></span></div>
                <div id="payment-items" style="margin:10px 0 16px"></div>

                <div class="cart-summary" style="border-top:1px solid var(--line)">
                    <div class="summary-row"><span>Subtotal</span><span id="payment-subtotal">-</span></div>
                    <div class="summary-row"><span>PPN</span><span id="payment-tax">-</span></div>
                    <div class="summary-row total-row"><span>Total Bayar</span><span id="payment-total">-</span></div>
                </div>

                <div style="margin-top:18px">
                    <label style="font-weight:650;font-size:14px;display:block;margin-bottom:8px">Bukti Pembayaran (wajib)</label>
                    <div class="dropzone" id="proof-dropzone" role="button" tabindex="0">
                        <input type="file" id="proof-input" accept="image/jpeg,image/png,image/webp" hidden>
                        <div id="proof-hint">Klik atau seret foto/screenshot bukti QRIS ke sini.<br><span class="muted">JPG, PNG, atau WEBP. Maksimal 2 MB.</span></div>
                        <img id="proof-preview" class="proof-preview" alt="Pratinjau bukti pembayaran" style="display:none">
                    </div>
                </div>

                <div class="field" style="margin-top:14px">
                    <label for="payment-note">Catatan (opsional)</label>
                    <input class="input" id="payment-note" maxlength="200" placeholder="Contoh: es sedikit, tanpa gula">
                </div>

                <div style="display:flex;justify-content:space-between;gap:10px;margin-top:20px;flex-wrap:wrap">
                    <button class="btn btn-secondary" id="visitor-back-data">&larr; Kembali ke Data Pemesan</button>
                    <button class="btn btn-primary" id="visitor-submit">Kirim Pesanan &amp; Bukti</button>
                </div>
            </div>

            <div class="panel visitor-card visitor-cart">
                <div class="qris-box">
                    <div style="font-weight:700;margin-bottom:4px">Scan QRIS Starbas Coffee</div>
                    <img id="qris-image" src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=STARBAS-COFFEE-QRIS-PEMBAYARAN&margin=0" alt="QRIS Starbas Coffee">
                    <p class="muted" style="margin:10px 0 0">Bayar sesuai total <strong id="qris-total-hint">-</strong>, lalu unggah foto/screenshot bukti pembayaran.</p>
                </div>
                <div class="pill-note" style="margin-top:14px">Pesanan baru diproses setelah kasir memverifikasi bukti QRIS.</div>
            </div>
        </div>
    </section>

    <!-- STEP 4: SUKSES -->
    <section id="visitor-step-success" style="display:none">
        <div class="panel visitor-card">
            <div class="success-box">
                <div class="success-icon"><i class="fa-solid fa-mug-hot"></i></div>
                <h2>Pesanan Terkirim!</h2>
                <p class="sub">Kode pesanan Anda</p>
                <div class="order-code" id="success-code">-</div>
                <p class="muted" id="success-message" style="margin-top:10px">Menunggu verifikasi pembayaran oleh kasir.</p>
                <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:20px">
                    <button class="btn btn-primary" id="visitor-new-order">Pesan Lagi</button>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
window.STARBAS_VISITOR = {
    bootstrapUrl: @json(route('visitor.bootstrap')),
    orderUrl: @json(route('visitor.orders')),
};
</script>
<script src="{{ asset('js/visitor.js') }}"></script>
@endpush
