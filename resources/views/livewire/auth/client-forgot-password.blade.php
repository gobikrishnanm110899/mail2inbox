<div>
    <section class="mx-auto flex min-h-[70vh] max-w-5xl items-center px-6 py-16 lg:px-8">
        <div class="grid w-full gap-10 lg:grid-cols-[0.9fr_1.1fr]">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.32em] text-blue-600">Forgot Password</p>
                <h1 class="mt-6 font-display text-5xl font-bold text-slate-950">Reset your client password.</h1>
                <p class="mt-6 text-lg leading-8 text-slate-600">Enter your registered client email. We will send a 6 digit OTP to verify your account.</p>
            </div>

            <x-card title="Send OTP" description="Use the email address connected to your client account.">
                @if (session('success'))
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                        {{ session('success') }}
                    </div>
                @endif

                <form wire:submit="sendOtp" class="space-y-5">
                    <div>
                        <label for="email" class="text-sm font-medium text-slate-700">Client email</label>
                        <input id="email" wire:model.blur="email" type="email" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <x-button type="submit">Send OTP</x-button>
                        <x-button href="{{ route('client.login') }}" variant="secondary">Back to login</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </section>
</div>
