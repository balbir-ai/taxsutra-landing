<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login · Taxsutra Landing Pages</title>
    <style>
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: #f5f6fa; display: grid; place-items: center; min-height: 100vh; color: #1f2430; }
        .box { width: min(400px, calc(100% - 32px)); background: #fff; border: 1px solid #e2e6ef; border-radius: 12px; padding: 28px; box-shadow: 0 12px 32px rgba(16,27,72,.08); }
        h1 { margin: 0 0 6px; font-size: 20px; color: #101b48; }
        p { margin: 0 0 20px; font-size: 13px; color: #646b78; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #101b48; }
        input[type="email"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cfd6e4; border-radius: 7px; font-size: 14px; margin-bottom: 14px; }
        .remember { display: flex; align-items: center; gap: 8px; font-size: 13px; margin-bottom: 18px; }
        button { width: 100%; padding: 11px; border: 0; border-radius: 7px; background: #f58220; color: #fff; font-weight: 700; font-size: 14px; cursor: pointer; }
        button:hover { background: #e17212; }
        .err { background: #fee2e2; color: #991b1b; padding: 10px 12px; border-radius: 7px; font-size: 13px; margin-bottom: 14px; }
    </style>
</head>
<body>
    <form class="box" method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <h1>Taxsutra Landing CMS</h1>
        <p>Sign in to manage landing pages and DataCX settings.</p>

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>

        <label class="remember">
            <input type="checkbox" name="remember"> Keep me signed in
        </label>

        <button type="submit">Sign In</button>
    </form>
</body>
</html>
