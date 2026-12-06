@extends('layouts.auth')

@section('title', 'Tetapkan Kata Laluan Baharu')

@section('content')
    <h1 style="font-size:var(--text-lg);margin-bottom:4px">Tetapkan kata laluan baharu</h1>
    <p class="text-sm text-muted mb-5">Pilih kata laluan baharu untuk akaun anda.</p>

    <form id="resetForm" novalidate>
        <div class="field" id="emailField">
            <label class="label" for="email">E-mel</label>
            <input class="input" type="email" id="email" name="email" autocomplete="email" value="{{ $email }}" required>
            <div class="field-error" hidden></div>
        </div>

        <div class="field" id="passwordField">
            <label class="label" for="password">Kata Laluan Baharu</label>
            <input class="input" type="password" id="password" name="password" autocomplete="new-password" minlength="10" required>
            <div class="field-hint">Minimum 10 aksara, termasuk huruf dan nombor.</div>
            <div class="field-error" hidden></div>
        </div>

        <div class="field" id="confirmField">
            <label class="label" for="password_confirmation">Sahkan Kata Laluan</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="10" required>
            <div class="field-error" hidden></div>
        </div>

        <div id="formError" class="alert alert-danger" hidden></div>

        <button class="btn btn-primary btn-block" type="submit" id="submitBtn">Simpan kata laluan</button>
    </form>

    <p class="text-sm text-muted mt-5" style="text-align:center">
        <a href="/forgot-password">Minta pautan baharu</a> · <a href="/login">Log masuk</a>
    </p>
@endsection

@push('scripts')
<script>
document.getElementById('resetForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const btn = document.getElementById('submitBtn');
    const errBox = document.getElementById('formError');
    errBox.hidden = true;

    const payload = {
        email: document.getElementById('email').value.trim(),
        token: @json($token),
        password: document.getElementById('password').value,
        password_confirmation: document.getElementById('password_confirmation').value,
    };

    try {
        await App.withLoading(btn, () => App.api.post('/api/v1/auth/reset-password', payload));
        App.toast('Kata laluan berjaya ditukar', 'success', 1500);
        setTimeout(() => location.href = '/login', 500);
    } catch (err) {
        const msg = err.data?.errors
            ? Object.values(err.data.errors).flat()[0]
            : err.message;
        errBox.textContent = msg;
        errBox.hidden = false;
        btn.disabled = false;
    }
});
</script>
@endpush
