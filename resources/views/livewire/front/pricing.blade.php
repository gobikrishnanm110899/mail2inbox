<div>
    <section class="mti-hero-band">
        <div class="mti-container">
            <span class="mti-label">Pricing</span>
            <h1 class="mti-title" style="margin-top:20px;">Simple prepaid credits with GST clarity.</h1>
            <p class="mti-lead">Buy credits from small campaigns to million-email missions. Every package shows base amount, {{ number_format($gstRate, 0) }}% GST, payable total, and billing history in the client panel.</p>
        </div>
    </section>

    <section class="mti-section">
        <div class="mti-container">
            <span class="mti-label">Credit packages</span>
            <h2 class="mti-subtitle" style="margin-top:16px;">Choose the right sending volume.</h2>
            <div class="mti-pricing-grid">
                @foreach ($packages as $index => $package)
                    <article class="mti-price-card @if ($index === 1) featured @endif">
                        @if ($index === 1)
                            <div class="mti-badge">Popular</div>
                        @endif
                        <h3>{{ $package['label'] }} Pack</h3>
                        <p>Prepaid credits for client campaigns, sender setup, templates, scheduled delivery, and delivery tracking.</p>
                        <div class="mti-price">{{ number_format($package['credits']) }}</div>
                        <div class="mti-plan-volume">email credits</div>
                        <ul class="mti-plan-list">
                            <li>Base amount: Rs {{ number_format($package['subtotal'], 2) }}</li>
                            <li>GST {{ number_format($gstRate, 0) }}%: Rs {{ number_format($package['gst'], 2) }}</li>
                            <li>Payable total: Rs {{ number_format($package['total'], 2) }}</li>
                            <li>Invoice and transaction history tracked</li>
                        </ul>
                        <a class="mti-button @if ($index === 1) mti-button-primary @else mti-button-outline @endif" style="width:100%;margin-top:24px;" href="{{ route('enquiry') }}">Start enquiry</a>
                    </article>
                @endforeach
            </div>

            <div class="mti-addon">
                <h3 style="color:var(--mti-dark);font-family:'Space Grotesk',sans-serif;font-size:1.35rem;font-weight:800;">Need more volume?</h3>
                <p class="mti-lead" style="font-size:.94rem;margin-top:8px;">Admin can review larger credit requirements and help prepare million-scale sending missions.</p>
                <div class="mti-addon-list">
                    <div><span>1M+</span> credit scale available</div>
                    <div><span>GST</span> invoices tracked</div>
                    <div><span>SMTP</span> own-domain sending</div>
                    <div><span>History</span> visible in client panel</div>
                </div>
            </div>
        </div>
    </section>

    <section class="mti-section mti-section-alt">
        <div class="mti-container">
            <span class="mti-label">FAQ</span>
            <h2 class="mti-subtitle" style="margin-top:16px;">Frequently asked questions.</h2>
            <div class="mti-faq">
                <details open>
                    <summary>How are credits used?</summary>
                    <p>Credits are deducted when a client campaign sends emails to selected list recipients, whether the run is small or high volume.</p>
                </details>
                <details>
                    <summary>Where do invoices appear?</summary>
                    <p>Invoices, payment totals, GST, and purchase history appear in the client subscription and billing screens.</p>
                </details>
                <details>
                    <summary>Can we buy million credits?</summary>
                    <p>Yes. Larger prepaid packs can support million-credit sending requirements after admin review.</p>
                </details>
                <details>
                    <summary>Can credits be added later?</summary>
                    <p>Yes. Credits can be added after login through the subscription flow, and purchase history remains visible.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="mti-cta">
        <h2>Not sure which package fits?</h2>
        <p>Share your list size, sending frequency, and expected monthly volume. The team will recommend the correct credit package.</p>
        <div class="mti-actions" style="justify-content:center;margin-top:0;">
            <a class="mti-button mti-button-primary" style="background:#fff;color:var(--mti-dark);" href="{{ route('enquiry') }}">Talk to sales</a>
            <a class="mti-button mti-button-outline" style="background:transparent;border-color:rgba(255,255,255,.35);color:#fff;" href="{{ route('features') }}">Explore features</a>
        </div>
    </section>
</div>
