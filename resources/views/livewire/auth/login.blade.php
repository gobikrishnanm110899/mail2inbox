<div>
    <section class="mx-auto flex min-h-[70vh] max-w-5xl items-center px-6 py-16 lg:px-8">
        <div class="grid w-full gap-10 lg:grid-cols-[0.9fr_1.1fr]">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.32em] text-blue-600">Client Login</p>
                <h1 class="mt-6 font-display text-5xl font-bold text-slate-950">Sign in to your client workspace.</h1>
                <p class="mt-6 text-lg leading-8 text-slate-600">This panel is only for client accounts and client dashboards.</p>
                <div class="mt-8 rounded-[1.8rem] border border-blue-100 bg-white/80 p-5 text-sm text-slate-600 shadow-lg shadow-blue-100/50">
                    <p><span class="font-semibold text-slate-900">Client Demo:</span> email@client.com / 12341234</p>
                </div>
            </div>

            <x-card title="Client access" description="Use your client credentials to manage lists, campaigns, templates, and billing.">
                <form wire:submit="login" class="space-y-5">
                    <div>
                        <label class="text-sm font-medium text-slate-700">Email</label>
                        <input wire:model.live.debounce.350ms="email" type="email" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    @if ($canCreatePassword)
                        <div class="rounded-2xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-sm text-blue-800">
                            This client does not have a password yet. Generate a password with email OTP verification.
                        </div>
                    @endif
                    @if (! $canCreatePassword)
                        <div x-data="{ showPassword: false }">
                            <label class="text-sm font-medium text-slate-700">Password</label>
                            <div class="relative mt-2">
                                <input wire:model="password" x-bind:type="showPassword ? 'text' : 'password'" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 pr-20">
                                <button type="button" x-on:click="showPassword = !showPassword" class="absolute inset-y-0 right-4 flex items-center text-blue-600 hover:text-blue-700" x-bind:aria-label="showPassword ? 'Hide password' : 'Show password'">
                                    <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.477 10.488A3 3 0 0 0 13.5 13.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.953 9.953 0 0 1 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639a10.028 10.028 0 0 1-4.07 5.143M6.228 6.228A10.026 10.026 0 0 0 2.037 11.68c-.07.208-.07.432 0 .64C3.423 16.49 7.36 19.5 12 19.5a9.96 9.96 0 0 0 5.272-1.5" />
                                    </svg>
                                </button>
                            </div>
                            @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <label class="flex items-center gap-3 text-sm text-slate-600">
                            <input wire:model="remember" type="checkbox" class="rounded border-blue-200 text-blue-600 focus:ring-blue-500">
                            Keep me signed in
                        </label>
                        <div>
                            <a href="{{ route('client.password.request') }}" class="text-sm font-semibold text-blue-700 underline">Forgot password?</a>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-3">
                        @if ($canCreatePassword)
                            <button wire:click="createPassword" wire:loading.attr="disabled" wire:target="createPassword" type="button" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200/70 transition hover:bg-blue-700 disabled:cursor-wait disabled:opacity-70">
                                <span wire:loading.remove wire:target="createPassword">Generate password</span>
                                <span wire:loading wire:target="createPassword">Sending OTP</span>
                            </button>
                        @else
                            <x-button type="submit">Client Login</x-button>
                        @endif
                        <x-button href="{{ route('enquiry') }}" variant="secondary">Send Enquiry</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </section>
</div>
