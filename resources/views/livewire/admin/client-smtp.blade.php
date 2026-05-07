<div class="space-y-6">
    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">SMTP Settings</h2>
        </div>
        <a href="{{ route('admin.clients') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
            </svg>
            Back to Clients
        </a>
    </div>

    <section class="rounded-[2rem] border border-blue-200/50 bg-white shadow-lg shadow-blue-100/30">
        <div class="border-b border-blue-100 px-6 py-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">SMTP Configuration</h3>
                </div>
                <span class="rounded-full {{ $smtpCredential ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }} px-3 py-1 text-xs font-semibold">
                    {{ $smtpCredential ? 'Configured' : 'Not configured' }}
                </span>
            </div>
        </div>

        @if ($smtpCredential)
            <div class="border-b border-blue-100 px-6 py-5">
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4">
                    <p class="font-semibold text-slate-900">{{ $smtpCredential->host }}:{{ $smtpCredential->port }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $smtpCredential->username ?: $smtpCredential->from_address }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ strtoupper($smtpCredential->encryption ?: 'none') }}</p>
                </div>
            </div>
        @endif

        <div class="p-6">
            <form wire:submit="saveSmtpCredential" data-confirm="Save common SMTP settings for all clients?" class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700">SMTP Host *</label>
                    <input wire:model="smtpHost" type="text" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="smtp.gmail.com">
                    @error('smtpHost') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Port *</label>
                    <input wire:model="smtpPort" type="number" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="587">
                    @error('smtpPort') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">SMTP Email *</label>
                    <input wire:model="smtpEmail" type="email" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="you@gmail.com">
                    @error('smtpEmail') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">App Password *</label>
                    <input wire:model="smtpPassword" type="password" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                    <p class="mt-1 text-xs text-slate-500">Leave blank to keep the existing password.</p>
                    @error('smtpPassword') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Encryption *</label>
                    <select wire:model="smtpEncryption" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                    </select>
                    @error('smtpEncryption') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2 border-t border-blue-100 pt-6"></div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">IMAP Host *</label>
                    <input wire:model="imapHost" type="text" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="imap.gmail.com">
                    @error('imapHost') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">IMAP Port *</label>
                    <input wire:model="imapPort" type="number" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="993">
                    @error('imapPort') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">IMAP Email *</label>
                    <input wire:model="imapEmail" type="email" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                    @error('imapEmail') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">IMAP App Password *</label>
                    <input wire:model="imapPassword" type="password" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                    <p class="mt-1 text-xs text-slate-500">Leave blank to keep the existing IMAP password.</p>
                    @error('imapPassword') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">IMAP Encryption *</label>
                    <select wire:model="imapEncryption" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400">
                        <option value="ssl">SSL</option>
                        <option value="tls">TLS</option>
                        <option value="none">None</option>
                    </select>
                    @error('imapEncryption') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">IMAP Folder *</label>
                    <input wire:model="imapFolder" type="text" class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:border-blue-400" placeholder="INBOX">
                    @error('imapFolder') <span class="mt-1 text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div class="flex items-end">
                    <button type="submit" class="rounded-full bg-blue-600 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700">Save SMTP</button>
                </div>
            </form>
        </div>
    </section>
</div>
