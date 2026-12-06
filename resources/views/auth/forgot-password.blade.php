<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | MYS HRMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=DM+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --navy: #000a60; --accent: #d2143a; --navy-light: #001280; }
        body {
            font-family: 'Inter', sans-serif; min-height: 100vh;
            background: linear-gradient(135deg, #000030 0%, #000a60 50%, #001280 100%);
            display: flex; align-items: center; justify-content: center; padding: 16px;
        }
        .auth-card {
            background: rgba(255,255,255,.98); border-radius: 20px;
            width: 100%; max-width: 440px; padding: 36px 34px;
            box-shadow: 0 25px 60px rgba(0,0,0,.35);
        }
        .flag-stripe { display: flex; gap: 4px; margin-bottom: 20px; }
        .flag-stripe span { height: 4px; border-radius: 2px; flex: 1; }
        .auth-title { font-family: 'DM Sans', sans-serif; font-size: 21px; font-weight: 700; color: var(--navy); text-align: center; }
        .btn-navy {
            background: linear-gradient(135deg, var(--navy), var(--navy-light));
            color: #fff; border: none; border-radius: 10px; font-weight: 600; padding: 11px; width: 100%;
        }
        .btn-navy:hover { color: #fff; opacity: .95; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="flag-stripe">
            <span style="background:#bf0a30;"></span>
            <span style="background:#fff;border:1px solid #e5e7eb;"></span>
            <span style="background:#bf0a30;"></span>
            <span style="background:#fff;border:1px solid #e5e7eb;"></span>
            <span style="background:#003897;"></span>
        </div>

        @if(file_exists(public_path('images/logo.png')))
            <div class="text-center mb-3">
                <img src="{{ asset('images/logo.png') }}" alt="MYS Logo" style="width:68px;height:68px;object-fit:contain;">
            </div>
        @endif

        <h1 class="auth-title mb-1">Reset Your Password</h1>
        <p class="text-center text-muted small mb-4">
            Ministry of Youth and Sports HRMS — Republic of Liberia<br>
            Enter your registered email to receive a secure password reset link.
        </p>

        @if(session('status'))
            <div class="alert alert-success small d-flex align-items-center gap-2 py-2" style="border-radius:10px;">
                <i class="bi bi-check-circle-fill"></i><span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger small d-flex align-items-center gap-2 py-2" style="border-radius:10px;">
                <i class="bi bi-exclamation-triangle-fill"></i><span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold text-dark">Registered Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@mys.gov.lr" required autofocus>
            </div>
            <button type="submit" class="btn btn-navy">
                <i class="bi bi-envelope-arrow-up me-2"></i>Send Secure Reset Link
            </button>
        </form>

        <div class="text-center mt-3 pt-3 border-top">
            <a href="{{ route('login') }}" class="text-decoration-none small fw-semibold" style="color:var(--navy);">
                <i class="bi bi-arrow-left me-1"></i>Back to Sign In
            </a>
        </div>
    </div>
</body>
</html>
