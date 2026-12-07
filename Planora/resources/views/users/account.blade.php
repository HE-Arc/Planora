@extends('layouts.planora')

@section('title', 'Votre adresse e-mail')

@section('content')

<h1>Bienvenue, {{ $user->email }}!</h1>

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

<form method="POST" action="{{ route('users.logout') }}">
    @csrf
    <button type="submit">Se déconnecter</button>
</form>

@endsection

@push('styles')
    @vite('resources/css/account.css')
@endpush