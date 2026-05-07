<div class="space-y-6">
    @if (session('success'))
        <div class="rounded-[1.5rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    <div>
        <h2 class="text-2xl font-bold text-slate-900">Settings</h2>
        <p class="mt-2 text-sm text-slate-600">Manage your client account details and password.</p>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Client Details">
            <form wire:submit="updateProfile" data-confirm="Update your client details?" class="space-y-5">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Name *</label>
                    <input id="name" wire:model.blur="name" type="text" class="mt-2 w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    @error('name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Login email *</label>
                    <input id="email" wire:model.blur="email" type="email" class="mt-2 w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    @error('email') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700">Phone</label>
                    <input id="phone" wire:model.blur="phone" type="text" class="mt-2 w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                    @error('phone') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-500">
                    Save details
                </button>
            </form>
        </x-card>

        <x-card title="Change Password">
            <form wire:submit="updatePassword" data-confirm="Change your login password?" class="space-y-5">
                <div x-data="{ show: false }">
                    <label for="currentPassword" class="block text-sm font-medium text-slate-700">Current password *</label>
                    <div class="relative mt-2">
                        <input id="currentPassword" wire:model.blur="currentPassword" x-bind:type="show ? 'text' : 'password'" class="w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 pr-20 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                        <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-4 flex items-center text-blue-600 hover:text-blue-700" x-bind:aria-label="show ? 'Hide password' : 'Show password'">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.477 10.488A3 3 0 0 0 13.5 13.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.953 9.953 0 0 1 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639a10.028 10.028 0 0 1-4.07 5.143M6.228 6.228A10.026 10.026 0 0 0 2.037 11.68c-.07.208-.07.432 0 .64C3.423 16.49 7.36 19.5 12 19.5a9.96 9.96 0 0 0 5.272-1.5" />
                            </svg>
                        </button>
                    </div>
                    @error('currentPassword') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }">
                    <label for="password" class="block text-sm font-medium text-slate-700">New password *</label>
                    <div class="relative mt-2">
                        <input id="password" wire:model.blur="password" x-bind:type="show ? 'text' : 'password'" class="w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 pr-20 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                        <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-4 flex items-center text-blue-600 hover:text-blue-700" x-bind:aria-label="show ? 'Hide password' : 'Show password'">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.477 10.488A3 3 0 0 0 13.5 13.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.953 9.953 0 0 1 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639a10.028 10.028 0 0 1-4.07 5.143M6.228 6.228A10.026 10.026 0 0 0 2.037 11.68c-.07.208-.07.432 0 .64C3.423 16.49 7.36 19.5 12 19.5a9.96 9.96 0 0 0 5.272-1.5" />
                            </svg>
                        </button>
                    </div>
                    @error('password') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }">
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm new password *</label>
                    <div class="relative mt-2">
                        <input id="password_confirmation" wire:model.blur="password_confirmation" x-bind:type="show ? 'text' : 'password'" class="w-full rounded-2xl border border-blue-200 bg-blue-50/60 px-4 py-3 pr-20 text-slate-900 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-200">
                        <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-4 flex items-center text-blue-600 hover:text-blue-700" x-bind:aria-label="show ? 'Hide password' : 'Show password'">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.477 10.488A3 3 0 0 0 13.5 13.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.953 9.953 0 0 1 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639a10.028 10.028 0 0 1-4.07 5.143M6.228 6.228A10.026 10.026 0 0 0 2.037 11.68c-.07.208-.07.432 0 .64C3.423 16.49 7.36 19.5 12 19.5a9.96 9.96 0 0 0 5.272-1.5" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition hover:bg-indigo-500">
                    Update password
                </button>
            </form>
        </x-card>
    </div>
</div>
