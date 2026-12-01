@extends('layouts.guest')

@section('content')
<section class="glass page-card">
    <div class="page-header"><div><h1 class="page-title">Reset password</h1><p class="page-subtitle">Choose a new password for your AIS account.</p></div></div>
    <form method="POST" action="{{ route('password.update') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="form-label" for="email">Email address</label><input class="form-control mb-3" id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $email) }}" required>
        <label class="form-label" for="password">New password</label><input class="form-control mb-3" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        <label class="form-label" for="password_confirmation">Confirm new password</label><input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
        <button class="btn btn-primary w-100" type="submit">Reset password</button>
    </form>
</section>
@endsection
