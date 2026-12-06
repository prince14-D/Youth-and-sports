@extends('layouts.app')
@section('title', 'System Settings')
@section('page-title', 'System Settings')
@section('breadcrumb', 'HRMS › System Settings')

@section('content')
<div class="animate-in" style="max-width: 1080px; margin: 0 auto;">
    <div class="page-header mb-4">
        <div>
            <h1>System Configuration &amp; SMTP Email Settings</h1>
            <p>Manage Ministry operational rules, configure Hostinger SMTP email delivery, and test live email sending.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        <!-- Left Column: Hostinger SMTP Configuration + Operational Rules -->
        <div class="col-12 col-lg-7">
            <!-- Hostinger SMTP Configuration & Test -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-navy fw-bold"><i class="bi bi-envelope-check me-2 text-success"></i>Hostinger SMTP Email Configuration</h5>
                    <span class="badge {{ $mailConfig['mailer'] === 'smtp' ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">Driver: {{ $mailConfig['mailer'] }}</span>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('settings.mail.update') }}" method="POST" class="mb-4 pb-4 border-bottom">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">SMTP Host <span class="text-danger">*</span></label>
                                <input type="text" name="mail_host" class="form-control form-control-sm" value="{{ old('mail_host', $mailConfig['host']) }}" placeholder="smtp.hostinger.com" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-navy">Port <span class="text-danger">*</span></label>
                                <select name="mail_port" class="form-select form-select-sm" required>
                                    <option value="465" {{ (string)old('mail_port', $mailConfig['port']) === '465' ? 'selected' : '' }}>465 (SSL)</option>
                                    <option value="587" {{ (string)old('mail_port', $mailConfig['port']) === '587' ? 'selected' : '' }}>587 (TLS)</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-navy">Encryption</label>
                                <select name="mail_scheme" class="form-select form-select-sm">
                                    <option value="smtps" {{ old('mail_scheme', $mailConfig['scheme']) === 'smtps' ? 'selected' : '' }}>SSL (smtps)</option>
                                    <option value="null" {{ in_array(old('mail_scheme', $mailConfig['scheme']), ['', 'null', 'smtp'], true) ? 'selected' : '' }}>STARTTLS (auto)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">SMTP Email Username <span class="text-danger">*</span></label>
                                <input type="email" name="mail_username" class="form-control form-control-sm" value="{{ old('mail_username', $mailConfig['username']) }}" placeholder="noreply@tecliberia.com" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">SMTP Email Password</label>
                                <input type="password" name="mail_password" class="form-control form-control-sm" placeholder="{{ $mailConfig['has_password'] ? '•••••••• (leave blank to keep current)' : 'Enter Hostinger mailbox password' }}">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">From Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="mail_from_address" class="form-control form-control-sm" value="{{ old('mail_from_address', $mailConfig['from_address']) }}" placeholder="noreply@tecliberia.com" required>
                                <div class="form-text" style="font-size:11px;">On Hostinger, this must match SMTP Username.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">Sender Display Name <span class="text-danger">*</span></label>
                                <input type="text" name="mail_from_name" class="form-control form-control-sm" value="{{ old('mail_from_name', $mailConfig['from_name']) }}" required>
                            </div>
                        </div>
                        <div class="text-end mt-3">
                            <button type="submit" class="btn btn-navy btn-sm px-4">
                                <i class="bi bi-save me-1"></i>Save SMTP Settings
                            </button>
                        </div>
                    </form>

                    <!-- Live SMTP Delivery Test -->
                    <form action="{{ route('settings.test-email') }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-sm-8">
                            <label class="form-label small fw-bold text-navy">Send Live SMTP Test Email</label>
                            <input type="email" name="test_email" class="form-control form-control-sm" value="{{ auth()->user()?->email }}" placeholder="recipient@gmail.com" required>
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                                <i class="bi bi-send-check me-1"></i>Test Delivery
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Operational Rules Form -->
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="card-title mb-0 text-navy fw-bold"><i class="bi bi-sliders me-2 text-primary"></i>Operational Rules &amp; Work Hours</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('settings.update') }}" method="POST">
                        @csrf
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label font-weight-600 text-navy" style="font-size: 13px;">Official Workday Start Time</label>
                                <input type="time" name="work_start_time" class="form-control" value="{{ $settings['work_start_time'] }}" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label font-weight-600 text-navy" style="font-size: 13px;">Official Workday End Time</label>
                                <input type="time" name="work_end_time" class="form-control" value="{{ $settings['work_end_time'] }}" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label font-weight-600 text-navy" style="font-size: 13px;">Daily Standard Hours</label>
                                <input type="number" step="0.5" name="standard_hours" class="form-control" value="{{ $settings['standard_hours'] }}" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label font-weight-600 text-navy" style="font-size: 13px;">Statutory Retirement Age (Years)</label>
                                <input type="number" name="retirement_age" class="form-control" value="{{ $settings['retirement_age'] }}" required>
                                <div class="form-text" style="font-size: 11.5px;">Official Republic of Liberia civil service retirement threshold</div>
                            </div>
                        </div>

                        <div class="border-top pt-3 text-end">
                            <button type="submit" class="btn btn-navy px-4 rounded-pill">
                                <i class="bi bi-check2-circle me-1"></i>Save Configuration Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Quick System Status Sidebar -->
        <div class="col-12 col-lg-5">
            <!-- Security: Email 2FA & AES-256-GCM File Encryption Vault -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-navy fw-bold"><i class="bi bi-shield-lock-fill me-2 text-danger"></i>Security &amp; File Encryption</h5>
                    <span class="badge {{ $securityConfig['email_2fa_enabled'] && $securityConfig['file_encryption_enabled'] ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ $securityConfig['vault']['cipher'] }}
                    </span>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('settings.security.update') }}" method="POST" class="mb-3 pb-3 border-bottom">
                        @csrf
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="email2faSwitch" name="email_2fa_enabled" value="1" {{ $securityConfig['email_2fa_enabled'] ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-navy" for="email2faSwitch" style="font-size:13px;">
                                Require 6-Digit Email 2FA on Every Login
                            </label>
                            <div class="form-text" style="font-size:11px;">Sends a single-use 6-digit approval code to the user's email every time they sign in.</div>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="fileEncSwitch" name="file_encryption_enabled" value="1" {{ $securityConfig['file_encryption_enabled'] ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-navy" for="fileEncSwitch" style="font-size:13px;">
                                Encrypt All Uploaded Files (AES-256-GCM)
                            </label>
                            <div class="form-text" style="font-size:11px;">Encrypts documents, resumes, vouchers &amp; photos at rest in private storage outside the webroot.</div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold text-navy">Code Expiry (mins)</label>
                                <input type="number" name="otp_ttl_minutes" min="3" max="30" class="form-control form-control-sm" value="{{ $securityConfig['otp_ttl_minutes'] }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-navy">Max Wrong Attempts</label>
                                <input type="number" name="otp_max_attempts" min="3" max="10" class="form-control form-control-sm" value="{{ $securityConfig['otp_max_attempts'] }}" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-navy btn-sm w-100">
                            <i class="bi bi-shield-check me-1"></i>Save Security Policy
                        </button>
                    </form>

                    <div class="bg-light rounded-3 p-3 border small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Encrypted Vault Files:</span>
                            <strong class="text-success">{{ $securityConfig['vault']['encrypted_count'] }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Legacy Unencrypted Files:</span>
                            <strong class="{{ $securityConfig['vault']['legacy_count'] > 0 ? 'text-danger' : 'text-success' }}">{{ $securityConfig['vault']['legacy_count'] }}</strong>
                        </div>
                        @if($securityConfig['vault']['legacy_count'] > 0)
                            <form action="{{ route('settings.security.encrypt-existing') }}" method="POST" class="mt-2">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm w-100 fw-semibold">
                                    <i class="bi bi-lock-fill me-1"></i>Encrypt All {{ $securityConfig['vault']['legacy_count'] }} Legacy File(s) Now
                                </button>
                            </form>
                        @else
                            <div class="text-success fw-semibold" style="font-size:11.5px;">
                                <i class="bi bi-patch-check-fill me-1"></i>100% of stored uploads are encrypted at rest.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Encrypted System Backups -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-navy fw-bold"><i class="bi bi-cloud-download-fill me-2 text-primary"></i>Encrypted System Backups</h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ count($backups ?? []) }} Archive(s)</span>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-3">
                        Generates a private ZIP backup containing your encrypted SQLite database snapshot, all <code>AES-256-GCM</code> vault documents, and a SHA-256 integrity manifest.
                    </p>
                    <form action="{{ route('settings.backups.create') }}" method="POST" class="mb-3">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                            <i class="bi bi-hdd-stack-fill me-1"></i>Create Encrypted Backup Now
                        </button>
                    </form>

                    @if(!empty($backups))
                        <div class="list-group list-group-flush border rounded-3">
                            @foreach(array_slice($backups, 0, 5) as $bk)
                                <div class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center gap-2 small">
                                    <div class="text-truncate">
                                        <div class="fw-semibold text-navy text-truncate" title="{{ $bk['filename'] }}">{{ $bk['filename'] }}</div>
                                        <small class="text-muted">{{ $bk['created_at'] }} &bull; {{ $bk['size_human'] }}</small>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <a href="{{ route('settings.backups.download', $bk['filename']) }}" class="btn btn-xs btn-outline-navy py-0 px-2" title="Download backup"><i class="bi bi-download"></i></a>
                                        <form action="{{ route('settings.backups.delete', $bk['filename']) }}" method="POST" class="m-0" onsubmit="return confirm('Delete this backup archive?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-2" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center small text-muted py-2">No backups created yet. Click above to generate your first encrypted backup.</div>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="card-title mb-0 text-navy fw-bold"><i class="bi bi-bank me-2 text-warning"></i>Ministry Information</h5>
                </div>
                <div class="card-body p-4" style="font-size: 13px;">
                    <div class="mb-3">
                        <small class="text-muted text-uppercase d-block fw-semibold" style="font-size: 10.5px;">Ministry Title</small>
                        <div class="fw-bold text-navy fs-6">{{ $settings['ministry_name'] }}</div>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted text-uppercase d-block fw-semibold" style="font-size: 10.5px;">Jurisdiction</small>
                        <div class="fw-bold text-navy">{{ $settings['republic_label'] }}</div>
                    </div>
                    <div class="mb-0">
                        <small class="text-muted text-uppercase d-block fw-semibold" style="font-size: 10.5px;">Dual Payroll Currencies</small>
                        <div class="d-flex flex-wrap gap-2 mt-1">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">LRD (Liberian Dollar)</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">USD (US Dollar)</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="card-title mb-0 text-navy fw-bold"><i class="bi bi-shield-check me-2 text-success"></i>Hostinger SMTP Settings Reference</h5>
                </div>
                <div class="card-body p-4 small">
                    <ul class="ps-3 text-muted mb-3">
                        <li><strong>SMTP Host:</strong> <code>smtp.hostinger.com</code></li>
                        <li><strong>Port &amp; Security:</strong> <code>465</code> (SSL / <code>smtps</code>) or <code>587</code> (STARTTLS)</li>
                        <li><strong>Username &amp; From:</strong> Must match a mailbox created in Hostinger hPanel › Emails (e.g. <code>noreply@tecliberia.com</code>)</li>
                    </ul>
                    <div class="alert alert-info py-2 mb-0" style="font-size:11.5px;">
                        <i class="bi bi-info-circle me-1"></i>All system emails (Payslips, Welcome Logins, HR Broadcasts, Password Resets, and Contract Alerts) use this SMTP configuration automatically.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
