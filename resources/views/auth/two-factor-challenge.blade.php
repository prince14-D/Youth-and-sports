<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Verification | MYS HRMS</title>
    <meta name="description" content="Two-Factor Email Verification — Ministry of Youth and Sports HRMS, Republic of Liberia">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=DM+Sans:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --navy: #000a60; --accent: #d2143a; --navy-light: #001280;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #000030 0%, #000a60 50%, #001280 100%);
            display: flex; align-items: center; justify-content: center;
            padding: 16px;
            position: relative; overflow: hidden;
        }
        body::before, body::after {
            content: ''; position: absolute; border-radius: 50%;
            background: rgba(201,168,76,.06);
        }
        body::before { width: 600px; height: 600px; top: -200px; right: -200px; }
        body::after  { width: 400px; height: 400px; bottom: -150px; left: -150px; }

        .auth-card {
            background: rgba(255,255,255,.98);
            border-radius: 20px;
            width: 100%; max-width: 460px;
            padding: 36px 34px;
            box-shadow: 0 25px 60px rgba(0,0,0,.35), 0 0 0 1px rgba(255,255,255,.1);
            position: relative; z-index: 2;
            animation: slideUp .35s ease forwards;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .flag-stripe {
            display: flex; gap: 4px; justify-content: center; margin-bottom: 20px;
        }
        .flag-stripe span { height: 4px; border-radius: 2px; flex: 1; }

        .shield-badge {
            width: 64px; height: 64px; border-radius: 18px;
            background: linear-gradient(135deg, #eef2ff, #dbeafe);
            color: var(--navy);
            display: flex; align-items: center; justify-content: center;
            font-size: 30px; margin: 0 auto 16px;
            border: 1.5px solid #c7d2fe;
        }
        .auth-title {
            font-family: 'DM Sans', sans-serif;
            font-size: 21px; font-weight: 700; color: var(--navy);
            text-align: center; margin-bottom: 6px;
        }
        .auth-subtitle {
            font-size: 13px; color: #4b5563; text-align: center;
            margin-bottom: 22px; line-height: 1.5;
        }
        .otp-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
            width: 100%;
            max-width: 100%;
            margin-bottom: 20px;
        }
        .otp-digit {
            width: 100%;
            min-width: 0;
            max-width: 100%;
            height: 56px;
            padding: 0;
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            color: var(--navy);
            border: 2px solid #d1d5db;
            border-radius: 12px;
            background: #f9fafb;
            transition: all .18s ease;
        }
        .otp-digit:focus {
            border-color: var(--navy); background: #fff;
            box-shadow: 0 0 0 3px rgba(0,10,96,.12);
            outline: none;
        }
        .otp-digit.is-invalid { border-color: #dc2626; background: #fef2f2; }

        .btn-verify {
            background: linear-gradient(135deg, var(--navy), var(--navy-light));
            color: #fff; border: none; border-radius: 10px;
            font-weight: 600; font-size: 14px; padding: 12px;
            width: 100%; transition: all .2s;
            box-shadow: 0 4px 14px rgba(15,31,61,.35);
        }
        .btn-verify:hover { box-shadow: 0 6px 20px rgba(15,31,61,.45); transform: translateY(-1px); color: #fff; }
        .btn-verify:disabled { opacity: .65; transform: none; }

        .auth-footer {
            text-align: center; margin-top: 20px;
            font-size: 11.5px; color: #9ca3af;
        }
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

        <div class="shield-badge">
            <i class="bi bi-shield-lock-fill"></i>
        </div>

        <h1 class="auth-title">Two-Factor Login Approval</h1>
        <p class="auth-subtitle">
            We sent a 6-digit security verification code to<br>
            <strong class="text-dark">{{ $maskedEmail }}</strong>.<br>
            <span class="text-muted" style="font-size:12px;">Enter the code below to approve your sign-in (expires in {{ $ttlMinutes }} mins).</span>
        </p>

        @if(session('status'))
            <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3" style="border-radius:10px;font-size:12.5px;">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3" style="border-radius:10px;font-size:12.5px;">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($deliveryWarning)
            <div class="alert alert-warning d-flex align-items-start gap-2 py-2 px-3 mb-3" style="border-radius:10px;font-size:12px;">
                <i class="bi bi-info-circle-fill mt-1"></i>
                <span>{{ $deliveryWarning }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3" style="border-radius:10px;font-size:12.5px;">
                <i class="bi bi-x-octagon-fill"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('2fa.verify') }}" id="otpForm">
            @csrf
            <input type="hidden" name="code" id="otpCodeInput" value="{{ old('code') }}">

            <label class="form-label d-block text-center fw-semibold mb-2" style="font-size:12.5px;color:#374151;">
                Enter 6-Digit Verification Code
            </label>

            <div class="otp-grid" id="otpGrid">
                @for($i = 0; $i < 6; $i++)
                    <input
                        type="text"
                        size="1"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="1"
                        autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                        class="otp-digit @error('code') is-invalid @enderror"
                        data-index="{{ $i }}"
                        aria-label="Digit {{ $i + 1 }}"
                        {{ $i === 0 ? 'autofocus' : '' }}
                    >
                @endfor
            </div>

            <button type="submit" class="btn btn-verify" id="verifyBtn">
                <i class="bi bi-shield-check me-2"></i>Verify &amp; Approve Login
            </button>
        </form>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
            <form method="POST" action="{{ route('2fa.resend') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="resendBtn"
                    style="color: var(--navy); font-size: 12.5px;"
                    {{ $secondsRemaining > 0 ? 'disabled' : '' }}>
                    <i class="bi bi-arrow-clockwise me-1"></i>
                    <span id="resendLabel">
                        @if($secondsRemaining > 0)
                            Resend Code ({{ $secondsRemaining }}s)
                        @else
                            Resend 6-Digit Code
                        @endif
                    </span>
                </button>
            </form>

            <form method="POST" action="{{ route('2fa.cancel') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" style="font-size:12.5px;">
                    <i class="bi bi-arrow-left me-1"></i>Back to Login
                </button>
            </form>
        </div>

        <div class="auth-footer">
            <div><i class="bi bi-lock-fill me-1"></i>Protected by MYS HRMS Email 2FA &amp; AES-256 Vault</div>
            <div class="mt-1">© {{ date('Y') }} Ministry of Youth and Sports, Republic of Liberia</div>
        </div>
    </div>

    <script>
        (function () {
            const digits = Array.from(document.querySelectorAll('.otp-digit'));
            const hiddenInput = document.getElementById('otpCodeInput');
            const form = document.getElementById('otpForm');
            const verifyBtn = document.getElementById('verifyBtn');

            function syncCode() {
                hiddenInput.value = digits.map(d => d.value).join('');
            }

            digits.forEach((input, idx) => {
                input.addEventListener('input', (e) => {
                    const clean = e.target.value.replace(/\D/g, '');
                    if (clean.length > 1) {
                        clean.slice(0, 6).split('').forEach((ch, i) => {
                            if (digits[i]) digits[i].value = ch;
                        });
                        syncCode();
                        digits[Math.min(clean.length, 5)].focus();
                        return;
                    }
                    e.target.value = clean;
                    syncCode();
                    if (clean && idx < digits.length - 1) {
                        digits[idx + 1].focus();
                    }
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !input.value && idx > 0) {
                        digits[idx - 1].focus();
                        digits[idx - 1].value = '';
                        syncCode();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        digits[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < digits.length - 1) {
                        digits[idx + 1].focus();
                    }
                });

                input.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                    if (!pasted) return;
                    pasted.split('').forEach((ch, i) => {
                        if (digits[i]) digits[i].value = ch;
                    });
                    syncCode();
                    digits[Math.min(pasted.length, 5)].focus();
                });
            });

            form.addEventListener('submit', (e) => {
                syncCode();
                if (hiddenInput.value.length !== 6) {
                    e.preventDefault();
                    const firstEmpty = digits.find(d => !d.value) || digits[0];
                    firstEmpty.focus();
                    return;
                }
                verifyBtn.disabled = true;
                verifyBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying...';
            });

            // Resend cooldown timer
            let remaining = {{ (int) $secondsRemaining }};
            const resendBtn = document.getElementById('resendBtn');
            const resendLabel = document.getElementById('resendLabel');
            if (remaining > 0 && resendBtn && resendLabel) {
                const timer = setInterval(() => {
                    remaining--;
                    if (remaining <= 0) {
                        clearInterval(timer);
                        resendBtn.disabled = false;
                        resendLabel.textContent = 'Resend 6-Digit Code';
                    } else {
                        resendLabel.textContent = `Resend Code (${remaining}s)`;
                    }
                }, 1000);
            }
        })();
    </script>
</body>
</html>
