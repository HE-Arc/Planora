@extends('layouts.planora')

@section('title', 'Créez votre mot de passe')

@section('content')

<div class="auth-page">
    <div class="auth-card surface">
        <form action="{{ route('users.register') }}" method="POST">
            <input
                class="form-input"
                id="email"
                name="email"
                value="{{ $email }}"
                required
                type="hidden">
            @csrf

            <div class="auth-field">
                <label class="form-label" for="password">
                    Créez votre mot de passe : 
                    <span aria-hidden="true">*</span>
                </label>

                <input
                    class="form-input"
                    id="password"
                    name="password"
                    type="password"
                    value="{{ old('password') }}"
                    required
                    autocomplete="password">

                <label class="form-label" for="password2">
                    Confirmé votre mot de passe : 
                    <span aria-hidden="true">*</span>
                </label>

                <input
                    class="form-input"
                    id="password2"
                    name="password2"
                    type="password"
                    value="{{ old('password2') }}"
                    required
                    autocomplete="password2">
            </div>
            @error('password')
                <p class="auth-error">{{ $message }}</p>
            @enderror

            <button type="submit" class="button button-primary auth-submit">
                Continuer
                <span aria-hidden="true">↗</span>
            </button>

        </form>
    </div>
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endpush