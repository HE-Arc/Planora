@extends('layouts.planora')

@section('title', 'Votre adresse e-mail')

@section('content')

<h1>Bienvenue, {{ $user->email }}!</h1>

@if (session('success'))
    <p role="status">{{ session('success') }}</p>
@endif

<form
    class="surface"
    method="POST"
    action="{{ route('users.photo.update') }}"
    enctype="multipart/form-data"
>
    @csrf

    <label class="form-label" for="profile-photo">Photo de profil</label>
    <input
        class="form-input"
        id="profile-photo"
        name="profile_photo"
        type="file"
        accept="image/jpeg,image/png"
        required
        aria-describedby="profile-photo-help @error('profile_photo') profile-photo-error @enderror"
        @error('profile_photo') aria-invalid="true" @enderror
    >

    <p id="profile-photo-help">JPG ou PNG, 2 Mo maximum.</p>

    @error('profile_photo')
        <p id="profile-photo-error" role="alert">{{ $message }}</p>
    @enderror

    <button class="button button-primary" type="submit">
        Enregistrer la photo
    </button>
</form>

<h2>Événements auxquels vous êtes inscrits</h2>

<table border="1px">
    <thead>
        <tr>
            <th>nom</th>
            <th>date</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($events as $event)
            <tr>
                <td>{{ $event->title }}</td>
                <td>Du {{ $event->starts_at }} au {{ $event->ends_at }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if ($role->name === 'organizer')
    <a href="{{ route('events.dashboard') }}" class="organizer-link">
        Accéder au tableau de bord organisateur
    </a>
@endif

<form class="logout-form" method="POST" action="{{ route('users.logout') }}">
    @csrf
    <button type="submit">Se déconnecter</button>
</form>

@endsection

@push('styles')
    @vite('resources/css/account.css')
@endpush
