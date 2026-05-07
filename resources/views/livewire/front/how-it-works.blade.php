<div>
    <section class="mti-hero-band">
        <div class="mti-container">
            <span class="mti-label">How it works</span>
            <h1 class="mti-title" style="margin-top:20px;">From enquiry to scheduled campaign delivery.</h1>
            <p class="mti-lead">Eamil keeps onboarding, sender setup, list preparation, template creation, campaign scheduling, credits, invoices, and delivery history in a single guided workflow.</p>
        </div>
    </section>

    <section class="mti-section">
        <div class="mti-container">
            <span class="mti-label">Workflow</span>
            <h2 class="mti-subtitle" style="margin-top:16px;">A clean path for every client account.</h2>
            <div class="mti-card-grid">
                @foreach ($steps as $index => $step)
                    <article class="mti-card">
                        <div class="mti-step-number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</div>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mti-section mti-section-alt">
        <div class="mti-container mti-split">
            <article class="mti-card">
                <span class="mti-label">Client panel</span>
                <h2 class="mti-subtitle" style="font-size:2rem;margin-top:16px;">Everything needed before sending.</h2>
                <ul class="mti-plan-list">
                    <li>Multiple brand workspaces</li>
                    <li>Custom SMTP credentials</li>
                    <li>Own-domain sender emails</li>
                    <li>CSV and Excel contact imports</li>
                    <li>Reusable email templates</li>
                    <li>Immediate or scheduled campaigns</li>
                    <li>Credit purchases and billing history</li>
                </ul>
            </article>

            <article class="mti-card">
                <span class="mti-label">Admin panel</span>
                <h2 class="mti-subtitle" style="font-size:2rem;margin-top:16px;">Controlled setup and visibility.</h2>
                <ul class="mti-plan-list">
                    <li>Enquiry review before onboarding</li>
                    <li>Client account management</li>
                    <li>Sender email approval</li>
                    <li>SMTP visibility</li>
                    <li>Campaign and delivery oversight</li>
                    <li>Invoices, subscriptions, and credit uploads</li>
                    <li>Million-credit sending review</li>
                </ul>
            </article>
        </div>
    </section>

    <section class="mti-cta">
        <h2>Start with the right setup.</h2>
        <p>Submit your onboarding enquiry and include your sending volume, domain details, and campaign goals.</p>
        <div class="mti-actions" style="justify-content:center;margin-top:0;">
            <a class="mti-button mti-button-primary" style="background:#fff;color:var(--mti-dark);" href="{{ route('enquiry') }}">Send enquiry</a>
            <a class="mti-button mti-button-outline" style="background:transparent;border-color:rgba(255,255,255,.35);color:#fff;" href="{{ route('features') }}">Explore features</a>
        </div>
    </section>
</div>
