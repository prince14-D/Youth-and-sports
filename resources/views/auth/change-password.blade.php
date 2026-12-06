<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Password | MYS HRMS</title>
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
            width: 100%; max-width: 470px; padding: 36px 34px;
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

        <div class="text-center mb-3">
            <div class="d-inline-flex align-items-center justify-content-center rounded-4 bg-primary-subtle text-primary border border-primary-subtle" style="width:58px;height:58px;font-size:26px;">
                <i class="bi bi-key-fill"></i>
            </div>
        </div>

        <h1 class="auth-title mb-1">
            {{ $isExpired ? '90-Day Password Rotation Required' : ($isForced ? 'First-Login Password Update' : 'Change Account Password') }}
        </h1>
        <p class="text-center text-muted small mb-3">
            Signed in as <strong>{{ $user->name }}</strong> ({{ $user->email }})<br>
            @if(!$isForced && $daysRemaining > 0)
                <span class="text-success fw-semibold">Next scheduled password rotation in {{ $daysRemaining }} day(s).</span>
            @endif
        </p>

        @if(session('warning'))
            <div class="alert alert-warning small py-2 d-flex align-items-start gap-2" style="border-radius:10px;">
                <i class="bi bi-shield-exclamation mt-1"></i><span>{{ session('warning') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger small py-2 d-flex align-items-start gap-2" style="border-radius:10px;">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i><span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold">Current Password <span class="text-danger">*</span></label>
                <input type="password" name="current_password" class="form-control" required autofocus autocomplete="current-password">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">New Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="10" autocomplete="new-password" placeholder="Min 10 chars, upper, lower, number & symbol">
                <div class="form-text" style="font-size:11px;">Must include uppercase, lowercase, number, and symbol (valid for {{ $expiryDays }} days).</div>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                <input type="password" name="password_confirmation" class="form-control" required minlength="10" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-navy">
                <i class="bi bi-shield-check me-2"></i>Save New Password
            </button>
        </form>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top small">
            @if(!$isForced)
                <a href="{{ route('dashboard') }}" class="text-decoration-none fw-semibold" style="color:var(--navy);">
                    <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
                </a>
            @else
                <span class="text-muted"><i class="bi bi-lock-fill me-1"></i>Required by MYS Security Policy</span>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0 text-danger text-decoration-none fw-semibold">Sign Out</button>
            </form>
        </div>
    </div>
</body>
</html>
