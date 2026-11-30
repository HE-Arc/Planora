@extends('layouts.planora')

@section('title', 'Votre adresse e-mail')

@section('content')

<div class="auth-page">
    <div class="auth-card surface">
    <form action="{{ route('users.check') }}" method="POST">
        @csrf

        <div class="auth-field">
            <label class="form-label" for="email">
                Votre adresse e-mail
                <span aria-hidden="true">*</span>
            </label>

            <input
                class="form-input"
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autocomplete="email">
        </div>

        @error('email')
            <p class="auth-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="button button-primary auth-submit">
            Continuer
            <span aria-hidden="true">↗</span>
        </button>
    </form>

    <p class="auth-hint">
        Nous utiliserons cette adresse pour retrouver votre compte
        ou en créer un nouveau.
    </p>
</div>

</div>
@endsection

@push('styles')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endpush

@endpush