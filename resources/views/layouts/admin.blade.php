@extends('layouts.app')

@section('body-class', 'bg-[#edf6ff] text-slate-900')

@section('body')
    <div class="min-h-screen lg:flex lg:h-screen lg:overflow-hidden">
        <x-sidebar-admin />

        <div class="flex min-w-0 flex-1 flex-col bg-[radial-gradient(circle_at_top_right,_rgba(56,189,248,0.18),_transparent_24%),linear-gradient(180deg,_rgba(255,255,255,0.72),_rgba(219,234,254,0.48))] lg:h-screen lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
            <div class="flex-1 p-6 lg:p-8">
                {{ $slot }}
            </div>
        </div>
    </div>
@endsection
