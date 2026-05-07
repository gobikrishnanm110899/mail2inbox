<div>
    <section class="mti-hero-band">
        <div class="mti-container">
            <span class="mti-label">Enquiry</span>
            <h1 class="mti-title" style="margin-top:20px;">Tell us about your organisation and sending volume.</h1>
            <p class="mti-lead">Submit your details and the Eamil team will review your requirement before creating a client account. Include expected monthly volume for large credit uploads or million-scale campaigns.</p>
        </div>
    </section>

    <section class="mti-section">
        <div class="mti-container mti-contact-grid">
            <div>
                <span class="mti-label">Before onboarding</span>
                <h2 class="mti-subtitle" style="font-size:2rem;margin-top:16px;">What helps us review faster.</h2>
                <div class="mti-card-grid" style="grid-template-columns:1fr;margin-top:28px;">
                    <article class="mti-card">
                        <h3>Organisation details</h3>
                        <p>Company name, contact person, business email, and phone number.</p>
                    </article>
                    <article class="mti-card">
                        <h3>Sending requirement</h3>
                        <p>Expected monthly volume, target audience size, and whether you need million-credit support.</p>
                    </article>
                    <article class="mti-card">
                        <h3>Sender setup</h3>
                        <p>Brand names, domains, SMTP requirements, and any existing contact list format.</p>
                    </article>
                </div>
            </div>

            <div class="mti-form-card">
                <h3>New enquiry</h3>
                <p class="mti-lead" style="font-size:.9rem;margin-top:6px;">Share the basic details needed for admin review.</p>

                @if (session('success'))
                    <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;color:#047857;font-weight:800;margin-top:18px;padding:14px 16px;">
                        {{ session('success') }}
                    </div>
                @endif

                <form wire:submit="submit">
                    <div class="mti-form-group">
                        <label>Organisation Name</label>
                        <input wire:model.live="organisation_name" type="text" placeholder="Company or organisation">
                        @error('organisation_name') <p class="mti-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="mti-form-row">
                        <div class="mti-form-group">
                            <label>Contact Name</label>
                            <input wire:model.live="contact_name" type="text" placeholder="Primary contact">
                            @error('contact_name') <p class="mti-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="mti-form-group">
                            <label>Contact Email</label>
                            <input wire:model.live="contact_email" type="email" placeholder="you@company.com">
                            @error('contact_email') <p class="mti-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mti-form-group">
                        <label>Phone</label>
                        <input wire:model.live="phone" type="text" placeholder="+91 98765 43210">
                        @error('phone') <p class="mti-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="mti-form-group">
                        <label>Message</label>
                        <textarea wire:model.live="message" rows="6" placeholder="Mention sending volume, list size, domains, SMTP, or campaign goals"></textarea>
                        @error('message') <p class="mti-error">{{ $message }}</p> @enderror
                    </div>

                    <button class="mti-button mti-button-primary" style="width:100%;margin-top:20px;" type="submit">Send enquiry</button>
                </form>
            </div>
        </div>
    </section>
</div>
