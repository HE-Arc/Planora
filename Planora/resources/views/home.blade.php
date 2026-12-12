@extends('layouts.planora')

@section('title', 'Explorer les événements — Planora')

@section('content')
<div class="home-page">
    <section class="home-hero" aria-labelledby="home-title">
        <div>
            <p class="eyebrow">DES RENCONTRES PRÈS DE CHEZ VOUS</p>
            <h1 id="home-title">Votre prochaine histoire<br>commence <em>ici.</em></h1>
            <p class="home-intro">Des activités près de chez vous. Des personnes à rencontrer.<br>Et de bons moments à partager.</p>
        </div>
        <div class="home-stamp" aria-hidden="true"><span>ORGANISONS </span><strong>↗</strong><span>ENSEMBLE</span></div>
    </section>

    @if ($errors->any())
        <div class="home-search-errors" role="alert" data-home-validation-errors>
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <form class="home-searchbar" method="GET" action="{{ route('events.index') }}" role="search" aria-label="Trouver un événement">
        <label class="home-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><span class="home-sr-only">Rechercher un événement</span><input id="home-search" name="q" type="search" maxlength="200" placeholder="Un événement, un lieu, un tag…" value="{{ $search }}" autocomplete="off"></label>
        <details class="home-tag-picker" data-home-tag-picker>
            <summary class="home-tag-toggle">
                <span>Filtrer par tags</span>
                <span class="home-tag-badge" data-home-tag-count @if($selectedTags->isEmpty()) hidden @endif>{{ $selectedTags->count() }}</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="home-tag-panel">
                <div class="home-tag-heading"><strong>Quels tags vous intéressent ?</strong><button type="button" class="home-tag-close" data-home-tag-close aria-label="Fermer le filtre de tags" hidden>×</button></div>
                <p class="home-tag-hint">Cochez un ou plusieurs tags pour affiner les résultats.</p>
                <fieldset class="home-tag-match">
                    <legend>Afficher les événements avec</legend>
                    <label><input type="radio" name="tag_match" value="all" @checked($tagMatch === 'all')><span>Tous les tags</span></label>
                    <label><input type="radio" name="tag_match" value="any" @checked($tagMatch === 'any')><span>Au moins un tag</span></label>
                </fieldset>
                <div class="home-tag-search" data-home-tag-search-field hidden>
                    <label for="home-tag-search">Rechercher un tag</label>
                    <input class="form-input" id="home-tag-search" type="search" placeholder="Tapez le nom d’un tag…" autocomplete="off" aria-controls="home-tag-options">
                </div>
                <div class="home-tag-selection" data-home-tag-selection hidden>
                    <span class="home-tag-hint">Votre sélection</span>
                    <div class="home-tag-chips" data-home-tag-chips></div>
                </div>
                <p class="home-tag-hint" data-home-tag-status role="status">{{ $tags->count() }} {{ $tags->count() === 1 ? 'tag disponible' : 'tags disponibles' }}</p>
                <div class="home-tag-options" id="home-tag-options" role="group" aria-label="Tags disponibles">
                    @forelse ($tags as $tag)
                        <label class="home-tag-option" data-home-tag-option>
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked($selectedTags->contains('id', $tag->id))>
                            <span data-home-tag-name>{{ $tag->name }}</span>
                        </label>
                    @empty
                        <p class="home-tag-hint">Aucun tag disponible pour le moment.</p>
                    @endforelse
                    <p class="home-tag-hint" data-home-tag-empty hidden>Aucun tag trouvé. Essayez un autre mot.</p>
                </div>
                <div class="home-tag-actions">
                    <button type="button" class="home-tag-clear" data-home-tag-clear hidden>Tout désélectionner</button>
                    <button class="button button-primary" type="submit" data-home-submit>Appliquer</button>
                    <button class="button button-secondary" type="button" data-home-tag-done hidden>Fermer</button>
                </div>
            </div>
        </details>
        <button class="button button-primary" type="submit" data-home-submit>Rechercher</button>
    </form>
    <p class="home-sr-only" data-home-search-status role="status"></p>
    <div class="home-search-errors" data-home-search-error hidden>
        <p data-home-search-error-message></p>
        <button class="button button-secondary" type="button" data-home-search-retry>Réessayer</button>
    </div>
    <div data-home-active-filters>
    @if ($search !== '' || $selectedTags->isNotEmpty())
        <div class="home-active-filters" role="group" aria-label="Filtres appliqués">
            @if ($search !== '')<span>Recherche : « {{ $search }} »</span>@endif
            @if ($selectedTags->isNotEmpty())
                <span>{{ $tagMatch === 'all' ? 'Tous ces tags' : 'Au moins un de ces tags' }} :</span>
                @foreach ($selectedTags as $tag)
                    <a class="home-tag-chip" data-home-remove-tag="{{ $tag->id }}" href="{{ route('events.index', ['q' => $search, 'tag_match' => $tagMatch, 'tags' => $selectedTags->where('id', '!=', $tag->id)->pluck('id')->values()->all()]) }}" aria-label="Retirer le filtre {{ $tag->name }}">{{ $tag->name }} <span aria-hidden="true">×</span></a>
                @endforeach
            @endif
            <a class="button button-secondary" href="{{ route('events.index') }}" data-home-reset>Réinitialiser</a>
        </div>
    @endif
    </div>

    <section aria-labelledby="home-trips-title" data-home-results>
        <div class="home-section-heading"><h2 id="home-trips-title">Des événements qui donnent envie</h2><span id="home-count">{{ $events->count() }} {{ $events->count() === 1 ? 'événement à découvrir' : 'événements à découvrir' }}</span></div>

        <div class="home-grid">
            @foreach($events as $event)
            @php($coverUrl = $event->coverImageUrl())
            <article class="home-card" data-home-card>
                <div class="home-card-image">
                    
                    @if($coverUrl)
                        <img src="{{ $coverUrl }}" alt="{{ $event->title ?? 'Lieu de l’événement' }}" loading="lazy" width="600" height="460">
                    @else
                        {{-- Decorative fallback illustration; replace with the event photo. --}}
                        <svg viewBox="0 0 300 230" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                            @switch($event['scene'] ?? 'coast')
                                @case('village')
                                    <path fill="#e7d8bf" d="M0 0h300v230H0z"/><circle fill="#fff0cc" cx="222" cy="58" r="29"/><path fill="#a5b39a" d="M0 160Q90 80 180 160T300 150v80H0z"/><path fill="#c59272" d="M25 118h70v112H25zM115 90h66v140h-66zM207 133h76v97h-76z"/><path fill="#8b6152" d="m16 118 44-31 44 31zm90-28 42-35 42 35zm92 43 44-30 49 30z"/><path fill="#edcf9c" d="M45 150h15v25H45zM143 116h15v26h-15zM225 156h15v26h-15z"/>
                                    @break
                                @case('mountain')
                                    <path fill="#cedde4" d="M0 0h300v230H0z"/><circle fill="#f9efd4" cx="220" cy="54" r="26"/><path fill="#8a9ca6" d="m-30 230 130-190 130 190z"/><path fill="#e9eddf" d="m100 40-29 43 28-10 17 13 16-1z"/><path fill="#526f79" d="m100 230 126-147 120 147z"/><path fill="#a0bcc0" d="M0 190q100-20 190 30l110-22v32H0z"/>
                                    @break
                                @case('desert')
                                    <path fill="#e9c9b5" d="M0 0h300v230H0z"/><circle fill="#fff0cb" cx="206" cy="61" r="33"/><path fill="#d5ab82" d="M0 135q100-80 210 0t90 0v95H0z"/><path fill="#b97e5c" d="M0 194q130-130 300-10v46H0z"/><path fill="#956747" d="M0 230q130-68 300-20v20z"/>
                                    @break
                                @default
                                    <path fill="#cbded8" d="M0 0h300v230H0z"/><circle fill="#fff0cb" cx="216" cy="58" r="31"/><path fill="#86aaa4" d="M0 124q82-14 157 13t143-6v99H0z"/><path fill="#dfcda8" d="M0 151q80 7 148 52t152 8v19H0z"/><path fill="#558c87" d="M0 180q68-4 130 43l25 7H0z"/><path fill="none" stroke="#eef4e7" stroke-width="2" opacity=".6" d="M30 147h58m79 13h75m-100 24h45"/>
                            @endswitch
                        </svg>
                    @endif
                </div>
                <div class="home-card-body">
                    <p class="home-meta">{{ $event->starts_at ? \Carbon\Carbon::parse($event->starts_at)->format('d/m/Y H:i') : 'Date à préciser' }} <span>· {{ $event->location?->name ?? 'Lieu à préciser' }}</span></p>
                    <h3>{{ $event->title ?? 'Un nouvel événement' }}</h3>
                    @if ($event->tags->isNotEmpty())
                        <ul class="home-card-tags" aria-label="Tags de l’événement">
                            @foreach ($event->tags as $tag)<li>{{ $tag->name }}</li>@endforeach
                        </ul>
                    @endif
                    <p class="home-description">{{ $event->description ?? 'Les détails de cet événement arrivent bientôt.' }}</p>
                    <div class="home-card-bottom">
                        <span>
                            @if(isset($event->price))
                                <strong>{{ $event->price }} €</strong> / personne
                            @else
                                <strong>Tarif à préciser</strong>
                            @endif
                        </span>
                          <a class="btn btn-info" href="{{ route('events.show',$event->id) }}">Afficher</a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
        <div id="home-empty" class="home-empty" @if($events->isNotEmpty()) hidden @endif><h3>{{ $search !== '' || $selectedTags->isNotEmpty() ? 'Aucun événement ne correspond à votre recherche.' : 'Aucun événement pour le moment.' }}</h3><p>{{ $search !== '' || $selectedTags->isNotEmpty() ? 'Essayez un autre mot-clé, retirez un tag ou réinitialisez les filtres.' : 'Proposez une activité ou revenez découvrir les prochains événements.' }}</p></div>
    </section>

    <aside class="home-create"><div><p class="eyebrow">ET SI ON SUIVAIT VOTRE ENVIE ?</p><h2>Le prochain événement, c’est peut-être le vôtre.</h2><p>Une soirée jeux, un atelier, une rencontre ? Proposez votre idée.</p></div>
        {{-- TODO PHP: add user rights. --}}
        <a class="button button-primary" href="{{ route('events.create') }}">Proposer un événement <span aria-hidden="true">＋</span></a>
    </aside>
</div>
@endsection

@push('styles')
    @vite('resources/css/home.css')
@endpush

@push('scripts')
    @vite('resources/js/home.js')
@endpush
