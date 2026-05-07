@extends('layouts.app')

@section('body-class', 'mti-body')

@section('body')
    <div class="mti-site">
        <x-navbar />

        <main>
            {{ $slot }}
        </main>

        <x-footer />
    </div>
@endsection
