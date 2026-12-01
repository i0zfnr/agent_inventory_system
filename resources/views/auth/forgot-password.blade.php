@extends('layouts.guest')

@section('content')
<section class="glass page-card">
    <div class="page-header"><div><h1 class="page-title">Forgot password?</h1><p class="page-subtitle">Enter your account email and we will send reset instructions if it is registered.</p></div></div>
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}">@csrf
        <label class="form-label" for="email">Email address</label><input class="form-control mb-3" id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required autofocus>
        <button class="btn btn-primary w-100" type="submit">Send reset link</button>
    </form>
    <a class="btn btn-link mt-2 px-0" href="{{ route('login') }}">Back to sign in</a>
</section>
@endsection
