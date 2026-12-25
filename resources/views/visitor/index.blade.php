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

    <div class="visitor-topbar">
        <div class="visitor-steps" id="visitor-steps">
            <span class="visitor-step active" data-step-label="1">1. Pilih Menu</span>
            <span class="visitor-step" data-step-label="2">2. Pemesan</span>
            <span class="visitor-step" data-step-label="3">3. Bayar QRIS</span>
            <span class="visitor-step" data-step-label="4">4. Selesai</span>
        </div>
        <button type="button" class="btn btn-secondary visitor-lookup-trigger" id="toggle-lookup-btn"><i class="fa-solid fa-magnifying-glass"></i> Cek Status Pesanan</button>
    </div>

    <div id="lookup-form-wrap" class="panel visitor-card visitor-status-lookup visitor-lookup-form-top st-d6d9100d">
        <div class="visitor-lookup-head">
            <div>
                <h3 class="st-e054757f">Cek Status Pesanan</h3>
                <p class="muted st-11696618">Masukkan kode pesanan <strong>atau nama</strong> dan nomor HP untuk melihat prosesnya.</p>
            </div>
        </div>
        <div class="visitor-lookup-form st-1b0f4999">
            <div class="identity-grid">
                <div class="field">
                    <label for="lookup-code">Kode Pesanan / Nama</label>
                    <input class="input" id="lookup-code" maxlength="80" placeholder="Contoh: QR-20261220-001 atau Andi">
                </div>
                <div class="field">
                    <label for="lookup-phone">Nomor HP</label>
                    <input class="input" id="lookup-phone" maxlength="20" inputmode="tel" placeholder="08xxxxxxxxxx">
                </div>
            </div>
            <div class="st-60ca5be9">
                <button type="button" class="btn btn-primary" id="lookup-order-btn"><i class="fa-solid fa-receipt"></i> Lihat Status</button>
            </div>
        </div>
    </div>

    <!-- STEP 1: MENU -->
    <section id="visitor-step-menu">
        <div class="visitor-menu-layout">
            <div class="panel">
                <div class="panel-head">
                    <div class="st-1305632b">
                        <div>
                            <h2 class="st-d7dc96f1">Menu Kami</h2>
                            <p class="muted" id="visitor-greeting">Pilih menu favorit Anda terlebih dahulu.</p>
                        </div>
                    </div>
                    <div class="category-chips" id="visitor-category-chips"></div>
                </div>
                <div class="product-grid st-769fed37" id="visitor-product-grid"></div>
            </div>

            <div class="panel cart-panel visitor-cart">
                <div class="cart-head">
                    <h2>Keranjang</h2>
                    <span class="muted" id="visitor-cart-count">0 item</span>
                </div>
                <div class="cart-items st-2faa5e34" id="visitor-cart-items"></div>
                <div class="cart-summary">
                    <div class="summary-row"><span>Subtotal</span><span id="visitor-subtotal">-</span></div>
                    <div class="summary-row"><span>PPN <span id="visitor-tax-rate">-</span></span><span id="visitor-tax">-</span></div>
                    <div class="summary-row total-row"><span>Total</span><span id="visitor-total">-</span></div>
                    <button class="btn btn-primary btn-block" id="visitor-to-payment" disabled>Lanjut ke Pembayaran</button>
                    <p class="muted st-41edda9a">Nama dan nomor HP diisi pada langkah berikutnya.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- STEP 2: DATA PEMESAN -->
    <section id="visitor-step-identity" class="st-6b99de8b">
        <div class="panel visitor-card">
            <h2>Data Pemesan</h2>
            <p class="sub">Isi nama dan nomor HP agar pesanan mudah dipanggil kasir. Pembayaran QRIS dilakukan setelah data ini lengkap.</p>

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

            <div class="st-f178c8d9">
                <button class="btn btn-secondary" id="visitor-back-menu">&larr; Kembali ke Menu</button>
                <button class="btn btn-primary" id="visitor-to-payment-confirm">Lanjut ke Pembayaran QRIS</button>
            </div>
        </div>
    </section>

    <!-- STEP 3: PEMBAYARAN -->
    <section id="visitor-step-payment" class="st-6b99de8b">
        <div class="visitor-menu-layout visitor-payment-layout">
            <div class="panel visitor-card visitor-payment-summary">
                <h2>Pembayaran QRIS</h2>
                <p class="sub">Periksa pesanan Anda, scan QRIS, lalu unggah bukti pembayaran. Kasir akan memverifikasi sebelum pesanan diproses.</p>

                <div class="visitor-line"><strong>Pesanan untuk</strong><span id="payment-customer"></span></div>
                <div id="payment-items" class="st-cadef8a4"></div>

                <div class="cart-summary st-2d94f11d">
                    <div class="summary-row"><span>Subtotal</span><span id="payment-subtotal">-</span></div>
                    <div class="summary-row"><span>PPN</span><span id="payment-tax">-</span></div>
                    <div class="summary-row total-row"><span>Total Bayar</span><span id="payment-total">-</span></div>
                </div>

                <div class="st-86de7ac6">
                    <label class="st-70ad75da">Bukti Pembayaran (wajib)</label>
                    <div class="dropzone" id="proof-dropzone" role="button" tabindex="0">
                        <input type="file" id="proof-input" accept="image/jpeg,image/png,image/webp" hidden>
                        <div id="proof-hint">Klik atau seret foto/screenshot bukti QRIS ke sini.<br><span class="muted">JPG, PNG, atau WEBP. Maksimal 2 MB.</span></div>
                        <img id="proof-preview" class="proof-preview st-6b99de8b" alt="Pratinjau bukti pembayaran">
                    </div>
                </div>

                <div class="field st-d6f2af6e">
                    <label for="payment-note">Catatan (opsional)</label>
                    <input class="input" id="payment-note" maxlength="200" placeholder="Contoh: es sedikit, tanpa gula">
                </div>

                <div class="st-f178c8d9">
                    <button class="btn btn-secondary" id="visitor-back-data">&larr; Kembali ke Data Pemesan</button>
                    <button class="btn btn-primary" id="visitor-submit">Kirim Pesanan &amp; Bukti</button>
                </div>
            </div>

            <div class="panel visitor-card visitor-cart">
                <div class="qris-box">
                    <div class="st-a848666e">Scan QRIS Starbas Coffee</div>
                    <img id="qris-image" class="qris-image" src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=STARBAS-COFFEE-QRIS-PEMBAYARAN&margin=0" alt="QRIS Starbas Coffee" loading="eager" decoding="async">
                <div id="qris-fallback" class="qris-fallback">QR tidak bisa dimuat. Coba refresh halaman atau gunakan koneksi internet lain.</div>
                    <p class="muted st-82460327">Bayar sesuai total <strong id="qris-total-hint">-</strong>, lalu unggah foto/screenshot bukti pembayaran.</p>
                </div>
                <div class="pill-note st-d6f2af6e">Pesanan baru diproses setelah kasir memverifikasi bukti QRIS.</div>
            </div>
        </div>
    </section>

    <!-- STEP 4: SUKSES / STATUS -->
    <section id="visitor-step-success" class="st-6b99de8b">
        <div class="panel visitor-card">
            <div class="success-box st-121faeac">
                <div class="st-91a87015">
                    <div class="success-icon"><i class="fa-solid fa-mug-hot"></i></div>
                    <h2 class="st-4e420aff">Pesanan Terkirim!</h2>
                    <p class="sub st-fdf33f23">Kode pesanan Anda</p>
                    <div class="order-code" id="success-code">-</div>
                    <p class="muted st-d2c171b1" id="success-message">Menunggu verifikasi pembayaran oleh kasir.</p>
                </div>

                <div class="status-tracker" id="status-tracker" aria-label="Status pesanan">
                    <div class="status-step" data-status-step="pending_verification">
                        <div class="status-dot"><i class="fa-solid fa-clock"></i></div>
                        <div class="status-label">Verifikasi</div>
                    </div>
                    <div class="status-line"></div>
                    <div class="status-step" data-status-step="processing">
                        <div class="status-dot"><i class="fa-solid fa-mug-saucer"></i></div>
                        <div class="status-label">Sedang Diproses</div>
                    </div>
                    <div class="status-line"></div>
                    <div class="status-step" data-status-step="completed">
                        <div class="status-dot"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="status-label">Selesai</div>
                    </div>
                </div>

                <div class="order-status-detail" id="order-status-detail">
                    <div class="proof-meta st-86de7ac6">
                        <div class="proof-meta-row"><span class="muted">Nama</span><strong id="status-name">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">No. Telepon</span><strong id="status-phone">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">Metode Bayar</span><strong id="status-method">-</strong></div>
                        <div class="proof-meta-row"><span class="muted">Total</span><strong id="status-total">-</strong></div>
                    </div>
                    <div class="proof-items-block st-d6f2af6e">
                        <div class="muted st-3d2a6da0">Pesanan Anda</div>
                        <div id="status-items" class="proof-items"></div>
                    </div>
                    <div id="status-note-wrap" class="proof-note st-3ac041e7">
                        <div class="muted st-dac38362">Catatan</div>
                        <div id="status-note"></div>
                    </div>
                </div>

                <div class="st-965f5014">
                    <button class="btn btn-primary" id="visitor-new-order">Pesan Lagi</button>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
window.STARBAS_VISITOR = {
    bootstrapUrl: @json(route('visitor.bootstrap')),
    orderUrl: @json(route('visitor.orders')),
    statusUrl: @json(route('visitor.orders.status')),
};
</script>
<script src="{{ asset('js/visitor.js') }}?v={{ file_exists(public_path('js/visitor.js')) ? filemtime(public_path('js/visitor.js')) : time() }}"></script>
@endpush
