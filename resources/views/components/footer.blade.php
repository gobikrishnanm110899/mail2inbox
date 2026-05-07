<footer class="mti-footer">
    <div class="mti-container">
        <div class="mti-footer-top">
            <div>
                <a class="mti-logo mti-logo-with-image mti-footer-logo" href="{{ route('home') }}" style="color:#fff;">
                    <img src="{{ asset('assets/images/logo-mail2inbox.png') }}" alt="{{ $appName ?? 'Mailto Inbox' }} logo">
                </a>
                <p style="margin-top:14px;max-width:440px;line-height:1.75;">A managed bulk email platform for enquiry-based onboarding, client brands, own-domain SMTP, campaign scheduling, prepaid credits, GST billing, and delivery history.</p>
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;font-size:.8rem;">
                    <span style="border:1px solid rgba(255,255,255,.2);border-radius:6px;padding:5px 9px;">Made for Indian businesses</span>
                    <span style="border:1px solid rgba(255,255,255,.2);border-radius:6px;padding:5px 9px;">GST-ready billing</span>
                </div>
            </div>

            <div>
                <h5>Product</h5>
                <a href="{{ route('features') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/></svg></span>Features</a>
                <a href="{{ route('pricing') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14a3.5 3.5 0 0 1 0 7H6"/></svg></span>Pricing</a>
                <a href="{{ route('how-it-works') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M12 6v6l4 2"/><circle cx="12" cy="12" r="9"/></svg></span>How It Works</a>
                <a href="{{ route('enquiry') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4Z"/></svg></span>Send Enquiry</a>
            </div>

            <div>
                <h5>Company</h5>
                <a href="{{ route('about') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg></span>About Us</a>
                <a href="{{ route('contact') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.2a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg></span>Contact</a>
                <a href="{{ route('client.login') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg></span>Client Login</a>
            </div>

            <div>
                <h5>Support</h5>
                <a href="{{ route('contact') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V16h8v-1.3A7 7 0 0 0 12 2Z"/></svg></span>Help Centre</a>
                <a href="{{ route('contact') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M20 7 10 17l-5-5"/></svg></span>Deliverability Help</a>
                <a href="{{ route('contact') }}"><span class="mti-footer-link-icon"><svg viewBox="0 0 24 24"><path d="M4 7h16v10H4z"/><path d="M4 11h16"/><path d="M8 15h2"/></svg></span>Billing Support</a>
            </div>
        </div>

        <div class="mti-footer-bottom">
            <div>&copy; {{ date('Y') }} Techvarna Solutions Private Limited, Cochin.</div>
        </div>
    </div>
</footer>
