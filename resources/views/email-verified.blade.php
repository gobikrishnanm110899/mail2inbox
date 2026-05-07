<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - {{ config('app.name') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 50%, #f0f9ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #0f172a;
        }
        .card {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            border-radius: 1.5rem;
            border: 1px solid #dbeafe;
            box-shadow: 0 20px 60px rgba(37, 99, 235, 0.12);
            padding: 2.5rem;
            text-align: center;
            animation: fadeIn 0.6s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 1.25rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }
        .icon--success { background: linear-gradient(135deg, #dcfce7, #bbf7d0); color: #16a34a; }
        .icon--warning { background: linear-gradient(135deg, #fef9c3, #fef08a); color: #ca8a04; }
        .icon--error   { background: linear-gradient(135deg, #fee2e2, #fecaca); color: #dc2626; }
        .eyebrow {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.28em;
            color: #2563eb;
            margin-bottom: 0.5rem;
        }
        h1 {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
        }
        .message {
            font-size: 0.938rem;
            line-height: 1.7;
            color: #475569;
            margin-bottom: 1.5rem;
        }
        .email-badge {
            display: inline-block;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 100px;
            padding: 0.5rem 1.25rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 1.5rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 2rem;
            border-radius: 100px;
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn--primary {
            background: linear-gradient(135deg, #2563eb, #06b6d4);
            color: #fff;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
        }
        .btn--primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4); }
        .footer {
            margin-top: 1.5rem;
            font-size: 0.75rem;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="card">
        @if ($status === 'success')
            <div class="icon icon--success">✓</div>
            <p class="eyebrow">Verified</p>
            <h1>Email Verified!</h1>
        @elseif ($status === 'already_verified')
            <div class="icon icon--warning">✓</div>
            <p class="eyebrow">Already Verified</p>
            <h1>Already Verified</h1>
        @else
            <div class="icon icon--error">✕</div>
            <p class="eyebrow">Invalid Link</p>
            <h1>Verification Failed</h1>
        @endif

        <p class="message">{{ $message }}</p>

        @if ($fromEmail)
            <div class="email-badge">{{ $fromEmail->from_address }}</div>
        @endif

        <div>
            <a href="{{ url('/') }}" class="btn btn--primary">Go to Homepage</a>
        </div>

        <p class="footer">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>
</body>
</html>
