<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Dry Munch</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: radial-gradient(circle at top right, #EEF4EC 0%, #F6F5F0 55%, #EFE9DC 100%);
            color: #181C17;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .box {
            width: 100%;
            max-width: 430px;
            background: #FFFFFF;
            border: 1px solid #E5E0D5;
            border-radius: 24px;
            padding: 34px 30px;
            box-shadow: 0 18px 42px rgba(18, 41, 17, 0.08);
        }
        .badge {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #122911;
            color: #F5A623;
            font-family: "Playfair Display", Georgia, serif;
            font-weight: 700;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
        }
        .eyebrow {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #8B5E2B;
            text-align: center;
        }
        h1 {
            font-family: "Playfair Display", Georgia, serif;
            font-size: 27px;
            font-weight: 700;
            color: #122911;
            text-align: center;
            margin: 6px 0;
        }
        .sub {
            font-size: 13px;
            color: #646B61;
            text-align: center;
            margin-bottom: 22px;
        }
        .alert {
            padding: 11px 13px;
            border-radius: 11px;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 14px;
        }
        .alert-error { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
        .alert-success { background: #EAF4EA; color: #16401B; border: 1px solid #BFE0C1; }
        .field { margin-bottom: 15px; }
        label { display: block; font-size: 12px; font-weight: 700; color: #122911; margin-bottom: 6px; }
        input[type="email"], input[type="password"] {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border-radius: 11px;
            border: 1px solid #D1C9B9;
            background: #FAF9F5;
            font-size: 13.5px;
            font-family: inherit;
        }
        input:focus { outline: none; border-color: #122911; background: #FFF; box-shadow: 0 0 0 3px rgba(18,41,17,0.08); }
        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #5C635A;
            margin-bottom: 18px;
            cursor: pointer;
        }
        button {
            width: 100%;
            height: 45px;
            border-radius: 12px;
            border: none;
            background: #122911;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.15s;
        }
        button:hover { background: #1C3D1A; }
        .back {
            margin-top: 18px;
            text-align: center;
            font-size: 12.5px;
            color: #646B61;
        }
        .back a { color: #122911; font-weight: 700; text-decoration: underline; }
    </style>
</head>
<body>
<div class="box">
    <div class="badge">DM</div>
    <div class="eyebrow">Dry Munch Operations</div>
    <h1>Admin Panel Sign In</h1>
    <p class="sub">Sign in with your administrator or assigned staff account.</p>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <div class="field">
            <label for="email">Staff / Admin Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@drymunch.com" required autofocus>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Enter your password" required>
        </div>

        <label class="remember">
            <input type="checkbox" name="remember" checked>
            <span>Keep me signed in</span>
        </label>

        <button type="submit">Sign In to Admin Studio →</button>
    </form>

    <div class="back">
        <a href="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}">← Back to Dry Munch Storefront</a>
    </div>
</div>
</body>
</html>
