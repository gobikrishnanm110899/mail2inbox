<div>
    <section class="mx-auto flex min-h-[70vh] max-w-5xl items-center px-6 py-16 lg:px-8">
        <div class="grid w-full gap-10 lg:grid-cols-[0.9fr_1.1fr]">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.32em] text-blue-600">Verify OTP</p>
                <h1 class="mt-6 font-display text-5xl font-bold text-slate-950">Enter the 6 digit code.</h1>
                <p class="mt-6 text-lg leading-8 text-slate-600">We sent the OTP to {{ $email }}. The code expires in 10 minutes.</p>
            </div>

            <x-card title="OTP Verification" description="Verify your email before setting a new password.">
                <form wire:submit="verifyOtp" class="space-y-5">
                    <div>
                        <label for="otp" class="text-sm font-medium text-slate-700">6 digit OTP</label>
                        <input id="otp" wire:model.blur="otp" type="text" inputmode="numeric" maxlength="6" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60 text-center text-2xl font-bold tracking-[0.4em]">
                        @error('otp') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <x-button type="submit">Verify OTP</x-button>
                        <x-button href="{{ route('client.password.request') }}" variant="secondary">Resend OTP</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </section>
</div>
