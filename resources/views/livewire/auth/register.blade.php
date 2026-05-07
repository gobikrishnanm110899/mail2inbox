<section class="mx-auto flex min-h-[70vh] max-w-5xl items-center px-6 py-16 lg:px-8">
    <div class="grid w-full gap-10 lg:grid-cols-[0.9fr_1.1fr]">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.32em] text-blue-600">Register</p>
            <h1 class="mt-6 font-display text-5xl font-bold text-slate-950">Create your account.</h1>
            <p class="mt-5 max-w-xl text-base leading-7 text-slate-600">
                Branch workspaces are created after login. Registration only needs your organisation name, contact email, and password. Branch details are collected inside the client panel.
            </p>
        </div>

        <x-card title="Account Details">
            <form wire:submit="register" class="space-y-5">
                <div>
                    <label class="text-sm font-medium text-slate-700">Organisation Name</label>
                    <input wire:model.live="name" type="text" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700">Contact Email</label>
                    <input wire:model.live="email" type="email" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700">Phone Number</label>
                    <input wire:model.live="phone" type="tel" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                    @error('phone') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div x-data="{ showPassword: false }">
                        <label class="text-sm font-medium text-slate-700">Password</label>
                        <div class="relative mt-2">
                            <input wire:model.live="password" x-bind:type="showPassword ? 'text' : 'password'" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 pr-20">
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
                    <div x-data="{ showPassword: false }">
                        <label class="text-sm font-medium text-slate-700">Confirm Password</label>
                        <div class="relative mt-2">
                            <input wire:model.live="password_confirmation" x-bind:type="showPassword ? 'text' : 'password'" class="w-full rounded-2xl border-blue-200 bg-blue-50/60 pr-20">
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
                    </div>
                </div>

                <x-button type="submit">Create account</x-button>
            </form>
        </x-card>
    </div>
</section>
