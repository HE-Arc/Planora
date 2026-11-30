@extends('layouts.planora')

@section('title', 'Entrez votre mot de passe')

@section('content')

<div class="auth-page">
    <div class="auth-card surface">
        <form action="{{ route('users.login') }}" method="POST">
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
                    Entez votre mot de passe : 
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