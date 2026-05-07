<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Sender Email</title>
</head>
<body style="margin:0;padding:0;background:#eff6ff;color:#0f172a;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eff6ff;padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;background:#ffffff;border-radius:24px;border:1px solid #dbeafe;box-shadow:0 20px 60px rgba(37,99,235,0.14);">
                    {{-- Header accent bar --}}
                    <tr>
                        <td style="padding:0;">
                            <div style="height:6px;background:#2563eb;border-radius:24px 24px 0 0;"></div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 36px 0 36px;">
                            <p style="margin:0 0 8px;font-size:11px;letter-spacing:0.3em;text-transform:uppercase;font-weight:700;color:#2563eb;">{{ config('app.name') }}</p>
                            <h1 style="margin:0 0 24px;font-size:26px;line-height:1.3;font-weight:800;color:#0f172a;">Verify Your Sender Email</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 36px;">
                            <p style="margin:0 0 16px;font-size:15px;line-height:1.8;color:#334155;">
                                You are receiving this email because the sender address
                            </p>
                            {{-- Email badge --}}
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 16px;">
                                <tr>
                                    <td style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:10px 18px;">
                                        <span style="font-size:15px;font-weight:700;color:#1e40af;">{{ $fromEmail->from_address }}</span>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 8px;font-size:15px;line-height:1.8;color:#334155;">
                                was registered under the brand <strong style="color:#0f172a;">{{ $brandName }}</strong>.
                            </p>
                            <p style="margin:0 0 32px;font-size:15px;line-height:1.8;color:#334155;">
                                Please click the button below to verify that you own this email address:
                            </p>
                        </td>
                    </tr>
                    {{-- CTA Button --}}
                    <tr>
                        <td align="center" style="padding:0 36px 32px 36px;">
                            <table role="presentation" cellspacing="0" cellpadding="0" width="100%">
                                <tr>
                                    <td align="center">
                                        <!--[if mso]>
                                        <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $verificationUrl }}" style="height:52px;v-text-anchor:middle;width:280px;" arcsize="50%" fillcolor="#2563eb">
                                        <w:anchorlock/>
                                        <center style="color:#ffffff;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">✓ Verify Email Address</center>
                                        </v:roundrect>
                                        <![endif]-->
                                        <!--[if !mso]><!-->
                                        <a href="{{ $verificationUrl }}" target="_blank"
                                           style="display:inline-block;background-color:#2563eb;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:700;line-height:52px;text-align:center;text-decoration:none;border-radius:100px;padding:0 40px;min-width:200px;mso-hide:all;">
                                            ✓&nbsp;&nbsp;Verify Email Address
                                        </a>
                                        <!--<![endif]-->
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    {{-- Divider --}}
                    <tr>
                        <td style="padding:0 36px;">
                            <div style="height:1px;background:#e2e8f0;margin:0 0 24px;"></div>
                        </td>
                    </tr>
                    {{-- Fallback link --}}
                    <tr>
                        <td style="padding:0 36px 36px 36px;">
                            <p style="margin:0 0 6px;font-size:13px;line-height:1.7;color:#64748b;">If you did not register this email, you can safely ignore this message.</p>
                            <p style="margin:0 0 10px;font-size:13px;line-height:1.7;color:#64748b;">If the button above doesn't work, copy and paste this link into your browser:</p>
                            <p style="margin:0;font-size:13px;word-break:break-all;"><a href="{{ $verificationUrl }}" style="color:#2563eb;text-decoration:underline;">{{ $verificationUrl }}</a></p>
                        </td>
                    </tr>
                </table>

                {{-- Footer --}}
                <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;padding:24px 0 0;">
                    <tr>
                        <td align="center" style="font-size:12px;color:#94a3b8;">
                            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
