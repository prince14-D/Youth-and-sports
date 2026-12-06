<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password | MYS HRMS</title>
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
            width: 100%; max-width: 450px; padding: 36px 34px;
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
                <img src="{{ asset('images/logo.png') }}" alt="MYS Logo" style="width:64px;height:64px;object-fit:contain;">
            </div>
        @endif

        <h1 class="auth-title mb-1">Set a New Password</h1>
        <p class="text-center text-muted small mb-4">
            Use at least 12 characters with uppercase, lowercase, numbers, and symbols.
        </p>

        @if($errors->any())
            <div class="alert alert-danger small d-flex align-items-center gap-2 py-2" style="border-radius:10px;">
                <i class="bi bi-exclamation-triangle-fill"></i><span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">New Password</label>
                <input type="password" name="password" class="form-control" required minlength="12" placeholder="Minimum 12 characters">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Confirm New Password</label>
                <input type="password" name="password_confirmation" class="form-control" required minlength="12">
            </div>
            <button type="submit" class="btn btn-navy">
                <i class="bi bi-shield-check me-2"></i>Update Password
            </button>
        </form>
    </div>
</body>
</html>
