<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $appName }}</title>
    <meta name="description" content="Eamil is a managed bulk email platform for enquiries, client brands, custom SMTP, own-domain sending, dynamic lists, templates, scheduled campaigns, credits, and billing.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        display: ['Space Grotesk', 'sans-serif']
                    },
                    colors: {
                        midnight: '#061a40',
                        cobalt: '#2563eb',
                        electric: '#0ea5e9',
                        ice: '#eff6ff',
                        cloud: '#dbeafe'
                    },
                    boxShadow: {
                        glow: '0 24px 80px rgba(37,99,235,0.22)'
                    }
                }
            }
        }
    </script>
    <style>
        html { scroll-behavior: smooth; }
        ::selection { background: #60a5fa; color: #eff6ff; }
        [x-cloak] { display: none !important; }
        @keyframes page-rise {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes page-scale {
            from { opacity: 0; transform: translateY(20px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes soft-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        @keyframes shimmer-line {
            0% { transform: translateX(-100%); opacity: 0; }
            25% { opacity: 1; }
            100% { transform: translateX(100%); opacity: 0; }
        }
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 18px 60px rgba(37, 99, 235, 0.16); }
            50% { box-shadow: 0 26px 90px rgba(14, 165, 233, 0.32); }
        }
        @keyframes orbit-shift {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
            50% { transform: translate3d(14px, -12px, 0) rotate(3deg); }
        }
        @keyframes gradient-pan {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .page-rise { animation: page-rise 0.7s ease-out both; }
        .page-rise-delay { animation: page-rise 0.7s ease-out 0.12s both; }
        .page-scale { animation: page-scale 0.75s cubic-bezier(.2,.8,.2,1) both; }
        .soft-float { animation: soft-float 5s ease-in-out infinite; }
        .pulse-glow { animation: pulse-glow 4s ease-in-out infinite; }
        .orbit-shift { animation: orbit-shift 7s ease-in-out infinite; }
        .animated-card {
            position: relative;
            overflow: hidden;
            transition: transform .28s ease, box-shadow .28s ease, border-color .28s ease;
        }
        .animated-card::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg, transparent 0%, rgba(255,255,255,.72) 46%, transparent 72%);
            transform: translateX(-100%);
            pointer-events: none;
        }
        .animated-card:hover {
            transform: translateY(-6px);
            border-color: rgba(37, 99, 235, .28);
            box-shadow: 0 26px 70px rgba(37, 99, 235, .18);
        }
        .animated-card:hover::before { animation: shimmer-line .9s ease; }
        .metric-strip {
            background-image: linear-gradient(90deg, rgba(37,99,235,.08), rgba(14,165,233,.14), rgba(37,99,235,.08));
            background-size: 200% 100%;
            animation: gradient-pan 4.5s ease-in-out infinite;
        }
        :root {
            --mti-primary: #4f46e5;
            --mti-primary-hover: #4338ca;
            --mti-secondary: #10b981;
            --mti-dark: #0f172a;
            --mti-text: #334155;
            --mti-muted: #64748b;
            --mti-bg: #f8fafc;
            --mti-card: #ffffff;
            --mti-border: #e2e8f0;
        }
        .mti-body {
            background: var(--mti-bg);
            color: var(--mti-text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
        }
        .mti-site {
            min-height: 100vh;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 48%, #e0f2fe 100%);
        }
        .mti-container {
            max-width: 1200px;
            margin: 0 auto;
            padding-left: 5%;
            padding-right: 5%;
        }
        .mti-section {
            padding: 80px 0;
        }
        .mti-section-alt {
            background: rgba(255, 255, 255, .82);
        }
        .mti-label {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            background: rgba(79, 70, 229, .1);
            color: var(--mti-primary);
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .1em;
            padding: 7px 16px;
            text-transform: uppercase;
        }
        .mti-title {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2.3rem, 5vw, 4rem);
            font-weight: 700;
            letter-spacing: 0;
            line-height: 1.08;
        }
        .mti-subtitle {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2rem, 4vw, 2.6rem);
            font-weight: 700;
            line-height: 1.18;
        }
        .mti-lead {
            color: var(--mti-muted);
            font-size: 1.08rem;
            line-height: 1.8;
            max-width: 660px;
        }
        .mti-button {
            align-items: center;
            border: 0;
            border-radius: 999px;
            cursor: pointer;
            display: inline-flex;
            font-size: .9rem;
            font-weight: 800;
            gap: 8px;
            justify-content: center;
            min-height: 42px;
            padding: 10px 20px;
            text-decoration: none;
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease, background .25s ease;
            white-space: nowrap;
        }
        .mti-button-primary {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            box-shadow: 0 10px 22px rgba(37, 99, 235, .22);
            color: #fff;
        }
        .mti-button-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 100%);
            transform: translateY(-2px);
        }
        .mti-button-outline {
            background: #eef6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
        }
        .mti-button-outline:hover {
            background: #dbeafe;
            border-color: #60a5fa;
            color: #1e40af;
        }
        .mti-navbar {
            background: rgba(255, 255, 255, .95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--mti-border);
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .mti-nav-inner {
            align-items: center;
            display: flex;
            gap: 24px;
            min-height: 84px;
            justify-content: space-between;
        }
        .mti-logo {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.45rem;
            font-weight: 800;
            text-decoration: none;
        }
        .mti-logo-with-image {
            align-items: center;
            display: inline-flex;
            height: 64px;
            justify-content: center;
            overflow: hidden;
            width: 282px;
        }
        .mti-logo-with-image img {
            display: block;
            height: 100%;
            object-fit: contain;
            width: 100%;
        }
        .mti-footer-logo {
            height: 68px;
            width: 300px;
        }
        .mti-sidebar-logo-frame {
            color: inherit;
            display: block;
            text-decoration: none;
        }
        .mti-sidebar-logo-frame img {
            display: block;
            height: 64px;
            object-fit: contain;
            width: 100%;
        }
        .mti-sidebar-nav-icon {
            align-items: center;
            display: inline-flex;
            flex: 0 0 auto;
            height: 20px;
            justify-content: center;
            width: 20px;
        }
        .mti-sidebar-nav-icon svg {
            fill: none;
            height: 20px;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 2;
            width: 20px;
        }
        .mti-logo span {
            color: var(--mti-primary);
        }
        .mti-nav-links {
            align-items: center;
            display: flex;
            gap: 24px;
        }
        .mti-nav-links a {
            color: var(--mti-text);
            font-size: .93rem;
            font-weight: 700;
            padding-bottom: 8px;
            position: relative;
            text-decoration: none;
            transition: color .2s ease;
            white-space: nowrap;
        }
        .mti-nav-links a::after {
            background: var(--mti-primary);
            border-radius: 999px;
            bottom: 0;
            content: "";
            height: 3px;
            left: 0;
            opacity: 0;
            position: absolute;
            transform: scaleX(.35);
            transform-origin: center;
            transition: opacity .2s ease, transform .2s ease;
            width: 100%;
        }
        .mti-nav-links a:hover,
        .mti-nav-links a[aria-current="page"] {
            color: var(--mti-primary);
        }
        .mti-nav-links a[aria-current="page"]::after {
            opacity: 1;
            transform: scaleX(1);
        }
        .mti-nav-actions {
            align-items: center;
            display: flex;
            gap: 10px;
            flex-shrink: 0;
        }
        .mti-mobile-menu {
            display: none;
            position: relative;
        }
        .mti-mobile-menu summary {
            align-items: center;
            background: #eef6ff;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            cursor: pointer;
            display: inline-flex;
            flex-direction: column;
            gap: 4px;
            height: 44px;
            justify-content: center;
            list-style: none;
            width: 44px;
        }
        .mti-mobile-menu summary::-webkit-details-marker {
            display: none;
        }
        .mti-mobile-menu summary span {
            background: #1d4ed8;
            border-radius: 999px;
            display: block;
            height: 2px;
            width: 18px;
        }
        .mti-mobile-menu-panel {
            background: #fff;
            border: 1px solid var(--mti-border);
            border-radius: 16px;
            box-shadow: 0 18px 42px rgba(15, 23, 42, .16);
            display: grid;
            gap: 4px;
            min-width: 230px;
            padding: 10px;
            position: absolute;
            right: 0;
            top: calc(100% + 12px);
            z-index: 80;
        }
        .mti-mobile-menu-panel a {
            border-radius: 12px;
            color: var(--mti-text);
            font-size: .94rem;
            font-weight: 800;
            padding: 11px 12px;
            text-decoration: none;
        }
        .mti-mobile-menu-panel a[aria-current="page"],
        .mti-mobile-menu-panel a:hover {
            background: #eef2ff;
            color: var(--mti-primary);
        }
        .mti-mobile-menu-actions {
            border-top: 1px solid var(--mti-border);
            display: grid;
            gap: 8px;
            margin-top: 6px;
            padding-top: 10px;
        }
        .mti-hero {
            align-items: center;
            display: flex;
            min-height: calc(100vh - 72px);
            overflow: hidden;
            position: relative;
        }
        .mti-hero-grid {
            align-items: center;
            display: grid;
            gap: 64px;
            grid-template-columns: 1fr 1fr;
            padding-bottom: 70px;
            padding-top: 70px;
        }
        .mti-hero em {
            color: var(--mti-primary);
            font-style: normal;
            position: relative;
        }
        .mti-hero em::after {
            background: rgba(79, 70, 229, .16);
            bottom: 7px;
            content: "";
            height: 9px;
            left: 0;
            position: absolute;
            width: 100%;
            z-index: -1;
        }
        .mti-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 32px;
        }
        .mti-stats {
            border-top: 1px solid rgba(15, 23, 42, .1);
            display: grid;
            gap: 24px;
            grid-template-columns: repeat(3, 1fr);
            margin-top: 42px;
            padding-top: 28px;
        }
        .mti-stat-number {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2rem;
            font-weight: 800;
        }
        .mti-stat-label {
            color: var(--mti-muted);
            font-size: .88rem;
            font-weight: 700;
        }
        .mti-visual {
            margin: 0 auto;
            max-width: 500px;
            position: relative;
            width: 100%;
        }
        .mti-visual::before,
        .mti-visual::after {
            border-radius: 30px;
            content: "";
            position: absolute;
            z-index: 0;
        }
        .mti-visual::before {
            background: #2563eb;
            height: 96%;
            left: -5%;
            top: 5%;
            transform: rotate(-4deg);
            width: 106%;
        }
        .mti-visual::after {
            background: #06b6d4;
            bottom: -5%;
            height: 58%;
            right: -5%;
            transform: rotate(8deg);
            width: 60%;
        }
        .mti-dashboard {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 24px 44px rgba(15, 23, 42, .12);
            padding: 40px;
            position: relative;
            z-index: 1;
        }
        .mti-dashboard-title {
            color: #3b82f6;
            font-size: .82rem;
            font-weight: 900;
            letter-spacing: .15em;
            margin-bottom: 28px;
            text-transform: uppercase;
        }
        .mti-panel {
            background: #f8fafc;
            border: 1px solid var(--mti-border);
            border-radius: 16px;
            padding: 20px 22px;
        }
        .mti-panel + .mti-panel {
            margin-top: 16px;
        }
        .mti-panel-label {
            color: #3b82f6;
            font-size: .82rem;
            font-weight: 800;
        }
        .mti-panel-value {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.4rem;
            font-weight: 800;
            line-height: 1.25;
            margin-top: 4px;
        }
        .mti-progress-panel {
            background: linear-gradient(135deg, #0284c7 0%, #06b6d4 100%);
            color: #fff;
        }
        .mti-progress {
            background: rgba(255, 255, 255, .28);
            border-radius: 999px;
            height: 8px;
            margin: 12px 0 10px;
            overflow: hidden;
        }
        .mti-progress span {
            background: #fff;
            border-radius: inherit;
            display: block;
            height: 100%;
            width: 80%;
        }
        .mti-mini-grid {
            display: grid;
            gap: 14px;
            grid-template-columns: 1fr 1fr;
            margin-top: 16px;
        }
        .mti-card-grid,
        .mti-feature-grid,
        .mti-pricing-grid,
        .mti-testimonial-grid,
        .mti-values-grid {
            display: grid;
            gap: 24px;
            margin-top: 44px;
        }
        .mti-card-grid,
        .mti-testimonial-grid,
        .mti-pricing-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        .mti-feature-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        .mti-values-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .mti-card,
        .mti-feature-card,
        .mti-price-card,
        .mti-testimonial,
        .mti-form-card,
        .mti-contact-list,
        .mti-team-card {
            background: var(--mti-card);
            border: 1px solid var(--mti-border);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
        }
        .mti-card,
        .mti-feature-card,
        .mti-testimonial,
        .mti-form-card {
            padding: 32px;
        }
        .mti-card,
        .mti-feature-card,
        .mti-price-card,
        .mti-team-card {
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
        }
        .mti-card:hover,
        .mti-feature-card:hover,
        .mti-price-card:hover,
        .mti-team-card:hover {
            border-color: rgba(79, 70, 229, .35);
            box-shadow: 0 20px 42px rgba(79, 70, 229, .12);
            transform: translateY(-5px);
        }
        .mti-step-number {
            color: rgba(79, 70, 229, .14);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 3.3rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 16px;
        }
        .mti-card h3,
        .mti-feature-card h3,
        .mti-testimonial h3,
        .mti-price-card h3,
        .mti-form-card h3,
        .mti-team-card h3 {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.22rem;
            font-weight: 800;
            line-height: 1.25;
        }
        .mti-card p,
        .mti-feature-card p,
        .mti-testimonial p,
        .mti-price-card p {
            color: var(--mti-muted);
            font-size: .92rem;
            line-height: 1.75;
            margin-top: 10px;
        }
        .mti-feature-icon {
            align-items: center;
            background: rgba(79, 70, 229, .1);
            border-radius: 14px;
            color: var(--mti-primary);
            display: flex;
            font-weight: 900;
            height: 54px;
            justify-content: center;
            margin-bottom: 20px;
            width: 54px;
        }
        .mti-feature-card ul,
        .mti-plan-list {
            list-style: none;
            margin: 18px 0 0;
            padding: 0;
        }
        .mti-feature-card li,
        .mti-plan-list li {
            color: var(--mti-text);
            display: flex;
            font-size: .86rem;
            gap: 8px;
            line-height: 1.55;
            padding: 5px 0;
        }
        .mti-feature-card li::before {
            color: var(--mti-primary);
            content: ">";
            font-weight: 900;
        }
        .mti-hero-band {
            background: var(--mti-dark);
            color: #fff;
            padding: 100px 0 76px;
            text-align: center;
        }
        .mti-hero-band .mti-title {
            color: #fff;
            margin-left: auto;
            margin-right: auto;
            max-width: 820px;
        }
        .mti-hero-band .mti-lead {
            color: rgba(255, 255, 255, .68);
            margin: 22px auto 0;
        }
        .mti-split {
            align-items: center;
            display: grid;
            gap: 64px;
            grid-template-columns: 1fr 1fr;
        }
        .mti-illustration {
            align-items: center;
            aspect-ratio: 4 / 3;
            background: linear-gradient(135deg, #eef2ff 0%, #e0f2fe 100%);
            border: 1px solid var(--mti-border);
            border-radius: 20px;
            display: flex;
            justify-content: center;
            padding: 30px;
        }
        .mti-illustration-box {
            background: #fff;
            border: 1px solid var(--mti-border);
            border-radius: 18px;
            box-shadow: 0 18px 44px rgba(15, 23, 42, .1);
            max-width: 340px;
            padding: 28px;
            width: 100%;
        }
        .mti-timeline {
            margin-top: 46px;
            max-width: 720px;
            position: relative;
        }
        .mti-milestone {
            display: grid;
            gap: 22px;
            grid-template-columns: 96px 1fr;
            padding-bottom: 28px;
            position: relative;
        }
        .mti-milestone::before {
            background: var(--mti-border);
            content: "";
            height: 100%;
            left: 76px;
            position: absolute;
            top: 12px;
            width: 2px;
        }
        .mti-milestone:last-child::before {
            display: none;
        }
        .mti-year {
            color: var(--mti-primary);
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 800;
            text-align: right;
        }
        .mti-milestone h4 {
            color: var(--mti-dark);
            font-weight: 800;
            margin-bottom: 4px;
        }
        .mti-milestone p {
            color: var(--mti-muted);
            font-size: .9rem;
            line-height: 1.65;
        }
        .mti-team-grid {
            display: grid;
            gap: 22px;
            grid-template-columns: repeat(4, 1fr);
            margin-top: 42px;
        }
        .mti-team-card {
            padding: 26px 18px;
            text-align: center;
        }
        .mti-avatar {
            align-items: center;
            background: var(--mti-primary);
            border-radius: 999px;
            color: #fff;
            display: flex;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            height: 72px;
            justify-content: center;
            margin: 0 auto 16px;
            width: 72px;
        }
        .mti-compare-wrap {
            margin-top: 40px;
            overflow-x: auto;
        }
        .mti-compare {
            border-collapse: collapse;
            font-size: .9rem;
            min-width: 720px;
            width: 100%;
        }
        .mti-compare th {
            background: var(--mti-dark);
            color: #fff;
            font-weight: 800;
            padding: 15px 20px;
            text-align: left;
        }
        .mti-compare td {
            border-bottom: 1px solid var(--mti-border);
            color: var(--mti-text);
            padding: 14px 20px;
        }
        .mti-yes {
            color: #059669;
            font-weight: 900;
        }
        .mti-no {
            color: var(--mti-muted);
        }
        .mti-price-card {
            padding: 34px 28px;
            position: relative;
        }
        .mti-price-card.featured {
            background: var(--mti-dark);
            border-color: var(--mti-primary);
            color: #fff;
            transform: translateY(-10px);
        }
        .mti-price-card.featured h3,
        .mti-price-card.featured .mti-price {
            color: #fff;
        }
        .mti-price-card.featured p,
        .mti-price-card.featured li,
        .mti-price-card.featured .mti-plan-volume {
            color: rgba(255, 255, 255, .72);
        }
        .mti-badge {
            background: var(--mti-primary);
            border-radius: 999px;
            color: #fff;
            font-size: .72rem;
            font-weight: 900;
            left: 50%;
            letter-spacing: .08em;
            padding: 6px 16px;
            position: absolute;
            text-transform: uppercase;
            top: -14px;
            transform: translateX(-50%);
            white-space: nowrap;
        }
        .mti-price {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            line-height: 1;
            margin-top: 22px;
        }
        .mti-plan-volume {
            border-bottom: 1px solid var(--mti-border);
            color: var(--mti-muted);
            font-size: .82rem;
            margin: 8px 0 20px;
            padding-bottom: 20px;
        }
        .mti-plan-list li::before {
            color: var(--mti-secondary);
            content: "+";
            font-weight: 900;
        }
        .mti-addon {
            background: rgba(255, 255, 255, .86);
            border: 1px solid var(--mti-border);
            border-radius: 16px;
            margin-top: 46px;
            padding: 28px;
        }
        .mti-addon-list {
            display: flex;
            flex-wrap: wrap;
            gap: 18px 26px;
            margin-top: 14px;
        }
        .mti-addon-list span {
            color: var(--mti-primary);
            font-weight: 900;
        }
        .mti-faq {
            margin-top: 36px;
            max-width: 840px;
        }
        .mti-faq details {
            border-bottom: 1px solid var(--mti-border);
            padding: 18px 0;
        }
        .mti-faq summary {
            color: var(--mti-dark);
            cursor: pointer;
            font-weight: 800;
        }
        .mti-faq p {
            color: var(--mti-muted);
            font-size: .92rem;
            line-height: 1.7;
            margin-top: 10px;
        }
        .mti-contact-heading {
            max-width: 720px;
        }
        .mti-contact-grid {
            align-items: stretch;
            display: grid;
            gap: 34px;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            margin-top: 30px;
        }
        .mti-channel {
            align-items: center;
            color: var(--mti-dark);
            display: flex;
            gap: 16px;
            margin-top: 16px;
            padding: 20px;
            text-decoration: none;
        }
        .mti-contact-list {
            overflow: hidden;
        }
        .mti-contact-row {
            align-items: center;
            color: var(--mti-dark);
            display: flex;
            gap: 16px;
            padding: 16px 18px;
            text-decoration: none;
        }
        .mti-contact-row + .mti-contact-row {
            border-top: 1px solid var(--mti-border);
        }
        .mti-contact-row:hover {
            background: #f8fbff;
        }
        .mti-channel-icon {
            align-items: center;
            background: rgba(79, 70, 229, .1);
            border-radius: 12px;
            color: var(--mti-primary);
            display: flex;
            font-weight: 900;
            height: 44px;
            justify-content: center;
            width: 44px;
        }
        .mti-channel-icon svg {
            fill: none;
            height: 22px;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 2;
            width: 22px;
        }
        .mti-channel-label {
            color: var(--mti-muted);
            font-size: .75rem;
            font-weight: 800;
            text-transform: uppercase;
        }
        .mti-channel-value {
            color: var(--mti-dark);
            font-weight: 800;
            margin-top: 2px;
        }
        .mti-location-card {
            background: #fff;
            border: 1px solid var(--mti-border);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
            height: 100%;
            overflow: hidden;
        }
        .mti-location-card iframe {
            border: 0;
            display: block;
            height: 100%;
            min-height: 100%;
            width: 100%;
        }
        .mti-form-row {
            display: grid;
            gap: 16px;
            grid-template-columns: 1fr 1fr;
        }
        .mti-form-group {
            margin-top: 18px;
        }
        .mti-form-group label {
            color: var(--mti-dark);
            display: block;
            font-size: .82rem;
            font-weight: 800;
            margin-bottom: 7px;
        }
        .mti-form-group input,
        .mti-form-group textarea {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: var(--mti-dark);
            font: inherit;
            outline: none;
            padding: 12px 14px;
            transition: border-color .2s ease, box-shadow .2s ease;
            width: 100%;
        }
        .mti-form-group input:focus,
        .mti-form-group textarea:focus {
            border-color: var(--mti-primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, .12);
        }
        .mti-error {
            color: #e11d48;
            font-size: .82rem;
            margin-top: 6px;
        }
        .mti-cta {
            background: var(--mti-dark);
            border-radius: 24px;
            color: #fff;
            margin: 40px 5%;
            padding: 88px 5%;
            text-align: center;
        }
        .mti-cta h2 {
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2rem, 4vw, 2.7rem);
            font-weight: 800;
        }
        .mti-cta p {
            color: #cbd5e1;
            line-height: 1.75;
            margin: 16px auto 28px;
            max-width: 640px;
        }
        .mti-footer {
            background: #232766;
            color: #c6cdd6;
            padding: 58px 0 30px;
        }
        .mti-footer-top {
            border-bottom: 1px solid rgba(226, 232, 240, .22);
            display: grid;
            gap: 42px;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            padding-bottom: 42px;
        }
        .mti-footer a {
            align-items: center;
            color: #c6cdd6;
            cursor: pointer;
            display: flex;
            gap: 9px;
            margin-top: 10px;
            text-decoration: none;
        }
        .mti-footer a:hover {
            color: #fff;
        }
        .mti-footer h5 {
            color: #fff;
            font-weight: 900;
            margin-bottom: 16px;
        }
        .mti-footer-link-icon {
            align-items: center;
            color: #93c5fd;
            display: inline-flex;
            flex: 0 0 auto;
            height: 18px;
            justify-content: center;
            width: 18px;
        }
        .mti-footer-link-icon svg {
            fill: none;
            height: 18px;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 2;
            width: 18px;
        }
        .mti-footer-bottom {
            display: flex;
            gap: 20px;
            justify-content: space-between;
            padding-top: 28px;
            align-items: center;
        }
        .section {
            padding: 80px 0;
        }
        .section-alt {
            background: var(--mti-card);
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 5%;
        }
        .section-label {
            display: inline-block;
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--mti-primary);
            margin-bottom: 1rem;
            padding: 6px 16px;
            background: rgba(79, 70, 229, .1);
            border-radius: 30px;
        }
        .lead {
            font-size: 1.15rem;
            color: var(--mti-muted);
            line-height: 1.8;
            max-width: 600px;
        }
        .about-hero,
        .features-hero {
            padding: 160px 5% 80px;
            background: var(--mti-dark);
            color: #fff;
            text-align: center;
        }
        .about-hero h1,
        .features-hero h1 {
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 700;
            line-height: 1.12;
            margin: 0 auto 1.5rem;
            max-width: 760px;
        }
        .about-hero .lead,
        .features-hero .lead {
            color: rgba(255, 255, 255, .7);
            margin: 0 auto;
            text-align: center;
        }
        .about-story {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6rem;
            align-items: center;
        }
        .story-img-placeholder {
            background: var(--mti-bg);
            border-radius: 20px;
            aspect-ratio: 4 / 3;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--mti-border);
            gap: 1rem;
            overflow: hidden;
        }
        .story-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .story-img-placeholder .big-icon {
            font-size: 4rem;
        }
        .story-img-placeholder p,
        .milestone-text p,
        .feature-card p {
            color: var(--mti-muted);
        }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 3.5rem;
        }
        .value-card,
        .feature-card,
        .team-card {
            background: var(--mti-card);
            border: 1px solid var(--mti-border);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(95, 118, 173, .18);
            transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease;
        }
        .value-card,
        .feature-card {
            padding: 2.5rem 2rem;
        }
        .value-card:hover,
        .feature-card:hover,
        .team-card:hover {
            border-color: rgba(79, 70, 229, .35);
            box-shadow: 0 18px 42px rgba(79, 70, 229, .14);
            transform: translateY(-4px);
        }
        .value-icon {
            font-size: 1.75rem;
            margin-bottom: .75rem;
        }
        .value-card h3,
        .feature-card h3,
        .milestone-text h4 {
            color: var(--mti-dark);
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 800;
        }
        .milestones {
            position: relative;
            margin-top: 3.5rem;
        }
        .milestone {
            display: grid;
            grid-template-columns: 100px 40px 1fr;
            gap: 1.5rem;
            align-items: start;
            padding-bottom: 2.5rem;
            position: relative;
        }
        .milestone:last-child {
            padding-bottom: 0;
        }
        .milestone-year {
            color: var(--mti-primary);
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 800;
            font-size: 1.1rem;
            text-align: right;
            padding-top: 2px;
        }
        .milestone-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--mti-primary);
            margin-top: 5px;
            justify-self: center;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, .16);
            z-index: 1;
        }
        .milestone-line {
            width: 2px;
            background: var(--mti-border);
            position: absolute;
            left: 130px;
            top: 20px;
            bottom: 0;
        }
        .team-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-top: 3.5rem;
        }
        .team-card {
            text-align: center;
            padding: 1.5rem 1rem;
        }
        .team-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 800;
            font-size: 1.3rem;
            color: #fff;
            background: var(--mti-primary);
        }
        .team-name {
            color: var(--mti-dark);
            font-weight: 800;
            font-size: .95rem;
            margin-bottom: .2rem;
        }
        .team-role {
            font-size: .78rem;
            color: var(--mti-muted);
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-top: 4rem;
        }
        .feature-icon {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .fi-orange { background: rgba(217, 79, 43, .1); }
        .fi-teal { background: rgba(26, 127, 116, .1); }
        .fi-purple { background: rgba(124, 92, 191, .1); }
        .fi-blue { background: rgba(24, 95, 165, .1); }
        .fi-green { background: rgba(59, 109, 17, .1); }
        .fi-amber { background: rgba(186, 117, 23, .1); }
        .feature-card p {
            font-size: .88rem;
            line-height: 1.7;
            margin-top: .6rem;
        }
        .feature-card ul {
            font-size: .85rem;
            color: var(--mti-text);
            margin-top: .75rem;
            padding-left: 0;
            list-style: none;
        }
        .feature-card ul li {
            padding: 3px 0;
            display: flex;
            align-items: start;
            gap: 6px;
        }
        .feature-card ul li::before {
            content: ">";
            color: var(--mti-primary);
            font-weight: 900;
            flex-shrink: 0;
        }
        .compare-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3.5rem;
            font-size: .9rem;
        }
        .compare-table th {
            padding: 14px 20px;
            text-align: left;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 800;
            font-size: .88rem;
            background: var(--mti-dark);
            color: #fff;
        }
        .compare-table td {
            padding: 13px 20px;
            border-bottom: 1px solid var(--mti-border);
            color: var(--mti-text);
        }
        .compare-table td:last-child,
        .compare-table th:last-child {
            text-align: center;
        }
        .tick {
            color: #059669;
            font-size: 1.1rem;
            font-weight: 900;
        }
        .cross {
            color: var(--mti-muted);
        }
        .cta-banner {
            background: var(--mti-dark);
            color: #fff;
            padding: 100px 5%;
            text-align: center;
            border-radius: 24px;
            margin: 40px 5%;
        }
        .cta-banner h2 {
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2rem, 4vw, 2.7rem);
            font-weight: 800;
        }
        .cta-banner p {
            color: #cbd5e1;
            max-width: 600px;
            margin: 1rem auto 2.5rem;
            font-size: 1.1rem;
            line-height: 1.7;
        }
        .cta-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 32px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            border: 0;
            transition: all .3s ease;
            text-decoration: none;
        }
        .btn-primary {
            background: var(--mti-primary);
            color: #fff;
            box-shadow: 0 4px 14px rgba(79, 70, 229, .3);
        }
        .btn-primary:hover {
            background: var(--mti-primary-hover);
            transform: translateY(-2px);
        }
        .btn-white {
            background: #fff;
            color: var(--mti-dark);
        }
        @media (max-width: 992px) {
            .mti-hero-grid,
            .mti-split,
            .mti-contact-grid {
                grid-template-columns: 1fr;
            }
            .mti-visual {
                max-width: 430px;
            }
            .mti-location-card {
                margin-top: 0;
                min-height: 280px;
            }
            .mti-location-card iframe {
                min-height: 280px;
            }
            .mti-card-grid,
            .mti-feature-grid,
            .mti-pricing-grid,
            .mti-testimonial-grid,
            .mti-footer-top {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .mti-nav-inner {
                align-items: center;
                height: auto;
                padding-bottom: 18px;
                padding-top: 18px;
            }
            .mti-nav-links {
                display: none;
            }
            .mti-nav-actions {
                display: none;
            }
            .mti-mobile-menu {
                display: block;
            }
            .mti-button {
                min-height: 38px;
                padding: 9px 16px;
            }
            .mti-card-grid,
            .mti-feature-grid,
            .mti-pricing-grid,
            .mti-testimonial-grid,
            .mti-values-grid,
            .mti-team-grid,
            .mti-footer-top,
            .mti-stats,
            .mti-mini-grid,
            .mti-form-row {
                grid-template-columns: 1fr;
            }
            .mti-hero {
                min-height: auto;
            }
            .mti-hero-grid {
                padding-bottom: 54px;
                padding-top: 54px;
            }
            .mti-visual {
                display: none;
            }
            .mti-section {
                padding: 58px 0;
            }
            .mti-hero-band {
                padding: 72px 0 56px;
            }
            .mti-price-card.featured {
                transform: none;
            }
            .mti-footer-bottom {
                flex-direction: column;
            }
            .about-story,
            .features-grid,
            .values-grid,
            .team-grid {
                grid-template-columns: 1fr;
            }
            .milestone {
                grid-template-columns: 70px 28px 1fr;
                gap: 1rem;
            }
            .milestone-line {
                left: 91px;
            }
            .cta-banner {
                margin: 20px 5%;
                padding: 60px 5%;
            }
        }
    </style>
    @stack('styles')
    @livewireStyles
</head>
<body class="@yield('body-class', 'bg-[#edf6ff] text-slate-900')">
    <div class="fixed right-4 top-4 z-50 w-full max-w-sm space-y-3">
        @if (session('success'))
            <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900 shadow-lg shadow-blue-200/60">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-lg">{{ session('error') }}</div>
        @endif
    </div>

    @yield('body')

    <div id="app-confirm-modal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/45 px-4 py-6">
        <div class="w-full max-w-md rounded-[1.5rem] border border-blue-100 bg-white p-6 shadow-2xl shadow-blue-950/20">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600">Confirm Action</p>
            <h3 id="app-confirm-title" class="mt-2 text-2xl font-bold text-slate-950">Are you sure?</h3>
            <p id="app-confirm-message" class="mt-2 text-sm leading-6 text-slate-500">Please confirm before continuing.</p>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button id="app-confirm-cancel" type="button" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    No, cancel
                </button>
                <button id="app-confirm-accept" type="button" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Yes, continue
                </button>
            </div>
        </div>
    </div>

    @livewireScripts
    <script>
        (() => {
            const modal = document.getElementById('app-confirm-modal');
            const messageEl = document.getElementById('app-confirm-message');
            const cancelButton = document.getElementById('app-confirm-cancel');
            const acceptButton = document.getElementById('app-confirm-accept');
            let pendingAction = null;

            const closeConfirm = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                pendingAction = null;
            };

            const openConfirm = (message, action) => {
                messageEl.textContent = message || 'Please confirm before continuing.';
                pendingAction = action;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            cancelButton.addEventListener('click', closeConfirm);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeConfirm();
                }
            });
            acceptButton.addEventListener('click', () => {
                const action = pendingAction;
                closeConfirm();

                if (typeof action === 'function') {
                    action();
                }
            });

            window.appConfirm = (message, action) => openConfirm(message, action);

            document.addEventListener('click', (event) => {
                const target = event.target.closest('[data-confirm]');

                if (!target || target.tagName === 'FORM' || target.dataset.confirmBypass === '1') {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                openConfirm(target.dataset.confirm, () => {
                    target.dataset.confirmBypass = '1';
                    target.click();
                    setTimeout(() => delete target.dataset.confirmBypass, 0);
                });
            }, true);

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('form[data-confirm]');

                if (!form || form.dataset.confirmBypass === '1') {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                openConfirm(form.dataset.confirm, () => {
                    form.dataset.confirmBypass = '1';
                    form.requestSubmit();
                    setTimeout(() => delete form.dataset.confirmBypass, 0);
                });
            }, true);
        })();
    </script>
    @stack('scripts')
</body>
</html>
