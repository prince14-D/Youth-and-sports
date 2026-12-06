<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MYS HRMS — Login Verification Code</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f5fa;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f3f5fa;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellspacing="0" cellpadding="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 28px rgba(0,10,96,0.10);border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#000030 0%,#000a60 65%,#001280 100%);padding:26px 32px;text-align:center;">
                            <div style="font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#fcd34d;font-weight:700;margin-bottom:6px;">
                                Republic of Liberia · Security Verification
                            </div>
                            <h1 style="margin:0;font-size:21px;line-height:1.3;color:#ffffff;font-weight:700;">
                                Ministry of Youth and Sports HRMS
                            </h1>
                            <div style="margin-top:6px;font-size:13px;color:#dbeafe;">
                                Two-Factor Login Approval Code
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="height:4px;background:linear-gradient(90deg,#bf0a30 0%,#bf0a30 33%,#ffffff 33%,#ffffff 66%,#003897 66%,#003897 100%);"></td>
                    </tr>

                    <tr>
                        <td style="padding:30px 32px;">
                            <p style="margin:0 0 14px;font-size:15px;color:#111827;">
                                Hello <strong>{{ $user->name }}</strong>,
                            </p>
                            <p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#4b5563;">
                                A sign-in attempt was made to your MYS HRMS account. Enter the 6-digit verification code below on the login screen to approve access:
                            </p>

                            <div style="background:#f8fafc;border:2px dashed #000a60;border-radius:14px;padding:22px 16px;text-align:center;margin:0 0 22px;">
                                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#6b7280;font-weight:700;margin-bottom:8px;">
                                    Your 6-Digit Approval Code
                                </div>
                                <div style="font-size:36px;font-weight:800;letter-spacing:10px;color:#000a60;font-family:'Courier New',Courier,monospace;">
                                    {{ substr($code, 0, 3) }} {{ substr($code, 3, 3) }}
                                </div>
                                <div style="margin-top:10px;font-size:12px;color:#d2143a;font-weight:600;">
                                    Expires in {{ $ttlMinutes }} minutes · Single-use only
                                </div>
                            </div>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:14px 16px;font-size:12.5px;color:#4b5563;line-height:1.6;">
                                        <strong style="color:#111827;display:block;margin-bottom:4px;">Sign-In Details:</strong>
                                        <strong>Account:</strong> {{ $user->email }}<br>
                                        <strong>Date &amp; Time:</strong> {{ $requestedAt }}<br>
                                        <strong>IP Address:</strong> {{ $ipAddress }}<br>
                                        <strong>Device:</strong> {{ \Illuminate\Support\Str::limit($userAgent ?: 'Unknown Browser', 90) }}
                                    </td>
                                </tr>
                            </table>

                            <div style="background:#fef2f2;border-left:4px solid #d2143a;border-radius:6px;padding:12px 14px;font-size:12.5px;color:#991b1b;line-height:1.5;">
                                <strong>Didn't try to sign in?</strong> Never share this code with anyone — not even IT staff. If this login wasn't you, ignore this email and change your password or notify the System Administrator immediately.
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="background:#f9fafb;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;font-size:11.5px;color:#6b7280;">
                            © {{ date('Y') }} Ministry of Youth and Sports, Republic of Liberia · Automated Security Notice
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
