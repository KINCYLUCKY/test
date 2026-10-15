<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | TechStore</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>

<div class="login-wrap">
    <div class="login-card">

        <a href="{{ route('home') }}" class="admin-brand" style="justify-content:center;">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tech<strong>Store</strong></span>
        </a>

        <h1>Admin Login</h1>
        <p class="sub">Sign in to manage products, orders and messages.</p>

        @if ($errors->has('login'))
            <div class="alert alert-error">{{ $errors->first('login') }}</div>
        @endif

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <form action="{{ route('admin.login.store') }}" method="post" data-validate novalidate>
            @csrf

            <div class="form-group" style="margin-bottom:16px;">
                <label for="login">Username or Email</label>
                <input class="form-control" type="text" id="login" name="login"
                       value="{{ old('login') }}" placeholder="admin" required autofocus>
                @error('login')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="••••••••" required>
                @error('password')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group" style="margin-bottom:22px;">
                <label style="display:flex;gap:8px;align-items:center;font-weight:400;color:var(--ink-soft);">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    Remember me on this device
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
        </form>

        <p class="small muted" style="text-align:center;margin-top:18px;">
            <a href="{{ route('home') }}">&larr; Back to store</a>
        </p>

    </div>
</div>

<script src="{{ asset('js/script.js') }}"></script>
</body>
</html>
