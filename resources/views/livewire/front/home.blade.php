<div>
    <section class="mti-hero">
        <div class="mti-container mti-hero-grid">
            <div class="page-rise">
                <span class="mti-label">Bulk email platform</span>
                <h1 class="mti-title" style="margin-top:24px;">Emails that land in the <em>inbox</em>, not the spam folder.</h1>
                <p class="mti-lead" style="margin-top:22px;">Eamil helps Indian businesses send branded campaigns with custom SMTP, own-domain senders, reusable templates, dynamic contact lists, scheduled delivery, prepaid credits, and billing visibility.</p>

                <div class="mti-actions">
                    <a class="mti-button mti-button-primary" href="{{ route('enquiry') }}">Start with enquiry</a>
                    <a class="mti-button mti-button-outline" href="{{ route('features') }}">See features</a>
                </div>

                <div class="mti-stats">
                    <div>
                        <div class="mti-stat-number">{{ number_format($metrics['active_clients']) }}</div>
                        <div class="mti-stat-label">Active clients</div>
                    </div>
                    <div>
                        <div class="mti-stat-number">{{ number_format($metrics['campaigns']) }}</div>
                        <div class="mti-stat-label">Campaigns created</div>
                    </div>
                    <div>
                        <div class="mti-stat-number">{{ number_format($metrics['emails_sent']) }}</div>
                        <div class="mti-stat-label">Emails sent</div>
                    </div>
                </div>
            </div>

            <div class="mti-visual page-rise-delay">
                <div class="mti-dashboard">
                    <div class="mti-dashboard-title">Today in Email</div>
                    <div class="mti-panel">
                        <div class="mti-panel-label">CSV and Excel import</div>
                        <div class="mti-panel-value">3,482 contacts synced</div>
                    </div>
                    <div class="mti-panel mti-progress-panel">
                        <div style="font-weight:700;">Campaign progress</div>
                        <div class="mti-progress"><span></span></div>
                        <div style="font-size:.82rem;">4,000 of 5,000 emails sent</div>
                    </div>
                    <div class="mti-mini-grid">
                        <div class="mti-panel">
                            <div class="mti-panel-label">Templates</div>
                            <div class="mti-panel-value">12 reusable layouts</div>
                        </div>
                        <div class="mti-panel">
                            <div class="mti-panel-label">Billing</div>
                            <div class="mti-panel-value">GST invoices ready</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mti-section mti-section-alt">
        <div class="mti-container">
            <span class="mti-label">How it works</span>
            <h2 class="mti-subtitle" style="margin-top:16px;">Go live through a controlled onboarding flow.</h2>
            <div class="mti-card-grid">
                @foreach (array_slice($workflowSteps, 0, 3) as $index => $step)
                    <article class="mti-card">
                        <div class="mti-step-number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</div>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mti-section">
        <div class="mti-container">
            <span class="mti-label">Platform areas</span>
            <h2 class="mti-subtitle" style="margin-top:16px;">Clean tools for clients and admin teams.</h2>
            <div class="mti-feature-grid">
                <article class="mti-feature-card">
                    <div class="mti-feature-icon">SMTP</div>
                    <h3>Own-domain sending</h3>
                    <p>Configure brand senders, domains, and SMTP credentials before campaigns go out.</p>
                </article>
                <article class="mti-feature-card">
                    <div class="mti-feature-icon">LIST</div>
                    <h3>Dynamic contact lists</h3>
                    <p>Import contacts from CSV or Excel and build reusable recipient lists for every campaign.</p>
                </article>
                <article class="mti-feature-card">
                    <div class="mti-feature-icon">BILL</div>
                    <h3>Credits and invoices</h3>
                    <p>Buy prepaid credits, track GST totals, and keep purchase history visible in the client panel.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="mti-cta">
        <h2>Ready to send branded email at scale?</h2>
        <p>Send an enquiry with your organisation details and expected monthly volume. The admin team will review and prepare the right client workspace.</p>
        <div class="mti-actions" style="justify-content:center;margin-top:0;">
            <a class="mti-button mti-button-primary" style="background:#fff;color:var(--mti-dark);" href="{{ route('enquiry') }}">Send enquiry</a>
            <a class="mti-button mti-button-outline" style="background:transparent;border-color:rgba(255,255,255,.35);color:#fff;" href="{{ route('pricing') }}">View pricing</a>
        </div>
    </section>
</div>
