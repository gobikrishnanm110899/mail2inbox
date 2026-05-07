@php
    $isEditing = $templateId !== null;
@endphp

<div class="space-y-6">
    @if (session('success'))
        <div class="rounded-[1.5rem] border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-700 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-[1.5rem] border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    <div>
        <x-card :eyebrow="$isEditing ? 'Template Editor' : 'New Template'" :title="$isEditing ? 'Edit Email Template' : 'Create Email Template'">
            <form wire:submit="saveTemplate" data-confirm="{{ $isEditing ? 'Save changes to this template?' : 'Create this template?' }}" class="space-y-6">
                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-slate-700">Template name</label>
                        <input wire:model.live.debounce.400ms="title" type="text" maxlength="255" value="{{ $title }}" placeholder="April product launch" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        @error('title') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium text-slate-700">Subject line</label>
                        <input wire:model.live.debounce.400ms="subject" type="text" maxlength="255" value="{{ $subject }}" placeholder="Hello {{ $sampleTokens['name'] }}" class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60">
                        @error('subject') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-4" data-template-editor-root>
                    <textarea wire:model="body" data-template-editor-source rows="18" class="hidden" aria-hidden="true">{{ $body }}</textarea>
                    <input type="file" accept="image/png,image/jpeg,image/jpg,image/gif,image/webp" data-template-image-upload class="hidden">

                    <div class="space-y-4">
                        <div class="space-y-4">
                            <div class="overflow-hidden rounded-[1.7rem] border border-blue-200 bg-white shadow-lg shadow-blue-100/50">
                                <div class="border-b border-blue-100 bg-gradient-to-r from-blue-50 via-white to-cyan-50 px-4 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" data-template-snippet="token" data-template-snippet-value="{{ $sampleTokens['name'] }}" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-100">
                                            Insert {{ $sampleTokens['name'] }}
                                        </button>
                                        <button type="button" data-template-snippet="token" data-template-snippet-value="{{ $sampleTokens['email'] }}" class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-100">
                                            Insert {{ $sampleTokens['email'] }}
                                        </button>
                                        <button type="button" data-template-snippet="cta" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Insert button
                                        </button>
                                        <button type="button" data-template-snippet="link" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Insert link
                                        </button>
                                        <button type="button" data-template-snippet="two-column" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Insert 2 columns
                                        </button>
                                        <button type="button" data-template-snippet="upload-image" class="inline-flex rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-50">
                                            Upload image
                                        </button>
                                        <button type="button" data-template-snippet="embed-image" class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-100">
                                            Embed image
                                        </button>
                                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                                            Unsubscribe link auto-added
                                        </span>
                                    </div>
                                </div>

                                <div class="template-editor-shell p-3" wire:ignore>
                                    <textarea id="template-rte-editor-{{ $templateId ?? 'new' }}" data-template-editor></textarea>
                                </div>
                            </div>

                            <div data-template-editor-status class="hidden rounded-2xl border px-4 py-3 text-sm"></div>

                            @error('body') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror

                            <div class="rounded-[1.4rem] border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-800">
                                Every saved template includes a mandatory unsubscribe link. The final email replaces it with a secure recipient-specific unsubscribe URL.
                            </div>

                            <div class="fixed inset-0 z-[90] hidden items-center justify-center px-4 py-6 pointer-events-none" data-template-crop-modal>
                                <div class="relative pointer-events-auto flex w-full max-w-5xl flex-col overflow-hidden rounded-[1.4rem] border border-blue-100 bg-white shadow-xl shadow-blue-200/50">
                                    <button type="button" data-template-crop-close class="absolute right-3 top-3 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 bg-white text-xl text-slate-400 transition hover:border-blue-200 hover:text-blue-700">&times;</button>

                                    <div class="grid gap-5 p-4 pt-14 lg:grid-cols-[minmax(0,1fr)_14rem]">
                                        <div class="space-y-4">
                                            <div class="template-crop-stage flex min-h-[340px] items-center justify-center overflow-hidden rounded-[1.4rem] border border-blue-100 bg-slate-950/95 p-4">
                                                <img data-template-crop-image alt="Crop preview" class="max-h-[56vh] max-w-full">
                                            </div>

                                            <div data-template-crop-feedback class="hidden rounded-2xl border px-4 py-3 text-sm"></div>
                                        </div>

                                        <div class="space-y-5">
                                            <div class="rounded-[1.4rem] border border-blue-100 bg-blue-50/55 p-4">
                                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Aspect Ratio</p>
                                                <div class="mt-3 grid grid-cols-2 gap-2">
                                                    <button type="button" data-template-crop-ratio="free" class="rounded-xl border border-blue-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">Free</button>
                                                    <button type="button" data-template-crop-ratio="1.7777777778" class="rounded-xl border border-blue-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">16:9</button>
                                                    <button type="button" data-template-crop-ratio="1" class="rounded-xl border border-blue-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">1:1</button>
                                                    <button type="button" data-template-crop-ratio="0.8" class="rounded-xl border border-blue-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">4:5</button>
                                                </div>
                                            </div>

                                            <div class="rounded-[1.4rem] border border-cyan-100 bg-cyan-50/55 p-4">
                                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">Adjust</p>
                                                <div class="mt-3 grid grid-cols-3 gap-2">
                                                    <button type="button" data-template-crop-zoom-out class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Zoom -</button>
                                                    <button type="button" data-template-crop-reset class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Reset</button>
                                                    <button type="button" data-template-crop-zoom-in class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Zoom +</button>
                                                </div>
                                            </div>

                                            <div class="rounded-[1.4rem] border border-emerald-100 bg-emerald-50/55 p-4">
                                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Image Position</p>
                                                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                    <button type="button" data-template-crop-align="left" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Left</button>
                                                    <button type="button" data-template-crop-align="left-center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Left Center</button>
                                                    <button type="button" data-template-crop-align="center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Center</button>
                                                    <button type="button" data-template-crop-align="right-center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Right Center</button>
                                                    <button type="button" data-template-crop-align="right" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Right</button>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="flex flex-wrap justify-end gap-3 border-t border-blue-100 px-5 py-4">
                                        <x-button type="button" variant="secondary" data-template-crop-close>Cancel</x-button>
                                        <x-button type="button" variant="secondary" data-template-crop-embed>Insert embedded image</x-button>
                                        <x-button type="button" data-template-crop-save>Upload cropped image</x-button>
                                    </div>
                                </div>
                            </div>

                            <div class="fixed inset-0 z-[95] hidden items-center justify-center px-4 py-6 pointer-events-none" data-template-image-modal>
                                <div class="relative pointer-events-auto flex w-full max-w-3xl flex-col overflow-hidden rounded-[1.4rem] border border-blue-100 bg-white shadow-xl shadow-blue-200/50">
                                    <div class="border-b border-blue-100 bg-gradient-to-r from-blue-50 via-white to-cyan-50 px-5 py-4">
                                        <div class="flex items-start justify-between gap-4">
                                            <div>
                                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Image Settings</p>
                                                <h3 class="mt-2 text-xl font-bold text-slate-950">Edit selected image</h3>
                                            </div>
                                            <button type="button" data-template-image-close class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 text-xl text-slate-400 transition hover:border-blue-200 hover:text-blue-700">&times;</button>
                                        </div>
                                    </div>

                                    <div class="grid gap-5 p-4 lg:grid-cols-[minmax(0,1fr)_14rem]">
                                        <div class="space-y-4">
                                            <div class="flex min-h-[260px] items-center justify-center overflow-hidden rounded-[1.4rem] border border-blue-100 bg-slate-950/95 p-4">
                                                <img data-template-image-preview alt="Selected image preview" class="max-h-[40vh] max-w-full rounded-[1.2rem]">
                                            </div>

                                            <div data-template-image-feedback class="hidden rounded-2xl border px-4 py-3 text-sm"></div>
                                        </div>

                                        <div class="space-y-5">
                                            <div class="rounded-[1.4rem] border border-emerald-100 bg-emerald-50/55 p-4">
                                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Image Position</p>
                                                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                    <button type="button" data-template-image-align="left" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Left</button>
                                                    <button type="button" data-template-image-align="left-center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Left Center</button>
                                                    <button type="button" data-template-image-align="center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Center</button>
                                                    <button type="button" data-template-image-align="right-center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Right Center</button>
                                                    <button type="button" data-template-image-align="right" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Right</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-blue-100 px-5 py-4">
                                        <div class="flex flex-wrap gap-3">
                                            <x-button type="button" variant="secondary" data-template-image-replace>Replace image</x-button>
                                            <x-button type="button" variant="secondary" data-template-image-remove>Remove image</x-button>
                                        </div>
                                        <div class="flex flex-wrap gap-3">
                                            <x-button type="button" variant="secondary" data-template-image-close>Cancel</x-button>
                                            <x-button type="button" data-template-image-save>Save image</x-button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="fixed inset-0 z-[92] hidden items-center justify-center px-4 py-6 pointer-events-none" data-template-url-image-modal>
                                <div class="relative pointer-events-auto flex w-full max-w-xl flex-col overflow-hidden rounded-[1.4rem] border border-blue-100 bg-white shadow-xl shadow-blue-200/50">
                                    <button type="button" data-template-url-image-close class="absolute right-3 top-3 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 bg-white text-xl text-slate-400 transition hover:border-blue-200 hover:text-blue-700">&times;</button>

                                    <div class="space-y-4 p-4 pt-14">
                                        <input type="url" data-template-url-image-input class="w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="Paste image URL or Google Drive link">

                                        <div class="rounded-[1.4rem] border border-emerald-100 bg-emerald-50/55 p-4">
                                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                <button type="button" data-template-url-image-align="left" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Left</button>
                                                <button type="button" data-template-url-image-align="left-center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Left Center</button>
                                                <button type="button" data-template-url-image-align="center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Center</button>
                                                <button type="button" data-template-url-image-align="right-center" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Right Center</button>
                                                <button type="button" data-template-url-image-align="right" class="rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">Right</button>
                                            </div>
                                        </div>

                                        <div data-template-url-image-feedback class="hidden rounded-2xl border px-4 py-3 text-sm"></div>

                                        <div class="flex flex-wrap justify-end gap-3 border-t border-blue-100 pt-4">
                                            <x-button type="button" variant="secondary" data-template-url-image-close>Cancel</x-button>
                                            <x-button type="button" data-template-url-image-save>Insert image</x-button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="fixed inset-0 z-[96] hidden items-center justify-center px-4 py-6 pointer-events-none" data-template-link-modal>
                                <div class="relative pointer-events-auto flex w-full max-w-xl flex-col overflow-hidden rounded-[1.4rem] border border-blue-100 bg-white shadow-xl shadow-blue-200/50">
                                    <button type="button" data-template-link-close class="absolute right-3 top-3 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 bg-white text-xl text-slate-400 transition hover:border-blue-200 hover:text-blue-700">&times;</button>

                                    <div class="space-y-4 p-5 pt-14">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Text Link</p>
                                            <h3 class="mt-2 text-xl font-bold text-slate-950">Add link text and destination</h3>
                                        </div>

                                        <label class="block text-sm font-medium text-slate-700">
                                            Link text
                                            <input type="text" data-template-link-label class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="Read more">
                                        </label>

                                        <label class="block text-sm font-medium text-slate-700">
                                            Link URL
                                            <input type="url" data-template-link-url class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="https://example.com">
                                        </label>

                                        <div data-template-link-feedback class="hidden rounded-2xl border px-4 py-3 text-sm"></div>

                                        <div class="flex flex-wrap justify-end gap-3 border-t border-blue-100 pt-4">
                                            <x-button type="button" variant="secondary" data-template-link-close>Cancel</x-button>
                                            <x-button type="button" data-template-link-save>Insert link</x-button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="fixed inset-0 z-[97] hidden items-center justify-center px-4 py-6 pointer-events-none" data-template-button-modal>
                                <div class="relative pointer-events-auto flex w-full max-w-2xl flex-col overflow-hidden rounded-[1.4rem] border border-blue-100 bg-white shadow-xl shadow-blue-200/50">
                                    <button type="button" data-template-button-close class="absolute right-3 top-3 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-blue-100 bg-white text-xl text-slate-400 transition hover:border-blue-200 hover:text-blue-700">&times;</button>

                                    <div class="space-y-5 p-5 pt-14">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Button Link</p>
                                            <h3 class="mt-2 text-xl font-bold text-slate-950">Add button name, link, and color</h3>
                                        </div>

                                        <div class="grid gap-4 md:grid-cols-2">
                                            <label class="block text-sm font-medium text-slate-700">
                                                Button name
                                                <input type="text" data-template-button-label class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="Get started">
                                            </label>

                                            <label class="block text-sm font-medium text-slate-700">
                                                Button URL
                                                <input type="url" data-template-button-url class="mt-2 w-full rounded-2xl border-blue-200 bg-blue-50/60" placeholder="https://example.com">
                                            </label>
                                        </div>

                                        <div class="rounded-[1.4rem] border border-blue-100 bg-blue-50/55 p-4">
                                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Choose button color</p>
                                            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                                                <button type="button" data-template-button-color="#2563eb" class="rounded-xl border border-blue-300 bg-blue-600 px-3 py-3 text-sm font-semibold text-white transition hover:ring-2 hover:ring-blue-200">Blue</button>
                                                <button type="button" data-template-button-color="#059669" class="rounded-xl border border-emerald-300 bg-emerald-600 px-3 py-3 text-sm font-semibold text-white transition hover:ring-2 hover:ring-emerald-200">Green</button>
                                                <button type="button" data-template-button-color="#dc2626" class="rounded-xl border border-rose-300 bg-rose-600 px-3 py-3 text-sm font-semibold text-white transition hover:ring-2 hover:ring-rose-200">Red</button>
                                                <button type="button" data-template-button-color="#ea580c" class="rounded-xl border border-orange-300 bg-orange-600 px-3 py-3 text-sm font-semibold text-white transition hover:ring-2 hover:ring-orange-200">Orange</button>
                                                <button type="button" data-template-button-color="#0f172a" class="rounded-xl border border-slate-300 bg-slate-900 px-3 py-3 text-sm font-semibold text-white transition hover:ring-2 hover:ring-slate-200">Dark</button>
                                                <button type="button" data-template-button-color="#7c3aed" class="rounded-xl border border-violet-300 bg-violet-600 px-3 py-3 text-sm font-semibold text-white transition hover:ring-2 hover:ring-violet-200">Violet</button>
                                            </div>
                                            <label class="mt-4 block text-sm font-medium text-slate-700">
                                                Custom color
                                                <input type="color" data-template-button-custom-color value="#2563eb" class="mt-2 h-11 w-24 rounded-xl border border-blue-200 bg-white p-1">
                                            </label>
                                        </div>

                                        <div class="rounded-[1.4rem] border border-cyan-100 bg-cyan-50/55 p-4">
                                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-cyan-700">Button position</p>
                                            <div class="mt-3 grid gap-2 sm:grid-cols-5">
                                                <button type="button" data-template-button-position="left" class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Left</button>
                                                <button type="button" data-template-button-position="left-center" class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Left center</button>
                                                <button type="button" data-template-button-position="center" class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Center</button>
                                                <button type="button" data-template-button-position="right-center" class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Right center</button>
                                                <button type="button" data-template-button-position="right" class="rounded-xl border border-cyan-100 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-cyan-300 hover:bg-cyan-50">Right</button>
                                            </div>
                                        </div>

                                        <div data-template-button-feedback class="hidden rounded-2xl border px-4 py-3 text-sm"></div>

                                        <div class="flex flex-wrap justify-end gap-3 border-t border-blue-100 pt-4">
                                            <x-button type="button" variant="secondary" data-template-button-close>Cancel</x-button>
                                            <x-button type="button" data-template-button-save>Insert button</x-button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-button type="submit" wire:loading.attr="disabled">{{ $isEditing ? 'Save template' : 'Create template' }}</x-button>
                    <x-button :href="route('client.templates')" variant="secondary">Back to template list</x-button>
                    @if ($isEditing)
                        <x-button :href="route('client.templates.create')" variant="secondary">Create another</x-button>
                    @endif
                </div>
            </form>
        </x-card>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<style>
    .template-editor-shell .tox-tinymce {
        border: 0;
        border-radius: 0 0 1.5rem 1.5rem;
        overflow: hidden;
    }

    .template-editor-shell .tox-editor-header {
        border-bottom: 1px solid #dbeafe;
        box-shadow: none;
    }

    .template-editor-shell .tox-statusbar {
        border-top: 1px solid #e0f2fe;
    }

    .template-crop-stage .cropper-container {
        max-width: 100%;
    }

    .template-crop-stage .cropper-bg {
        background-image:
            linear-gradient(45deg, rgba(255, 255, 255, 0.06) 25%, transparent 25%, transparent 75%, rgba(255, 255, 255, 0.06) 75%, rgba(255, 255, 255, 0.06)),
            linear-gradient(45deg, rgba(255, 255, 255, 0.06) 25%, transparent 25%, transparent 75%, rgba(255, 255, 255, 0.06) 75%, rgba(255, 255, 255, 0.06));
        background-position: 0 0, 10px 10px;
        background-size: 20px 20px;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tinymce@8/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(() => {
    const ROOT_SELECTOR = '[data-template-editor-root]';
    const EDITOR_SELECTOR = '[data-template-editor]';
    const SOURCE_SELECTOR = '[data-template-editor-source]';
    const STATUS_SELECTOR = '[data-template-editor-status]';
    const SNIPPET_SELECTOR = '[data-template-snippet]';
    const UPLOAD_INPUT_SELECTOR = '[data-template-image-upload]';
    const CROP_MODAL_SELECTOR = '[data-template-crop-modal]';
    const IMAGE_UPLOAD_URL = @json(route('client.templates.images.store'));
    const CSRF_TOKEN = @json(csrf_token());
    const MERGE_TOKENS = {
        name: '{{ $sampleTokens['name'] }}',
        email: '{{ $sampleTokens['email'] }}',
    };

    const escapeHtml = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll("'", '&#39;')
        .replaceAll('"', '&quot;');

    const deriveAltFromFilename = (value) => String(value || 'Image')
        .replace(/\.[^.]+$/, '')
        .replace(/[-_]+/g, ' ')
        .trim() || 'Image';

    const sanitizeFileName = (value) => String(value || 'image')
        .replace(/\.[^.]+$/, '')
        .replace(/[^a-z0-9_-]+/gi, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '')
        || 'image';

    const canvasToBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
                return;
            }

            reject(new Error('Could not prepare the cropped image.'));
        }, type, quality);
    });

    const findComponentElement = (root) => {
        let componentElement = root || null;

        while (componentElement && !(componentElement instanceof HTMLElement && componentElement.getAttributeNames().includes('wire:id'))) {
            componentElement = componentElement.parentElement;
        }

        return componentElement || null;
    };

    const findComponent = (root) => {
        const componentElement = findComponentElement(root);
        const componentId = componentElement ? componentElement.getAttribute('wire:id') : null;

        if (!window.Livewire || !componentId) {
            return null;
        }

        return window.Livewire.find(componentId);
    };

    const readSnapshotValue = (root, property) => {
        const componentElement = findComponentElement(root);
        const snapshot = componentElement ? componentElement.getAttribute('wire:snapshot') : null;
        if (!snapshot) {
            return '';
        }

        try {
            const payload = JSON.parse(snapshot);
            const value = payload && payload.data && Object.prototype.hasOwnProperty.call(payload.data, property)
                ? payload.data[property]
                : '';

            return typeof value === 'string' ? value : '';
        } catch {
            return '';
        }
    };

    const readComponentValue = (root, property) => {
        const component = findComponent(root);
        if (!component) {
            return '';
        }

        try {
            if (typeof component.get === 'function') {
                const value = component.get(property, false);
                return typeof value === 'string' ? value : '';
            }

            if (typeof component.$get === 'function') {
                const value = component.$get(property, false);
                return typeof value === 'string' ? value : '';
            }
        } catch {
            return '';
        }

        return '';
    };

    const resolveBoundValue = (root, field, property) => {
        const candidates = [
            readComponentValue(root, property),
            field ? field.value : '',
            field ? field.defaultValue : '',
            field ? field.textContent : '',
            readSnapshotValue(root, property),
        ];

        const match = candidates.find((value) => typeof value === 'string' && value.trim() !== '');

        return typeof match === 'string' ? match : '';
    };

    const setStatus = (root, message = '', tone = 'info') => {
        const panel = root.querySelector(STATUS_SELECTOR);
        if (!panel) {
            return;
        }

        if (message === '') {
            panel.textContent = '';
            panel.className = 'hidden rounded-2xl border px-4 py-3 text-sm';
            return;
        }

        const tones = {
            info: 'rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700',
            success: 'rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700',
            error: 'rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700',
        };

        panel.textContent = message;
        panel.className = tones[tone] || tones.info;
    };

    const normalizeButtonColor = (value) => /^#[0-9a-f]{6}$/i.test(String(value || '').trim())
        ? String(value).trim()
        : '#2563eb';

    const resolveButtonPosition = (value) => {
        const normalized = String(value || '').trim();

        return ['left', 'left-center', 'center', 'right-center', 'right'].includes(normalized)
            ? normalized
            : 'center';
    };

    const buttonWrapperStyle = (position = 'center') => {
        switch (resolveButtonPosition(position)) {
            case 'left':
                return 'margin:0 0 16px;text-align:left;';
            case 'left-center':
                return 'margin:0 0 16px;text-align:left;padding-left:25%;';
            case 'right-center':
                return 'margin:0 0 16px;text-align:right;padding-right:25%;';
            case 'right':
                return 'margin:0 0 16px;text-align:right;';
            default:
                return 'margin:0 0 16px;text-align:center;';
        }
    };

    const buildCtaSnippet = (label = 'Call to action', url = 'https://', color = '#2563eb', position = 'center') => {
        const normalizedUrl = normalizeLinkUrl(url);
        const safeColor = normalizeButtonColor(color);
        const safeLabel = String(label || '').trim() || 'Call to action';
        const safePosition = resolveButtonPosition(position);

        return [
            "<p data-template-button-wrap='1' data-template-button-position='" + escapeHtml(safePosition) + "' style='" + buttonWrapperStyle(safePosition) + "'>",
            "<a href='" + escapeHtml(normalizedUrl || 'https://') + "' target='_blank' rel='noopener noreferrer' data-template-button='1' data-template-button-color='" + escapeHtml(safeColor) + "' data-template-button-position='" + escapeHtml(safePosition) + "' style='display:inline-block;background:" + escapeHtml(safeColor) + ";color:#ffffff;padding:12px 24px;border-radius:9999px;text-decoration:none;font-weight:700;'>" + escapeHtml(safeLabel) + "</a>",
            '</p>',
        ].join('');
    };

    const buildTextLinkSnippet = (label = 'Read more', url = 'https://') => {
        const normalizedUrl = normalizeLinkUrl(url);
        const safeLabel = String(label || '').trim() || 'Read more';

        return "<a href='" + escapeHtml(normalizedUrl || 'https://') + "' target='_blank' rel='noopener noreferrer' data-template-link='1' style='color:#2563eb;text-decoration:underline;font-weight:700;'>" + escapeHtml(safeLabel) + '</a>';
    };

    const buildDividerSnippet = () => {
        return "<hr style='border:0;border-top:1px solid #cbd5e1;margin:24px 0;'>";
    };

    const buildSpacerSnippet = () => {
        return "<div style='height:24px;line-height:24px;font-size:24px;'>&nbsp;</div>";
    };

    const buildTwoColumnSnippet = () => {
        return [
            "<table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0' style='width:100%;border-collapse:collapse;margin:16px 0;'>",
            '<tr>',
            "<td width='50%' style='width:50%;padding:0 12px 0 0;vertical-align:top;'>",
            "<p style='margin:0 0 12px;font-weight:700;'>Left column</p>",
            "<p style='margin:0;'>Write the first block of content here.</p>",
            '</td>',
            "<td width='50%' style='width:50%;padding:0 0 0 12px;vertical-align:top;'>",
            "<p style='margin:0 0 12px;font-weight:700;'>Right column</p>",
            "<p style='margin:0;'>Write the second block of content here.</p>",
            '</td>',
            '</tr>',
            '</table>',
        ].join('');
    };

    const buildSignatureSnippet = () => {
        return [
            "<p style='margin:24px 0 8px;'>Best regards,</p>",
            "<p style='margin:0;font-weight:700;'>Your Team</p>",
            "<p style='margin:8px 0 0;color:#64748b;'>Reply to " + escapeHtml(MERGE_TOKENS.email) + " if you need help.</p>",
        ].join('');
    };

    const resolveImageAlignment = (value) => {
        if (['left', 'left-center', 'center', 'right-center', 'right'].includes(value)) {
            return value;
        }

        return 'center';
    };

    const normalizeLinkUrl = (value) => {
        const trimmed = String(value || '').trim();
        if (trimmed === '') {
            return '';
        }

        if (/^(https?:|mailto:|tel:|#|\/\/)/i.test(trimmed)) {
            return trimmed;
        }

        return 'https://' + trimmed.replace(/^\/+/, '');
    };

    const normalizeImageSourceUrl = (value) => {
        const normalized = normalizeLinkUrl(value);
        if (normalized === '') {
            return '';
        }

        if (/drive\.google\.com/i.test(normalized)) {
            let match = normalized.match(/\/file\/d\/([^/?]+)/i);
            if (match) {
                return 'https://drive.google.com/uc?export=view&id=' + match[1];
            }

            match = normalized.match(/[?&]id=([^&]+)/i);
            if (match) {
                return 'https://drive.google.com/uc?export=view&id=' + match[1];
            }
        }

        return normalized;
    };

    const imageLayoutStyles = (alignment = 'center', width = '') => {
        const normalized = resolveImageAlignment(alignment);
        const normalizedWidth = String(width || '').trim();
        const widthStyle = normalizedWidth !== ''
            ? "width:" + normalizedWidth + ";max-width:" + normalizedWidth + ";"
            : 'max-width:100%;';

        const layouts = {
            left: {
                wrapper: 'margin:0;text-align:left;',
                image: "display:block;" + widthStyle + "height:auto;border-radius:18px;margin:0;",
            },
            'left-center': {
                wrapper: 'margin:0;text-align:center;',
                image: "display:block;" + widthStyle + "height:auto;border-radius:18px;margin:0 auto;",
            },
            center: {
                wrapper: 'margin:0 0 16px;text-align:center;clear:both;',
                image: "display:block;" + widthStyle + "height:auto;border-radius:18px;margin-left:auto;margin-right:auto;",
            },
            'right-center': {
                wrapper: 'margin:0;text-align:center;',
                image: "display:block;" + widthStyle + "height:auto;border-radius:18px;margin:0 auto;",
            },
            right: {
                wrapper: 'margin:0;text-align:right;',
                image: "display:block;" + widthStyle + "height:auto;border-radius:18px;margin-left:auto;margin-right:0;",
            },
        };

        return layouts[normalized] || layouts.center;
    };

    const buildImageMarkup = (url, alt, alignment = 'center', linkUrl = '', width = '') => {
        const styles = imageLayoutStyles(alignment, width);
        const normalizedAlignment = resolveImageAlignment(alignment);
        const normalizedLink = normalizeLinkUrl(linkUrl);
        const imageHtml = "<img src='" + escapeHtml(url) + "' alt='" + escapeHtml(alt) + "' data-template-image='1' data-template-image-align='" + escapeHtml(normalizedAlignment) + "' draggable='true' style='" + styles.image + "'>";

        if (normalizedLink === '') {
            return imageHtml;
        }

        return "<a href='" + escapeHtml(normalizedLink) + "' target='_blank' rel='noopener noreferrer' style='display:inline-block;text-decoration:none;border:0;'>" + imageHtml + "</a>";
    };

    const buildImageTextBlock = (url, alt, alignment = 'center', linkUrl = '', width = '') => {
        const normalizedAlignment = resolveImageAlignment(alignment);
        const imageAlign = normalizedAlignment === 'right' ? 'right' : normalizedAlignment === 'left' ? 'left' : 'center';
        const imageCell = [
            "<td width='44%' style='width:44%;padding:0;vertical-align:top;'>",
            "<div style='text-align:" + imageAlign + ";'>",
            buildImageMarkup(url, alt, normalizedAlignment, linkUrl, width),
            '</div>',
            '</td>',
        ].join('');
        const textCell = [
            "<td width='56%' style='width:56%;padding:0 0 0 20px;vertical-align:top;'>",
            "<p style='margin:0;'>Write text here.</p>",
            '</td>',
        ].join('');

        const rowCells = (normalizedAlignment === 'right' || normalizedAlignment === 'right-center')
            ? textCell + "<td style='width:20px;padding:0;'>&nbsp;</td>" + imageCell
            : imageCell + "<td style='width:20px;padding:0;'>&nbsp;</td>" + textCell;

        return [
            "<table width='100%' cellpadding='0' cellspacing='0' border='0' data-template-image-block='1' style='width:100%;border-collapse:collapse;margin:0 0 16px;'>",
            '<tr>',
            rowCells,
            '</tr>',
            '</table>',
        ].join('');
    };

    const buildImageSnippet = (url, alt, alignment = 'center', linkUrl = '', width = '') => {
        const normalizedAlignment = resolveImageAlignment(alignment);

        if (normalizedAlignment === 'center') {
            const styles = imageLayoutStyles(normalizedAlignment, width);
            return "<div style='" + styles.wrapper + "'>" + buildImageMarkup(url, alt, normalizedAlignment, linkUrl, width) + "</div>";
        }

        return buildImageTextBlock(url, alt, normalizedAlignment, linkUrl, width);
    };

    const firstImageFile = (fileList) => {
        if (!fileList || typeof fileList.length !== 'number') {
            return null;
        }

        for (let index = 0; index < fileList.length; index += 1) {
            const file = fileList[index];
            if (file && file.type && file.type.startsWith('image/')) {
                return file;
            }
        }

        return null;
    };

    const resolveSnippet = (type, value = '') => {
        switch (type) {
            case 'token':
                return escapeHtml(value);
            case 'cta':
                return buildCtaSnippet();
            case 'link':
                return buildTextLinkSnippet();
            case 'divider':
                return buildDividerSnippet();
            case 'spacer':
                return buildSpacerSnippet();
            case 'two-column':
                return buildTwoColumnSnippet();
            case 'signature':
                return buildSignatureSnippet();
            default:
                return '';
        }
    };

    const uploadImageFile = async (file, suggestedName = '') => {
        if (!file) {
            throw new Error('Choose an image before uploading.');
        }

        if (file.size > (5 * 1024 * 1024)) {
            throw new Error('Image size must be 5MB or less.');
        }

        if (file.type && !file.type.startsWith('image/')) {
            throw new Error('Only image uploads are allowed.');
        }

        const formData = new FormData();
        const filename = suggestedName || file.name || 'image.png';
        formData.append('image', file, filename);

        const response = await fetch(IMAGE_UPLOAD_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: formData,
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok || !payload.url) {
            throw new Error(payload.error || payload.message || 'Image upload failed.');
        }

        return {
            url: payload.url,
            alt: deriveAltFromFilename(filename),
        };
    };

    const setCropFeedback = (panel, message = '', tone = 'info') => {
        if (!panel) {
            return;
        }

        if (message === '') {
            panel.textContent = '';
            panel.className = 'hidden rounded-2xl border px-4 py-3 text-sm';
            return;
        }

        const tones = {
            info: 'rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700',
            success: 'rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700',
            error: 'rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700',
        };

        panel.textContent = message;
        panel.className = tones[tone] || tones.info;
    };

    const initRoot = (root) => {
        if (!root || root.dataset.templateEditorReady === '1' || typeof window.tinymce === 'undefined') {
            return;
        }

        const editorField = root.querySelector(EDITOR_SELECTOR);
        const sourceField = root.querySelector(SOURCE_SELECTOR);
        const uploadInput = root.querySelector(UPLOAD_INPUT_SELECTOR);
        const form = root.closest('form');
        const cropModal = root.querySelector(CROP_MODAL_SELECTOR);
        const cropImage = cropModal ? cropModal.querySelector('[data-template-crop-image]') : null;
        const cropFeedback = cropModal ? cropModal.querySelector('[data-template-crop-feedback]') : null;
        const cropEmbedButton = cropModal ? cropModal.querySelector('[data-template-crop-embed]') : null;
        const cropSaveButton = cropModal ? cropModal.querySelector('[data-template-crop-save]') : null;
        const cropZoomInButton = cropModal ? cropModal.querySelector('[data-template-crop-zoom-in]') : null;
        const cropZoomOutButton = cropModal ? cropModal.querySelector('[data-template-crop-zoom-out]') : null;
        const cropResetButton = cropModal ? cropModal.querySelector('[data-template-crop-reset]') : null;
        const cropCloseButtons = cropModal ? cropModal.querySelectorAll('[data-template-crop-close]') : [];
        const cropRatioButtons = cropModal ? cropModal.querySelectorAll('[data-template-crop-ratio]') : [];
        const cropAlignButtons = cropModal ? cropModal.querySelectorAll('[data-template-crop-align]') : [];
        const imageModal = root.querySelector('[data-template-image-modal]');
        const imagePreview = imageModal ? imageModal.querySelector('[data-template-image-preview]') : null;
        const imageFeedback = imageModal ? imageModal.querySelector('[data-template-image-feedback]') : null;
        const imageSaveButton = imageModal ? imageModal.querySelector('[data-template-image-save]') : null;
        const imageReplaceButton = imageModal ? imageModal.querySelector('[data-template-image-replace]') : null;
        const imageRemoveButton = imageModal ? imageModal.querySelector('[data-template-image-remove]') : null;
        const imageCloseButtons = imageModal ? imageModal.querySelectorAll('[data-template-image-close]') : [];
        const imageAlignButtons = imageModal ? imageModal.querySelectorAll('[data-template-image-align]') : [];
        const urlImageModal = root.querySelector('[data-template-url-image-modal]');
        const urlImageInput = urlImageModal ? urlImageModal.querySelector('[data-template-url-image-input]') : null;
        const urlImageFeedback = urlImageModal ? urlImageModal.querySelector('[data-template-url-image-feedback]') : null;
        const urlImageSaveButton = urlImageModal ? urlImageModal.querySelector('[data-template-url-image-save]') : null;
        const urlImageCloseButtons = urlImageModal ? urlImageModal.querySelectorAll('[data-template-url-image-close]') : [];
        const urlImageAlignButtons = urlImageModal ? urlImageModal.querySelectorAll('[data-template-url-image-align]') : [];
        const linkModal = root.querySelector('[data-template-link-modal]');
        const linkLabelInput = linkModal ? linkModal.querySelector('[data-template-link-label]') : null;
        const linkUrlInput = linkModal ? linkModal.querySelector('[data-template-link-url]') : null;
        const linkFeedback = linkModal ? linkModal.querySelector('[data-template-link-feedback]') : null;
        const linkSaveButton = linkModal ? linkModal.querySelector('[data-template-link-save]') : null;
        const linkCloseButtons = linkModal ? linkModal.querySelectorAll('[data-template-link-close]') : [];
        const buttonModal = root.querySelector('[data-template-button-modal]');
        const buttonLabelInput = buttonModal ? buttonModal.querySelector('[data-template-button-label]') : null;
        const buttonUrlInput = buttonModal ? buttonModal.querySelector('[data-template-button-url]') : null;
        const buttonFeedback = buttonModal ? buttonModal.querySelector('[data-template-button-feedback]') : null;
        const buttonSaveButton = buttonModal ? buttonModal.querySelector('[data-template-button-save]') : null;
        const buttonCloseButtons = buttonModal ? buttonModal.querySelectorAll('[data-template-button-close]') : [];
        const buttonColorButtons = buttonModal ? buttonModal.querySelectorAll('[data-template-button-color]') : [];
        const buttonCustomColorInput = buttonModal ? buttonModal.querySelector('[data-template-button-custom-color]') : null;
        const buttonPositionButtons = buttonModal ? buttonModal.querySelectorAll('[data-template-button-position]') : [];
        const cropState = {
            cropper: null,
            file: null,
            objectUrl: '',
            processing: '',
            aspectRatio: NaN,
            alignment: 'center',
            mode: 'insert',
            targetImage: null,
            selectionBookmark: null,
            pendingOptions: null,
        };
        const imageEditState = {
            targetImage: null,
            alignment: 'center',
        };
        const urlImageState = {
            alignment: 'center',
            selectionBookmark: null,
        };
        const linkState = {
            selectionBookmark: null,
            targetLink: null,
        };
        const buttonState = {
            selectionBookmark: null,
            color: '#2563eb',
            position: 'center',
            targetButton: null,
        };
        const imageMoveState = {
            active: false,
            dragging: false,
            html: '',
            target: null,
            startX: 0,
            startY: 0,
        };
        const imageInteractionState = {
            suppressClickUntil: 0,
        };

        if (!editorField || !sourceField) {
            return;
        }

        if (!editorField.id) {
            editorField.id = 'template-editor-' + Math.random().toString(36).slice(2);
        }

        const existingEditor = window.tinymce.get(editorField.id);
        if (existingEditor) {
            existingEditor.remove();
        }

        const getEditor = () => window.tinymce.get(editorField.id);
        let lastSelectionBookmark = null;

        const captureSelectionBookmark = () => {
            const editor = getEditor();
            if (!editor) {
                return null;
            }

            try {
                return editor.selection.getBookmark(2, true);
            } catch {
                return null;
            }
        };

        const rememberSelectionBookmark = () => {
            const bookmark = captureSelectionBookmark();
            if (bookmark) {
                lastSelectionBookmark = bookmark;
            }

            return bookmark;
        };

        const currentAnchor = (selector = 'a') => {
            const editor = getEditor();
            if (!editor) {
                return null;
            }

            const node = editor.selection.getNode();
            if (!node || typeof node.closest !== 'function') {
                return null;
            }

            const anchor = node.closest(selector);

            return anchor && anchor.nodeName === 'A' ? anchor : null;
        };

        const rgbToHex = (value) => {
            const match = String(value || '').match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
            if (!match) {
                return '';
            }

            return '#' + [match[1], match[2], match[3]]
                .map((part) => Math.max(0, Math.min(255, parseInt(part, 10))).toString(16).padStart(2, '0'))
                .join('');
        };

        const anchorButtonColor = (anchor) => {
            if (!anchor) {
                return '#2563eb';
            }

            return normalizeButtonColor(anchor.style.backgroundColor && anchor.style.backgroundColor.startsWith('#')
                ? anchor.style.backgroundColor
                : (rgbToHex(anchor.style.backgroundColor) || anchor.getAttribute('data-template-button-color') || '#2563eb'));
        };

        const buttonWrapperNode = (anchor) => {
            if (!anchor || !anchor.parentElement) {
                return null;
            }

            const wrapper = anchor.parentElement;

            return wrapper && wrapper.nodeName === 'P' ? wrapper : null;
        };

        const anchorButtonPosition = (anchor) => {
            if (!anchor) {
                return 'center';
            }

            const wrapper = buttonWrapperNode(anchor);

            return resolveButtonPosition(
                anchor.getAttribute('data-template-button-position')
                    || wrapper?.getAttribute('data-template-button-position')
                    || 'center'
            );
        };

        const applyButtonPosition = (anchor, position) => {
            if (!anchor) {
                return;
            }

            const safePosition = resolveButtonPosition(position);
            const wrapper = buttonWrapperNode(anchor);

            anchor.setAttribute('data-template-button-position', safePosition);

            if (wrapper) {
                wrapper.setAttribute('data-template-button-wrap', '1');
                wrapper.setAttribute('data-template-button-position', safePosition);
                wrapper.setAttribute('style', buttonWrapperStyle(safePosition));
            }
        };

        const restoreBookmark = (bookmark) => {
            const editor = getEditor();
            if (!editor || !bookmark) {
                return;
            }

            try {
                editor.focus();
                editor.selection.moveToBookmark(bookmark);
            } catch {
                // Ignore invalid bookmarks after major DOM changes.
            }
        };

        const restoreSelectionBookmark = () => {
            restoreBookmark(cropState.selectionBookmark);
        };

        const imageWrapperNode = (imageNode) => {
            if (!imageNode || !imageNode.parentElement) {
                return null;
            }

            const imageCarrier = imageNode.parentElement.nodeName === 'A'
                ? imageNode.parentElement
                : imageNode;
            const wrapper = imageCarrier.parentElement;
            if (!wrapper) {
                return null;
            }

            if (!['P', 'DIV', 'FIGURE'].includes(wrapper.nodeName)) {
                return null;
            }

            const significantChildren = Array.from(wrapper.childNodes).filter((childNode) => {
                if (childNode.nodeType === Node.ELEMENT_NODE) {
                    return true;
                }

                return String(childNode.textContent || '').trim() !== '';
            });

            return significantChildren.length === 1 && significantChildren[0] === imageCarrier ? wrapper : null;
        };

        const imageBlockNode = (imageNode) => {
            if (!imageNode || typeof imageNode.closest !== 'function') {
                return null;
            }

            const table = imageNode.closest('table[data-template-image-block="1"]');
            return table && table.nodeName === 'TABLE' ? table : null;
        };

        const imageLinkNode = (imageNode) => {
            if (!imageNode || typeof imageNode.closest !== 'function') {
                return null;
            }

            const anchor = imageNode.closest('a');
            return anchor && anchor.nodeName === 'A' ? anchor : null;
        };

        const imageCarrierNode = (imageNode) => {
            const block = imageBlockNode(imageNode);
            if (block) {
                return block;
            }

            const wrapper = imageWrapperNode(imageNode);
            if (wrapper) {
                return wrapper;
            }

            const anchor = imageLinkNode(imageNode);
            if (anchor) {
                return anchor;
            }

            return imageNode || null;
        };

        const detectImageLink = (imageNode) => {
            const anchor = imageLinkNode(imageNode);
            return anchor ? String(anchor.getAttribute('href') || '') : '';
        };

        const imageTargetFromNode = (node) => {
            if (!node) {
                return null;
            }

            if (node.nodeName === 'IMG') {
                return node;
            }

            return typeof node.closest === 'function' ? node.closest('img') : null;
        };

        const applyImageLink = (imageNode, linkUrl = '') => {
            if (!imageNode || !imageNode.parentNode) {
                return;
            }

            const normalized = normalizeLinkUrl(linkUrl);
            const existingAnchor = imageLinkNode(imageNode);

            if (normalized === '') {
                if (existingAnchor && existingAnchor.parentNode) {
                    existingAnchor.parentNode.insertBefore(imageNode, existingAnchor);
                    existingAnchor.remove();
                }

                return;
            }

            const documentRef = imageNode.ownerDocument;
            if (!documentRef) {
                return;
            }

            const applyAnchorAttrs = (anchorNode) => {
                anchorNode.setAttribute('href', normalized);
                anchorNode.setAttribute('target', '_blank');
                anchorNode.setAttribute('rel', 'noopener noreferrer');
                anchorNode.setAttribute('style', 'display:inline-block;text-decoration:none;border:0;');
            };

            if (existingAnchor) {
                applyAnchorAttrs(existingAnchor);
                return;
            }

            const newAnchor = documentRef.createElement('a');
            applyAnchorAttrs(newAnchor);
            imageNode.parentNode.insertBefore(newAnchor, imageNode);
            newAnchor.appendChild(imageNode);
        };

        const normalizeEditorImages = (editor) => {
            if (!editor) {
                return;
            }

            const body = editor.getBody();
            if (!body) {
                return;
            }

            body.querySelectorAll('img').forEach((imageNode) => {
                imageNode.setAttribute('draggable', 'false');
                imageNode.setAttribute('data-template-image', '1');
                if (!imageNode.style.maxWidth) {
                    imageNode.style.maxWidth = '100%';
                }
                if (!imageNode.style.height) {
                    imageNode.style.height = 'auto';
                }
            });
        };

        const clearSelectedImageState = (editor) => {
            if (!editor) {
                return;
            }

            const body = editor.getBody();
            if (!body) {
                return;
            }

            body.querySelectorAll('img[data-mce-selected]').forEach((imageNode) => {
                imageNode.removeAttribute('data-mce-selected');
            });
        };

        const closestBlockElement = (node, root) => {
            let currentNode = node && node.nodeType === Node.TEXT_NODE ? node.parentElement : node;

            while (currentNode && currentNode !== root) {
                if (
                    currentNode.nodeType === Node.ELEMENT_NODE
                    && /^(P|DIV|FIGURE|H[1-6]|LI|BLOCKQUOTE|TABLE|UL|OL|HR)$/i.test(currentNode.nodeName)
                ) {
                    return currentNode;
                }

                currentNode = currentNode.parentElement;
            }

            return null;
        };

        const resetImageMoveState = () => {
            const currentTarget = imageMoveState.target && imageMoveState.target.isConnected
                ? imageMoveState.target
                : null;

            if (currentTarget) {
                currentTarget.removeAttribute('data-template-image-moving');
                currentTarget.style.opacity = '';
            }

            imageMoveState.active = false;
            imageMoveState.dragging = false;
            imageMoveState.html = '';
            imageMoveState.target = null;
            imageMoveState.startX = 0;
            imageMoveState.startY = 0;
        };

        const beginImageMove = (imageNode, nativeEvent) => {
            const carrier = imageCarrierNode(imageNode);
            if (!carrier) {
                resetImageMoveState();
                return;
            }

            imageMoveState.active = true;
            imageMoveState.dragging = false;
            imageMoveState.html = carrier.outerHTML;
            imageMoveState.target = carrier;
            imageMoveState.startX = typeof nativeEvent.clientX === 'number' ? nativeEvent.clientX : 0;
            imageMoveState.startY = typeof nativeEvent.clientY === 'number' ? nativeEvent.clientY : 0;
        };

        const trackImageMove = (nativeEvent) => {
            if (!imageMoveState.active || imageMoveState.dragging) {
                return;
            }

            if (typeof nativeEvent.clientX !== 'number' || typeof nativeEvent.clientY !== 'number') {
                return;
            }

            const deltaX = nativeEvent.clientX - imageMoveState.startX;
            const deltaY = nativeEvent.clientY - imageMoveState.startY;
            if (Math.hypot(deltaX, deltaY) < 8) {
                return;
            }

            imageMoveState.dragging = true;
            imageInteractionState.suppressClickUntil = Date.now() + 400;

            const currentTarget = imageMoveState.target && imageMoveState.target.isConnected
                ? imageMoveState.target
                : null;

            if (currentTarget) {
                currentTarget.setAttribute('data-template-image-moving', '1');
                currentTarget.style.opacity = '0.55';
            }
        };

        const finishImageMove = (editor, nativeEvent) => {
            if (!imageMoveState.active || !imageMoveState.dragging || !imageMoveState.html) {
                resetImageMoveState();
                return false;
            }

            const currentTarget = imageMoveState.target && imageMoveState.target.isConnected
                ? imageMoveState.target
                : null;
            const doc = editor.getDoc();

            if (!currentTarget || !doc) {
                resetImageMoveState();
                return false;
            }

            let moved = false;

            setSelectionFromPoint(editor, nativeEvent);

            editor.undoManager.transact(() => {
                const range = editor.selection.getRng();
                if (!range || currentTarget.contains(range.startContainer)) {
                    return;
                }

                const marker = doc.createElement('span');
                marker.setAttribute('data-template-image-drop-marker', '1');
                marker.style.display = 'inline-block';
                marker.style.width = '0';
                marker.style.height = '0';

                const editorBody = editor.getBody();
                const blockTarget = closestBlockElement(range.startContainer, editorBody);

                if (blockTarget && blockTarget !== currentTarget && !currentTarget.contains(blockTarget)) {
                    const blockRect = typeof blockTarget.getBoundingClientRect === 'function'
                        ? blockTarget.getBoundingClientRect()
                        : null;
                    const insertAfter = blockRect && typeof nativeEvent.clientY === 'number'
                        ? nativeEvent.clientY > (blockRect.top + (blockRect.height / 2))
                        : false;

                    blockTarget.insertAdjacentElement(insertAfter ? 'afterend' : 'beforebegin', marker);
                } else {
                    range.insertNode(marker);
                }

                currentTarget.removeAttribute('data-template-image-moving');
                currentTarget.style.opacity = '';
                currentTarget.remove();
                marker.insertAdjacentHTML('afterend', imageMoveState.html);
                marker.remove();
                moved = true;
            });

            resetImageMoveState();

            if (!moved) {
                return false;
            }

            syncToSource();
            setStatus(root, 'Image moved.', 'success');

            return true;
        };

        const detectImageAlignment = (imageNode) => {
            if (!imageNode) {
                return 'center';
            }

            const block = imageBlockNode(imageNode);
            if (block) {
                const blockImage = block.querySelector('img[data-template-image-align]');
                const blockAlignment = String((blockImage || imageNode).getAttribute('data-template-image-align') || '').toLowerCase();
                if (['left', 'left-center', 'center', 'right-center', 'right'].includes(blockAlignment)) {
                    return blockAlignment;
                }
            }

            const explicitAlignment = String(imageNode.getAttribute('data-template-image-align') || '').toLowerCase();
            if (['left', 'left-center', 'center', 'right-center', 'right'].includes(explicitAlignment)) {
                return explicitAlignment;
            }

            const wrapper = imageWrapperNode(imageNode);
            const wrapperFloat = wrapper ? String(wrapper.style.float || '').toLowerCase() : '';
            if (wrapperFloat === 'left') {
                return 'left-center';
            }
            if (wrapperFloat === 'right') {
                return 'right-center';
            }
            const wrapperAlign = wrapper ? String(wrapper.style.textAlign || '').toLowerCase() : '';
            if (wrapperAlign === 'left' || wrapperAlign === 'right' || wrapperAlign === 'center') {
                return wrapperAlign;
            }

            const marginLeft = String(imageNode.style.marginLeft || '').toLowerCase();
            const marginRight = String(imageNode.style.marginRight || '').toLowerCase();
            if (marginLeft === 'auto' && (marginRight === '0px' || marginRight === '0')) {
                return 'right';
            }

            if ((marginLeft === '0px' || marginLeft === '0') && marginRight === 'auto') {
                return 'left';
            }

            return 'center';
        };

        const applyImageAlignment = (imageNode, alignment = 'center') => {
            if (!imageNode) {
                return;
            }

            const normalized = resolveImageAlignment(alignment);
            const editor = getEditor();
            const styles = imageLayoutStyles(normalized);
            const widthFromStyle = String(imageNode.style.width || '').trim();
            const widthFromAttribute = String(imageNode.getAttribute('width') || '').trim();
            const preservedWidth = widthFromStyle !== ''
                ? widthFromStyle
                : (widthFromAttribute !== '' && /^\d+$/.test(widthFromAttribute) ? widthFromAttribute + 'px' : widthFromAttribute);
            const wrapper = imageWrapperNode(imageNode);
            const block = imageBlockNode(imageNode);
            const src = String(imageNode.getAttribute('src') || '');
            const alt = String(imageNode.getAttribute('alt') || '');
            const linkUrl = detectImageLink(imageNode);

            if (editor && block) {
                block.insertAdjacentHTML('beforebegin', buildImageSnippet(src, alt, normalized, linkUrl, preservedWidth));
                block.remove();
                return;
            }

            if (editor && (normalized === 'left' || normalized === 'left-center' || normalized === 'right-center' || normalized === 'right')) {
                const currentCarrier = imageCarrierNode(imageNode);
                if (currentCarrier) {
                    currentCarrier.insertAdjacentHTML('beforebegin', buildImageSnippet(src, alt, normalized, linkUrl, preservedWidth));
                    currentCarrier.remove();
                    return;
                }
            }

            imageNode.setAttribute('style', styles.image);
            imageNode.setAttribute('draggable', 'true');
            imageNode.setAttribute('data-template-image', '1');
            imageNode.setAttribute('data-template-image-align', normalized);

            if (wrapper) {
                wrapper.setAttribute('style', styles.wrapper);
            } else {
                imageNode.setAttribute('style', styles.image);
            }
        };

        const updateImageModalAlignmentButtons = () => {
            imageAlignButtons.forEach((button) => {
                const active = (button.getAttribute('data-template-image-align') || 'center') === imageEditState.alignment;
                button.classList.toggle('border-emerald-500', active);
                button.classList.toggle('bg-emerald-100', active);
                button.classList.toggle('text-emerald-700', active);
            });
        };

        const closeImageModal = () => {
            imageEditState.targetImage = null;
            imageEditState.alignment = 'center';
            updateImageModalAlignmentButtons();
            setCropFeedback(imageFeedback, '', 'info');

            if (imagePreview) {
                imagePreview.removeAttribute('src');
            }

            if (imageModal) {
                imageModal.classList.add('hidden');
                imageModal.classList.remove('flex');
            }
        };

        const openImageModal = (imageNode) => {
            if (!imageModal || !imageNode || !imageNode.isConnected) {
                setStatus(root, 'Select an image in the template first.', 'error');
                return;
            }

            imageEditState.targetImage = imageNode;
            imageEditState.alignment = detectImageAlignment(imageNode);
            updateImageModalAlignmentButtons();
            setCropFeedback(imageFeedback, '', 'info');

            if (imagePreview) {
                imagePreview.setAttribute('src', imageNode.getAttribute('src') || '');
            }

            imageModal.classList.remove('hidden');
            imageModal.classList.add('flex');
        };

        const saveImageModal = () => {
            const editor = getEditor();
            const imageNode = imageEditState.targetImage && imageEditState.targetImage.isConnected ? imageEditState.targetImage : null;
            if (!editor || !imageNode) {
                closeImageModal();
                setStatus(root, 'Select an image in the template first.', 'error');
                return;
            }

            editor.undoManager.transact(() => {
                applyImageAlignment(imageNode, imageEditState.alignment);
                editor.selection.select(imageNode);
            });

            syncToSource();
            closeImageModal();
            setStatus(root, 'Image updated.', 'success');
        };

        const updateUrlImageAlignmentButtons = () => {
            urlImageAlignButtons.forEach((button) => {
                const active = (button.getAttribute('data-template-url-image-align') || 'center') === urlImageState.alignment;
                button.classList.toggle('border-emerald-500', active);
                button.classList.toggle('bg-emerald-100', active);
                button.classList.toggle('text-emerald-700', active);
            });
        };

        const closeUrlImageModal = () => {
            urlImageState.alignment = 'center';
            urlImageState.selectionBookmark = null;
            updateUrlImageAlignmentButtons();
            setCropFeedback(urlImageFeedback, '', 'info');

            if (urlImageInput) {
                urlImageInput.value = '';
            }

            if (urlImageModal) {
                urlImageModal.classList.add('hidden');
                urlImageModal.classList.remove('flex');
            }
        };

        const openUrlImageModal = (alignment = 'center') => {
            urlImageState.alignment = resolveImageAlignment(alignment);
            urlImageState.selectionBookmark = captureSelectionBookmark();
            updateUrlImageAlignmentButtons();
            setCropFeedback(urlImageFeedback, '', 'info');

            if (urlImageInput) {
                urlImageInput.value = '';
            }

            if (urlImageModal) {
                urlImageModal.classList.remove('hidden');
                urlImageModal.classList.add('flex');
            }

            window.requestAnimationFrame(() => {
                urlImageInput?.focus();
            });
        };

        const insertUrlImage = () => {
            const editor = getEditor();
            const sourceUrl = normalizeImageSourceUrl(urlImageInput ? urlImageInput.value : '');
            if (!editor) {
                return;
            }

            if (sourceUrl === '') {
                setCropFeedback(urlImageFeedback, 'Paste an image URL first.', 'error');
                return;
            }

            editor.undoManager.transact(() => {
                restoreBookmark(urlImageState.selectionBookmark);
                editor.focus();
                editor.insertContent(buildImageSnippet(sourceUrl, '', urlImageState.alignment));
            });

            syncToSource();
            closeUrlImageModal();
            setStatus(root, 'Image inserted from URL.', 'success');
        };

        const closeLinkModal = () => {
            linkState.selectionBookmark = null;
            linkState.targetLink = null;
            setCropFeedback(linkFeedback, '', 'info');

            if (linkLabelInput) {
                linkLabelInput.value = '';
            }

            if (linkUrlInput) {
                linkUrlInput.value = '';
            }

            if (linkModal) {
                linkModal.classList.add('hidden');
                linkModal.classList.remove('flex');
            }
        };

        const openLinkModal = () => {
            const editor = getEditor();
            const targetLink = currentAnchor('a[data-template-link="1"],a:not([data-template-button="1"])');
            const selectedText = targetLink
                ? String(targetLink.textContent || '').trim()
                : (editor ? String(editor.selection.getContent({ format: 'text' }) || '').trim() : '');
            linkState.selectionBookmark = rememberSelectionBookmark() || lastSelectionBookmark;
            linkState.targetLink = targetLink;
            setCropFeedback(linkFeedback, '', 'info');

            if (linkLabelInput) {
                linkLabelInput.value = selectedText || 'Read more';
            }

            if (linkUrlInput) {
                linkUrlInput.value = targetLink ? (targetLink.getAttribute('href') || 'https://') : 'https://';
            }

            if (linkSaveButton) {
                linkSaveButton.textContent = targetLink ? 'Update link' : 'Insert link';
            }

            if (linkModal) {
                linkModal.classList.remove('hidden');
                linkModal.classList.add('flex');
            }

            window.requestAnimationFrame(() => {
                linkLabelInput?.focus();
                linkLabelInput?.select();
            });
        };

        const insertConfiguredLink = () => {
            const editor = getEditor();
            const label = String(linkLabelInput ? linkLabelInput.value : '').trim();
            const url = normalizeLinkUrl(linkUrlInput ? linkUrlInput.value : '');

            if (!editor) {
                return;
            }

            if (label === '') {
                setCropFeedback(linkFeedback, 'Enter the link text.', 'error');
                return;
            }

            if (url === '') {
                setCropFeedback(linkFeedback, 'Enter the link URL.', 'error');
                return;
            }

            const isUpdate = Boolean(linkState.targetLink && linkState.targetLink.isConnected);

            editor.undoManager.transact(() => {
                const targetLink = linkState.targetLink && linkState.targetLink.isConnected ? linkState.targetLink : null;

                if (targetLink) {
                    targetLink.setAttribute('href', url);
                    targetLink.setAttribute('target', '_blank');
                    targetLink.setAttribute('rel', 'noopener noreferrer');
                    targetLink.setAttribute('data-template-link', '1');
                    targetLink.textContent = label;
                    editor.selection.select(targetLink);
                    return;
                }

                restoreBookmark(linkState.selectionBookmark || lastSelectionBookmark);
                editor.focus();
                editor.insertContent(buildTextLinkSnippet(label, url));
            });

            syncToSource();
            closeLinkModal();
            setStatus(root, isUpdate ? 'Link updated.' : 'Link inserted.', 'success');
        };

        const updateButtonColorButtons = () => {
            buttonColorButtons.forEach((button) => {
                const active = normalizeButtonColor(button.getAttribute('data-template-button-color')) === buttonState.color;
                button.classList.toggle('ring-4', active);
                button.classList.toggle('ring-offset-2', active);
                button.classList.toggle('ring-blue-300', active);
            });
        };

        const updateButtonPositionButtons = () => {
            buttonPositionButtons.forEach((button) => {
                const active = resolveButtonPosition(button.getAttribute('data-template-button-position')) === buttonState.position;
                button.classList.toggle('border-cyan-500', active);
                button.classList.toggle('bg-cyan-100', active);
                button.classList.toggle('text-cyan-800', active);
            });
        };

        const closeButtonModal = () => {
            buttonState.selectionBookmark = null;
            buttonState.color = '#2563eb';
            buttonState.position = 'center';
            buttonState.targetButton = null;
            updateButtonColorButtons();
            updateButtonPositionButtons();
            setCropFeedback(buttonFeedback, '', 'info');

            if (buttonLabelInput) {
                buttonLabelInput.value = '';
            }

            if (buttonUrlInput) {
                buttonUrlInput.value = '';
            }

            if (buttonCustomColorInput) {
                buttonCustomColorInput.value = '#2563eb';
            }

            if (buttonModal) {
                buttonModal.classList.add('hidden');
                buttonModal.classList.remove('flex');
            }
        };

        const openButtonModal = () => {
            const editor = getEditor();
            const targetButton = currentAnchor('a[data-template-button="1"]');
            const selectedText = targetButton
                ? String(targetButton.textContent || '').trim()
                : (editor ? String(editor.selection.getContent({ format: 'text' }) || '').trim() : '');
            buttonState.selectionBookmark = rememberSelectionBookmark() || lastSelectionBookmark;
            buttonState.targetButton = targetButton;
            buttonState.color = targetButton ? anchorButtonColor(targetButton) : '#2563eb';
            buttonState.position = targetButton ? anchorButtonPosition(targetButton) : 'center';
            setCropFeedback(buttonFeedback, '', 'info');

            if (buttonLabelInput) {
                buttonLabelInput.value = selectedText || 'Get started';
            }

            if (buttonUrlInput) {
                buttonUrlInput.value = targetButton ? (targetButton.getAttribute('href') || 'https://') : 'https://';
            }

            if (buttonCustomColorInput) {
                buttonCustomColorInput.value = buttonState.color;
            }

            updateButtonColorButtons();
            updateButtonPositionButtons();

            if (buttonSaveButton) {
                buttonSaveButton.textContent = targetButton ? 'Update button' : 'Insert button';
            }

            if (buttonModal) {
                buttonModal.classList.remove('hidden');
                buttonModal.classList.add('flex');
            }

            window.requestAnimationFrame(() => {
                buttonLabelInput?.focus();
                buttonLabelInput?.select();
            });
        };

        const insertConfiguredButton = () => {
            const editor = getEditor();
            const label = String(buttonLabelInput ? buttonLabelInput.value : '').trim();
            const url = normalizeLinkUrl(buttonUrlInput ? buttonUrlInput.value : '');

            if (!editor) {
                return;
            }

            if (label === '') {
                setCropFeedback(buttonFeedback, 'Enter the button name.', 'error');
                return;
            }

            if (url === '') {
                setCropFeedback(buttonFeedback, 'Enter the button URL.', 'error');
                return;
            }

            const isUpdate = Boolean(buttonState.targetButton && buttonState.targetButton.isConnected);

            editor.undoManager.transact(() => {
                const targetButton = buttonState.targetButton && buttonState.targetButton.isConnected ? buttonState.targetButton : null;

                if (targetButton) {
                    targetButton.setAttribute('href', url);
                    targetButton.setAttribute('target', '_blank');
                    targetButton.setAttribute('rel', 'noopener noreferrer');
                    targetButton.setAttribute('data-template-button', '1');
                    targetButton.setAttribute('data-template-button-color', buttonState.color);
                    targetButton.setAttribute('data-template-button-position', buttonState.position);
                    targetButton.style.backgroundColor = buttonState.color;
                    targetButton.style.color = '#ffffff';
                    targetButton.textContent = label;
                    applyButtonPosition(targetButton, buttonState.position);
                    editor.selection.select(targetButton);
                    return;
                }

                restoreBookmark(buttonState.selectionBookmark || lastSelectionBookmark);
                editor.focus();
                editor.insertContent(buildCtaSnippet(label, url, buttonState.color, buttonState.position));
            });

            syncToSource();
            closeButtonModal();
            setStatus(root, isUpdate ? 'Button updated.' : 'Button inserted.', 'success');
        };

        const applyImageResult = (src, alt) => {
            const editor = getEditor();
            if (!editor) {
                return;
            }

            const linkValue = detectImageLink(cropState.targetImage);

            editor.undoManager.transact(() => {
                const targetImage = cropState.targetImage && cropState.targetImage.isConnected ? cropState.targetImage : null;

                if (targetImage) {
                    targetImage.setAttribute('src', src);
                    targetImage.setAttribute('alt', alt);
                    applyImageLink(targetImage, linkValue);
                    applyImageAlignment(targetImage, cropState.alignment);
                    editor.selection.select(targetImage);
                    return;
                }

                restoreSelectionBookmark();
                editor.focus();
                editor.insertContent(buildImageSnippet(src, alt, cropState.alignment, linkValue));
            });

            syncToSource();
        };

        const openFilePicker = (options = {}) => {
            cropState.pendingOptions = {
                ...options,
                selectionBookmark: options.selectionBookmark || captureSelectionBookmark(),
            };

            if (uploadInput) {
                uploadInput.value = '';
                uploadInput.click();
            }
        };

        const setSelectionFromPoint = (editor, nativeEvent) => {
            const documentRef = editor.getDoc();
            if (!documentRef || typeof nativeEvent.clientX !== 'number' || typeof nativeEvent.clientY !== 'number') {
                return;
            }

            if (typeof documentRef.caretRangeFromPoint === 'function') {
                const range = documentRef.caretRangeFromPoint(nativeEvent.clientX, nativeEvent.clientY);
                if (range) {
                    editor.selection.setRng(range);
                }
                return;
            }

            if (typeof documentRef.caretPositionFromPoint === 'function') {
                const position = documentRef.caretPositionFromPoint(nativeEvent.clientX, nativeEvent.clientY);
                if (!position) {
                    return;
                }

                const range = documentRef.createRange();
                range.setStart(position.offsetNode, position.offset);
                range.collapse(true);
                editor.selection.setRng(range);
            }
        };

        const initialBodyValue = resolveBoundValue(root, sourceField, 'body');
        let editorBooted = false;

        if (initialBodyValue !== '') {
            sourceField.value = initialBodyValue;
        }

        const syncToSource = () => {
            const editor = getEditor();
            if (!editor) {
                return;
            }

            normalizeEditorImages(editor);

            const activeSourceField = root.querySelector(SOURCE_SELECTOR) || sourceField;
            if (!activeSourceField) {
                return;
            }

            const html = (editor.getContent({ format: 'html' }) || '').trim();
            activeSourceField.value = html;
            activeSourceField.dispatchEvent(new Event('input', { bubbles: true }));

            const component = findComponent(root);
            if (component) {
                if (typeof component.set === 'function') {
                    component.set('body', html, false);
                } else if (typeof component.$set === 'function') {
                    component.$set('body', html, false);
                }
            }
        };

        const insertHtml = (html) => {
            const editor = getEditor();
            if (!editor || html === '') {
                return;
            }

            editor.focus();
            editor.insertContent(html);
            syncToSource();
        };

        const revokeCropObjectUrl = () => {
            if (cropState.objectUrl) {
                URL.revokeObjectURL(cropState.objectUrl);
                cropState.objectUrl = '';
            }
        };

        const destroyCropper = () => {
            if (cropState.cropper) {
                cropState.cropper.destroy();
                cropState.cropper = null;
            }
        };

        const setCropSaveState = () => {
            const ready = Boolean(cropState.cropper && cropState.file);
            const busy = cropState.processing !== '';

            if (cropSaveButton) {
                cropSaveButton.disabled = busy || !ready;
                cropSaveButton.textContent = cropState.processing === 'upload'
                    ? (cropState.mode === 'replace' ? 'Replacing...' : 'Uploading...')
                    : (cropState.mode === 'replace' ? 'Upload and replace' : 'Upload cropped image');
            }

            if (cropEmbedButton) {
                cropEmbedButton.disabled = busy || !ready;
                cropEmbedButton.textContent = cropState.processing === 'embed'
                    ? (cropState.mode === 'replace' ? 'Replacing...' : 'Embedding...')
                    : (cropState.mode === 'replace' ? 'Embed and replace' : 'Insert embedded image');
            }
        };

        const updateRatioButtons = () => {
            cropRatioButtons.forEach((button) => {
                const rawValue = button.getAttribute('data-template-crop-ratio') || 'free';
                const active = (rawValue === 'free' && !Number.isFinite(cropState.aspectRatio))
                    || (rawValue !== 'free' && Number.isFinite(cropState.aspectRatio) && Math.abs(parseFloat(rawValue) - cropState.aspectRatio) < 0.0001);

                button.classList.toggle('border-blue-500', active);
                button.classList.toggle('bg-blue-100', active);
                button.classList.toggle('text-blue-700', active);
            });
        };

        const updateAlignmentButtons = () => {
            cropAlignButtons.forEach((button) => {
                const active = (button.getAttribute('data-template-crop-align') || 'center') === cropState.alignment;
                button.classList.toggle('border-emerald-500', active);
                button.classList.toggle('bg-emerald-100', active);
                button.classList.toggle('text-emerald-700', active);
            });
        };

        const applyAspectRatio = (value) => {
            cropState.aspectRatio = value;
            if (cropState.cropper) {
                cropState.cropper.setAspectRatio(value);
            }

            updateRatioButtons();
        };

        const applyCropAlignment = (value) => {
            cropState.alignment = resolveImageAlignment(value);
            updateAlignmentButtons();
        };

        const closeCropModal = (force = false) => {
            if (cropState.processing !== '' && !force) {
                return;
            }

            destroyCropper();
            revokeCropObjectUrl();
            cropState.file = null;
            cropState.processing = '';
            cropState.aspectRatio = NaN;
            cropState.alignment = 'center';
            cropState.mode = 'insert';
            cropState.targetImage = null;
            cropState.selectionBookmark = null;
            setCropSaveState();
            updateRatioButtons();
            updateAlignmentButtons();
            setCropFeedback(cropFeedback, '', 'info');

            if (cropImage) {
                cropImage.removeAttribute('src');
            }

            if (uploadInput) {
                uploadInput.value = '';
            }

            cropState.pendingOptions = null;

            if (cropModal) {
                cropModal.classList.add('hidden');
                cropModal.classList.remove('flex');
            }
        };

        const openCropModal = (file, options = {}) => {
            if (!cropModal || !cropImage) {
                return;
            }

            if (typeof window.Cropper === 'undefined') {
                setStatus(root, 'Image cropper failed to load. Refresh and try again.', 'error');
                if (uploadInput) {
                    uploadInput.value = '';
                }
                return;
            }

            if (!file.type || !/^image\/(jpeg|jpg|png|gif|webp)$/i.test(file.type)) {
                setStatus(root, 'Choose a JPG, PNG, GIF, or WEBP image.', 'error');
                if (uploadInput) {
                    uploadInput.value = '';
                }
                return;
            }

            destroyCropper();
            revokeCropObjectUrl();

            cropState.file = file;
            cropState.mode = options.mode === 'replace' ? 'replace' : 'insert';
            cropState.targetImage = options.targetImage && options.targetImage.isConnected ? options.targetImage : null;
            cropState.selectionBookmark = options.selectionBookmark || captureSelectionBookmark();
            cropState.aspectRatio = NaN;
            cropState.processing = '';
            cropState.objectUrl = URL.createObjectURL(file);
            cropState.alignment = resolveImageAlignment(options.alignment || detectImageAlignment(cropState.targetImage));

            setCropFeedback(cropFeedback, '', 'info');
            setCropSaveState();
            updateRatioButtons();
            updateAlignmentButtons();

            cropModal.classList.remove('hidden');
            cropModal.classList.add('flex');

            cropImage.onload = () => {
                destroyCropper();
                cropState.cropper = new window.Cropper(cropImage, {
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 0.92,
                    background: false,
                    responsive: true,
                    restore: false,
                    guides: true,
                    center: true,
                    movable: true,
                    zoomable: true,
                    rotatable: false,
                    scalable: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                    ready() {
                        applyAspectRatio(NaN);
                        applyCropAlignment(cropState.alignment);
                        setCropSaveState();
                    },
                });
            };

            cropImage.src = cropState.objectUrl;
        };

        const buildCroppedUpload = async () => {
            if (!cropState.cropper || !cropState.file) {
                throw new Error('Choose an image before cropping.');
            }

            const cropData = cropState.cropper.getData(true);
            const cropWidth = Math.max(Math.round(cropData.width || 1200), 200);
            const cropHeight = Math.max(Math.round(cropData.height || 800), 200);
            const scale = Math.min(1600 / cropWidth, 1600 / cropHeight, 1);
            const targetWidth = Math.max(Math.round(cropWidth * scale), 200);
            const targetHeight = Math.max(Math.round(cropHeight * scale), 200);
            const mimeType = ['image/png', 'image/webp'].includes(String(cropState.file.type || '').toLowerCase())
                ? String(cropState.file.type).toLowerCase()
                : 'image/jpeg';
            const extension = mimeType === 'image/png'
                ? 'png'
                : (mimeType === 'image/webp' ? 'webp' : 'jpg');
            const canvas = cropState.cropper.getCroppedCanvas({
                width: targetWidth,
                height: targetHeight,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
                fillColor: mimeType === 'image/jpeg' ? '#ffffff' : 'transparent',
            });

            if (!canvas) {
                throw new Error('Could not crop the selected image.');
            }

            const blob = await canvasToBlob(canvas, mimeType, mimeType === 'image/jpeg' ? 0.9 : 0.92);
            const dataUrl = canvas.toDataURL(mimeType, mimeType === 'image/jpeg' ? 0.9 : 0.92);

            return {
                blob,
                dataUrl,
                filename: sanitizeFileName(cropState.file.name) + '.' + extension,
                alt: cropState.targetImage?.getAttribute('alt') || deriveAltFromFilename(cropState.file.name),
            };
        };

        if (uploadInput && !uploadInput.dataset.templateUploadBound) {
            uploadInput.dataset.templateUploadBound = '1';
            uploadInput.addEventListener('change', () => {
                const file = uploadInput.files && uploadInput.files[0] ? uploadInput.files[0] : null;
                if (!file) {
                    return;
                }

                const pendingOptions = cropState.pendingOptions || {};
                cropState.pendingOptions = null;
                setStatus(root, '', 'info');
                openCropModal(file, pendingOptions);
            });
        }

        cropCloseButtons.forEach((button) => {
            button.addEventListener('click', closeCropModal);
        });

        cropRatioButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const rawValue = button.getAttribute('data-template-crop-ratio') || 'free';
                applyAspectRatio(rawValue === 'free' ? NaN : parseFloat(rawValue));
            });
        });

        cropAlignButtons.forEach((button) => {
            button.addEventListener('click', () => {
                applyCropAlignment(button.getAttribute('data-template-crop-align') || 'center');
            });
        });

        imageAlignButtons.forEach((button) => {
            button.addEventListener('click', () => {
                imageEditState.alignment = resolveImageAlignment(button.getAttribute('data-template-image-align') || 'center');
                updateImageModalAlignmentButtons();
            });
        });

        urlImageAlignButtons.forEach((button) => {
            button.addEventListener('click', () => {
                urlImageState.alignment = resolveImageAlignment(button.getAttribute('data-template-url-image-align') || 'center');
                updateUrlImageAlignmentButtons();
            });
        });

        imageCloseButtons.forEach((button) => {
            button.addEventListener('click', closeImageModal);
        });

        urlImageCloseButtons.forEach((button) => {
            button.addEventListener('click', closeUrlImageModal);
        });

        linkCloseButtons.forEach((button) => {
            button.addEventListener('click', closeLinkModal);
        });

        buttonCloseButtons.forEach((button) => {
            button.addEventListener('click', closeButtonModal);
        });

        buttonColorButtons.forEach((button) => {
            button.addEventListener('click', () => {
                buttonState.color = normalizeButtonColor(button.getAttribute('data-template-button-color'));

                if (buttonCustomColorInput) {
                    buttonCustomColorInput.value = buttonState.color;
                }

                updateButtonColorButtons();
            });
        });

        buttonPositionButtons.forEach((button) => {
            button.addEventListener('click', () => {
                buttonState.position = resolveButtonPosition(button.getAttribute('data-template-button-position'));
                updateButtonPositionButtons();
            });
        });

        if (buttonCustomColorInput) {
            buttonCustomColorInput.addEventListener('input', () => {
                buttonState.color = normalizeButtonColor(buttonCustomColorInput.value);
                updateButtonColorButtons();
            });
        }

        if (imageSaveButton) {
            imageSaveButton.addEventListener('click', saveImageModal);
        }

        if (urlImageSaveButton) {
            urlImageSaveButton.addEventListener('click', insertUrlImage);
        }

        if (linkSaveButton) {
            linkSaveButton.addEventListener('click', insertConfiguredLink);
        }

        if (buttonSaveButton) {
            buttonSaveButton.addEventListener('click', insertConfiguredButton);
        }

        if (urlImageInput) {
            urlImageInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    insertUrlImage();
                }
            });
        }

        [linkLabelInput, linkUrlInput].forEach((input) => {
            if (!input) {
                return;
            }

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    insertConfiguredLink();
                }
            });
        });

        [buttonLabelInput, buttonUrlInput].forEach((input) => {
            if (!input) {
                return;
            }

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    insertConfiguredButton();
                }
            });
        });

        if (imageReplaceButton) {
            imageReplaceButton.addEventListener('click', () => {
                const imageNode = imageEditState.targetImage && imageEditState.targetImage.isConnected ? imageEditState.targetImage : null;
                if (!imageNode) {
                    closeImageModal();
                    setStatus(root, 'Select an image in the template first.', 'error');
                    return;
                }

                const pendingAlignment = imageEditState.alignment;

                closeImageModal();
                setStatus(root, '', 'info');
                openFilePicker({
                    mode: 'replace',
                    targetImage: imageNode,
                    alignment: pendingAlignment,
                    selectionBookmark: captureSelectionBookmark(),
                });
            });
        }

        if (imageRemoveButton) {
            imageRemoveButton.addEventListener('click', () => {
                const editor = getEditor();
                const imageNode = imageEditState.targetImage && imageEditState.targetImage.isConnected ? imageEditState.targetImage : null;
                if (!editor || !imageNode) {
                    closeImageModal();
                    setStatus(root, 'Select an image in the template first.', 'error');
                    return;
                }

                editor.undoManager.transact(() => {
                    const block = imageBlockNode(imageNode);
                    const wrapper = imageWrapperNode(imageNode);
                    const anchor = imageLinkNode(imageNode);

                    if (block) {
                        block.remove();
                    } else if (wrapper) {
                        wrapper.remove();
                    } else if (anchor) {
                        anchor.remove();
                    } else {
                        imageNode.remove();
                    }
                });

                syncToSource();
                closeImageModal();
                setStatus(root, 'Image removed.', 'success');
            });
        }

        if (cropZoomInButton) {
            cropZoomInButton.addEventListener('click', () => {
                if (cropState.cropper) {
                    cropState.cropper.zoom(0.1);
                }
            });
        }

        if (cropZoomOutButton) {
            cropZoomOutButton.addEventListener('click', () => {
                if (cropState.cropper) {
                    cropState.cropper.zoom(-0.1);
                }
            });
        }

        if (cropResetButton) {
            cropResetButton.addEventListener('click', () => {
                if (cropState.cropper) {
                    cropState.cropper.reset();
                    applyAspectRatio(cropState.aspectRatio);
                }
            });
        }

        const processCroppedImage = async (mode) => {
            if (cropState.processing !== '') {
                return;
            }

            cropState.processing = mode;
            setCropSaveState();
            setCropFeedback(cropFeedback, mode === 'embed' ? 'Preparing embedded image...' : 'Uploading cropped image...', 'info');

            try {
                const cropped = await buildCroppedUpload();
                const src = mode === 'embed'
                    ? cropped.dataUrl
                    : (await uploadImageFile(cropped.blob, cropped.filename)).url;

                applyImageResult(src, cropped.alt);
                setStatus(
                    root,
                    cropState.mode === 'replace'
                        ? 'Image replaced.'
                        : (mode === 'embed' ? 'Embedded image inserted.' : 'Cropped image uploaded and inserted.'),
                    'success'
                );
                closeCropModal(true);
            } catch (error) {
                const message = error instanceof Error ? error.message : 'Image crop upload failed.';
                setCropFeedback(cropFeedback, message, 'error');
            } finally {
                cropState.processing = '';
                setCropSaveState();
            }
        };

        if (cropSaveButton) {
            cropSaveButton.addEventListener('click', () => {
                processCroppedImage('upload');
            });
        }

        if (cropEmbedButton) {
            cropEmbedButton.addEventListener('click', () => {
                processCroppedImage('embed');
            });
        }

        if (!root.dataset.templateSnippetsBound) {
            root.dataset.templateSnippetsBound = '1';
            root.addEventListener('mousedown', (event) => {
                const button = event.target.closest(SNIPPET_SELECTOR);
                if (!button || !root.contains(button)) {
                    return;
                }

                const type = button.getAttribute('data-template-snippet') || '';
                if (type === 'cta' || type === 'link') {
                    rememberSelectionBookmark();
                }
            });

            root.addEventListener('click', (event) => {
                const button = event.target.closest(SNIPPET_SELECTOR);
                if (!button || !root.contains(button)) {
                    return;
                }

                event.preventDefault();

                const type = button.getAttribute('data-template-snippet') || '';
                if (type === 'upload-image') {
                    setStatus(root, '', 'info');
                    openFilePicker({
                        mode: 'insert',
                        alignment: 'center',
                    });
                    return;
                }

                if (type === 'embed-image') {
                    setStatus(root, '', 'info');
                    openUrlImageModal('center');
                    return;
                }

                if (type === 'cta') {
                    setStatus(root, '', 'info');
                    openButtonModal();
                    return;
                }

                if (type === 'link') {
                    setStatus(root, '', 'info');
                    openLinkModal();
                    return;
                }

                const value = button.getAttribute('data-template-snippet-value') || '';
                insertHtml(resolveSnippet(type, value));
            });
        }

        if (form && !form.dataset.templateEditorSubmitBound) {
            form.dataset.templateEditorSubmitBound = '1';
            form.addEventListener('submit', () => {
                const activeRoot = form.querySelector(ROOT_SELECTOR);
                if (activeRoot && typeof activeRoot._templateEditorSync === 'function') {
                    activeRoot._templateEditorSync();
                }
            }, { capture: true });
        }

        root._templateEditorSync = syncToSource;
        root.dataset.templateEditorReady = '1';

        window.tinymce.init({
            target: editorField,
            menubar: false,
            branding: false,
            promotion: false,
            license_key: 'gpl',
            min_height: 560,
            plugins: 'advlist autolink lists link table code preview autoresize wordcount',
            toolbar_mode: 'wrap',
            toolbar: 'undo redo | blocks fontsize | bold italic underline | alignleft aligncenter alignright | bullist numlist blockquote | link table cropImage embedImage | mergeName mergeEmail quickLink quickCta quickDivider | code preview removeformat',
            block_formats: 'Paragraph=p;Heading 1=h1;Heading 2=h2;Heading 3=h3',
            font_size_formats: '12px 14px 16px 18px 20px 24px 28px 32px',
            relative_urls: false,
            remove_script_host: false,
            convert_urls: false,
            paste_data_images: false,
            object_resizing: 'img',
            resize_img_proportional: true,
            link_default_target: '_blank',
            content_style: 'body { font-family: Arial, sans-serif; font-size: 16px; line-height: 1.7; color: #0f172a; padding: 16px; } p { margin: 0 0 16px; } img { max-width: 100%; height: auto; cursor: move; } img[data-template-image=\"1\"] { user-select: none; } [data-template-image-moving=\"1\"] { opacity: 0.55; } a { color: #2563eb; } table { width: 100%; border-collapse: collapse; } td, th { border: 1px solid #cbd5e1; padding: 8px; vertical-align: top; } table[data-template-image-block=\"1\"] td { border: 0; padding: 0; } blockquote { border-left: 4px solid #93c5fd; margin: 0 0 16px; padding: 0 0 0 16px; color: #475569; }',
            setup: (editor) => {
                editor.ui.registry.addButton('mergeName', {
                    text: 'Name',
                    tooltip: 'Insert name token',
                    onAction: () => insertHtml(escapeHtml(MERGE_TOKENS.name)),
                });

                editor.ui.registry.addButton('mergeEmail', {
                    text: 'Email',
                    tooltip: 'Insert email token',
                    onAction: () => insertHtml(escapeHtml(MERGE_TOKENS.email)),
                });

                editor.ui.registry.addButton('quickCta', {
                    text: 'Button',
                    tooltip: 'Insert button link',
                    onAction: () => {
                        setStatus(root, '', 'info');
                        openButtonModal();
                    },
                });

                editor.ui.registry.addButton('quickLink', {
                    text: 'Link',
                    tooltip: 'Insert text link',
                    onAction: () => {
                        setStatus(root, '', 'info');
                        openLinkModal();
                    },
                });

                editor.ui.registry.addButton('quickDivider', {
                    text: 'Divider',
                    tooltip: 'Insert divider',
                    onAction: () => insertHtml(buildDividerSnippet()),
                });

                editor.ui.registry.addButton('cropImage', {
                    icon: 'image',
                    tooltip: 'Upload and crop image',
                    onAction: () => {
                        setStatus(root, '', 'info');
                        openFilePicker({
                            mode: 'insert',
                            alignment: 'center',
                        });
                    },
                });

                editor.ui.registry.addButton('embedImage', {
                    text: 'Embed',
                    tooltip: 'Insert image from URL',
                    onAction: () => {
                        setStatus(root, '', 'info');
                        openUrlImageModal('center');
                    },
                });

                editor.on('init', () => {
                    const activeSourceField = root.querySelector(SOURCE_SELECTOR) || sourceField;
                    const initialHtml = resolveBoundValue(root, activeSourceField, 'body');

                    if (activeSourceField && initialHtml !== '') {
                        activeSourceField.value = initialHtml;
                    }

                    editor.setContent(initialHtml || '<p></p>');
                    normalizeEditorImages(editor);
                    editorBooted = true;
                    syncToSource();

                    window.requestAnimationFrame(() => {
                        const latestHtml = resolveBoundValue(root, activeSourceField, 'body');
                        const currentHtml = (editor.getContent({ format: 'html' }) || '').trim();
                        const isPlaceholder = currentHtml === '' || currentHtml === '<p></p>' || currentHtml === '<p><br data-mce-bogus=\"1\"></p>';

                        if (latestHtml !== '' && isPlaceholder) {
                            editor.setContent(latestHtml);
                            normalizeEditorImages(editor);
                            syncToSource();
                        }
                    });
                });

                editor.on('keyup mouseup NodeChange SetContent', () => {
                    rememberSelectionBookmark();
                });

                editor.on('dragover', (event) => {
                    if (firstImageFile(event.dataTransfer && event.dataTransfer.files)) {
                        event.preventDefault();
                    }
                });

                editor.on('mousedown', (event) => {
                    if (event.button !== 0) {
                        resetImageMoveState();
                        return;
                    }

                    const imageNode = imageTargetFromNode(event.target);
                    if (!imageNode) {
                        resetImageMoveState();
                        return;
                    }

                    beginImageMove(imageNode, event);
                    event.preventDefault();
                    event.stopPropagation();
                });

                editor.on('mousemove', (event) => {
                    if (!imageMoveState.active) {
                        return;
                    }

                    trackImageMove(event);

                    if (imageMoveState.dragging) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                });

                editor.on('click', (event) => {
                    const imageNode = imageTargetFromNode(event.target);
                    if (!imageNode) {
                        return;
                    }

                    event.preventDefault();
                    event.stopPropagation();
                    window.requestAnimationFrame(() => {
                        clearSelectedImageState(editor);

                        try {
                            editor.selection.collapse(false);
                        } catch {
                            // Ignore range cleanup failures after image clicks.
                        }
                    });
                });

                editor.on('drop', (event) => {
                    const file = firstImageFile(event.dataTransfer && event.dataTransfer.files);
                    if (!file) {
                        return;
                    }

                    event.preventDefault();
                    event.stopPropagation();
                    editor.focus();
                    setSelectionFromPoint(editor, event);
                    setStatus(root, '', 'info');
                    openCropModal(file, {
                        mode: 'insert',
                        alignment: 'center',
                        selectionBookmark: captureSelectionBookmark(),
                    });
                });

                editor.on('mouseup', (event) => {
                    if (!imageMoveState.active) {
                        return;
                    }

                    if (!imageMoveState.dragging) {
                        resetImageMoveState();
                        return;
                    }

                    event.preventDefault();
                    event.stopPropagation();
                    finishImageMove(editor, event);
                    window.requestAnimationFrame(() => {
                        clearSelectedImageState(editor);
                    });
                });

                editor.on('paste', (event) => {
                    const file = firstImageFile(event.clipboardData && event.clipboardData.files);
                    if (!file) {
                        return;
                    }

                    event.preventDefault();
                    editor.focus();
                    setStatus(root, '', 'info');
                    openCropModal(file, {
                        mode: 'insert',
                        alignment: 'center',
                        selectionBookmark: captureSelectionBookmark(),
                    });
                });

                editor.on('dblclick', (event) => {
                    const anchorNode = event.target && typeof event.target.closest === 'function'
                        ? event.target.closest('a')
                        : null;
                    if (anchorNode && anchorNode.nodeName === 'A') {
                        event.preventDefault();
                        event.stopPropagation();
                        editor.selection.select(anchorNode);

                        if (anchorNode.getAttribute('data-template-button') === '1') {
                            openButtonModal();
                        } else {
                            openLinkModal();
                        }

                        return;
                    }

                    const imageNode = event.target && event.target.nodeName === 'IMG' ? event.target : null;
                    if (!imageNode || Date.now() < imageInteractionState.suppressClickUntil) {
                        return;
                    }

                    editor.selection.select(imageNode);
                    openImageModal(imageNode);
                });

                editor.on('input change undo redo keyup', () => {
                    if (!editorBooted) {
                        return;
                    }

                    syncToSource();
                });
            },
        });
    };

    const initAll = () => {
        document.querySelectorAll(ROOT_SELECTOR).forEach(initRoot);
    };

    if (!window.__templateEditorV2Bound) {
        window.__templateEditorV2Bound = true;
        document.addEventListener('DOMContentLoaded', initAll);
        document.addEventListener('livewire:initialized', initAll);
        document.addEventListener('livewire:navigated', initAll);
    }

    window.setTimeout(initAll, 0);
})();
</script>
@endpush
