@extends('layouts.app')

@section('title', 'Masuk Staf - Starbas Coffee')

@section('content')
<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="brand-mark">S</div>
            <div>
                <div class="brand-name">Starbas</div>
                <div class="brand-sub">Coffee POS</div>
            </div>
        </div>

        <h1 class="auth-title">Masuk Staf</h1>
        <p class="auth-sub">Satu pintu untuk Owner dan Kasir. Pilih peran lalu masukkan PIN.</p>

        <div class="role-toggle" role="tablist" aria-label="Pilih peran">
            <button type="button" class="role-btn active" data-role="owner">Owner</button>
            <button type="button" class="role-btn" data-role="kasir">Kasir</button>
        </div>

        <form id="login-form" autocomplete="off" novalidate>
            <input type="password" id="login-pin" class="input pin-input" inputmode="numeric"
                   pattern="[0-9]*" maxlength="6" placeholder="••••••" aria-label="PIN" autofocus>
            <div class="auth-error" id="login-error" role="alert"></div>
            <button type="submit" class="btn btn-primary btn-block st-fe7b4979" id="login-submit">Masuk</button>
        </form>

        <p class="auth-hint">
            @if (app()->environment(['local', 'testing']))
                Demo PIN &mdash; Owner: <strong>123456</strong> &middot; Kasir: <strong>000000</strong><br>
            @else
                Gunakan PIN yang diberikan owner. Jangan bagikan PIN.<br>
            @endif
            <a href="{{ route('visitor') }}" class="st-748d7238">Buka menu pengunjung &rarr;</a>
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(() => {
    const form = document.getElementById('login-form');
    const pin = document.getElementById('login-pin');
    const error = document.getElementById('login-error');
    const submit = document.getElementById('login-submit');
    const roleButtons = document.querySelectorAll('.role-btn');
    let role = 'owner';

    roleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            role = button.dataset.role;
            roleButtons.forEach((item) => item.classList.toggle('active', item === button));
            pin.focus();
        });
    });

    pin.addEventListener('input', () => {
        pin.value = pin.value.replace(/\D+/g, '').slice(0, 6);
        error.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.textContent = '';

        if (pin.value.length < 4) {
            error.textContent = 'PIN minimal 4 digit.';
            return;
        }

        submit.disabled = true;
        submit.textContent = 'Memproses...';

        try {
            const response = await fetch('{{ route('login.attempt') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ role, pin: pin.value }),
            });

            const data = await response.json();

            if (!response.ok) {
                const message = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data.message || 'Gagal masuk. Coba lagi.');
                error.textContent = message;
                pin.value = '';
                pin.focus();
                return;
            }

            window.location.href = data.redirect || '{{ route('staff') }}';
        } catch (exception) {
            error.textContent = 'Tidak dapat terhubung ke server. Periksa koneksi Anda.';
        } finally {
            submit.disabled = false;
            submit.textContent = 'Masuk';
        }
    });
})();
</script>
@endpush
