<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Email Two-Factor Authentication (6-Digit Login Verification)
    |--------------------------------------------------------------------------
    | When enabled, every user login sends a single-use 6-digit approval code
    | to the user's registered email address before granting session access.
    */
    'email_2fa_enabled' => filter_var(env('EMAIL_2FA_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'otp_ttl_minutes' => (int) env('EMAIL_2FA_TTL_MINUTES', 10),
    'otp_max_attempts' => (int) env('EMAIL_2FA_MAX_ATTEMPTS', 5),
    'otp_resend_cooldown_seconds' => (int) env('EMAIL_2FA_RESEND_COOLDOWN', 60),

    /*
    |--------------------------------------------------------------------------
    | Uploaded File Encryption Vault (AES-256-GCM)
    |--------------------------------------------------------------------------
    | All uploaded documents, photos, resumes, and attachments are encrypted
    | at rest using AES-256-GCM and stored outside the webroot in private
    | storage so raw files cannot be read or accessed directly.
    */
    'file_encryption_enabled' => filter_var(env('FILE_ENCRYPTION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'file_encryption_key' => env('FILE_ENCRYPTION_KEY', env('APP_KEY')),
    'file_vault_disk' => 'local',

    /*
    |--------------------------------------------------------------------------
    | Password Rotation Policy (90-Day Expiry + Force Change on First Login)
    |--------------------------------------------------------------------------
    */
    'enforce_password_expiry' => filter_var(env('PASSWORD_EXPIRY_ENFORCED', true), FILTER_VALIDATE_BOOLEAN),
    'password_expiry_days' => (int) env('PASSWORD_EXPIRY_DAYS', 90),
];
