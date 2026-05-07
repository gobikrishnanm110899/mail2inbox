<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:#eff6ff;color:#0f172a;font-family:Arial,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:linear-gradient(180deg,#f8fbff 0%,#eff6ff 100%);padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;background:#ffffff;border-radius:24px;padding:32px;border:1px solid #dbeafe;box-shadow:0 20px 60px rgba(37,99,235,0.14);">
                    <tr>
                        <td>
                            <p style="margin:0 0 12px;font-size:12px;letter-spacing:0.28em;text-transform:uppercase;color:#2563eb;">{{ config('app.name') }}</p>
                            <h1 style="margin:0 0 16px;font-size:24px;line-height:1.3;color:#0f172a;">{{ $subject ?? 'Campaign Update' }}</h1>
                            <div style="font-size:15px;line-height:1.8;color:#334155;">
                                {!! $body !!}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
