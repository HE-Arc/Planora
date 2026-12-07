@extends('layouts.planora')

@section('title', 'Tableau des événements')

@section('content')

<h2>Tableau des événements</h2>

<table border="1px">
    <thead>
        <tr>
            <th>nom</th>
            <th>supprimer</th>
            <th>modifier</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($events as $event)
            <tr>
                <td>{{ $event->title }}</td>
                <td>
                    <form method="POST" action="{{ route('events.destroy', $event->id) }}" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet événement ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
                <td>
                    <a href="{{ route('events.edit', $event->id) }}">
                        Modifier
                    </a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

@endsection

@push('styles')
    @vite('resources/css/dashboard.css')
@endpush