@extends('layouts.auth')

@section('title', 'Lupa Kata Laluan')

@section('content')
    <h1 style="font-size:var(--text-lg);margin-bottom:4px">Lupa kata laluan?</h1>
    <p class="text-sm text-muted mb-5">Masukkan e-mel akaun anda. Kami akan hantar pautan untuk menetapkan kata laluan baharu.</p>

    <form id="forgotForm" novalidate>
        <div class="field" id="emailField">
            <label class="label" for="email">E-mel</label>
            <input class="input" type="email" id="email" name="email" autocomplete="email" required>
            <div class="field-error" hidden></div>
        </div>

        <div id="formError" class="alert alert-danger" hidden></div>
        <div id="formOk" class="alert" hidden></div>

        <button class="btn btn-primary btn-block" type="submit" id="submitBtn">Hantar pautan</button>
    </form>

    <p class="text-sm text-muted mt-5" style="text-align:center">
        Ingat kata laluan? <a href="/login">Log masuk</a>
    </p>
@endsection

@push('scripts')
<script>
document.getElementById('forgotForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const btn = document.getElementById('submitBtn');
    const errBox = document.getElementById('formError');
    const okBox = document.getElementById('formOk');
    errBox.hidden = true;
    okBox.hidden = true;

    const email = document.getElementById('email').value.trim();

    try {
        const res = await App.withLoading(btn, () => App.api.post('/api/v1/auth/forgot-password', { email }));
        okBox.textContent = res?.message || 'Jika akaun wujud, pautan tetapan semula telah dihantar.';
        okBox.hidden = false;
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
