@extends('layouts.planora')

@section('title', 'Explorer les événements — Planora')

@section('account')
    {{-- TODO PHP: display the signed-in account or connect the login link. --}}
    <button type="button" class="avatar" aria-label="Mon compte (bientôt disponible)" disabled>P</button>
@endsection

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
            <article class="home-card" data-home-card>
                <div class="home-card-image">
                    
                    @if(!empty($event['image_url']))
                        <img src="{{ $event->image_url }}" alt="{{ $event->title ?? 'Lieu de l’événement' }}" loading="lazy" width="600" height="460">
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
<style>
/* Home page styles, scoped to this view only. */
.home-searchbar { flex-wrap:wrap; }
.home-search { min-width:200px; }
.home-tag-picker { position:relative; flex:0 1 270px; min-width:0; }
.home-tag-toggle { display:flex; align-items:center; gap:10px; min-height:56px; height:100%; padding:14px 18px; border:1px solid var(--p-line); border-radius:14px; background:var(--p-surface); cursor:pointer; list-style:none; font-size:14px; }
.home-tag-toggle::-webkit-details-marker { display:none; }
.home-tag-toggle > svg { flex:none; width:20px; height:20px; margin-left:auto; }
.home-tag-picker[open] > .home-tag-toggle > svg { transform:rotate(180deg); }
.home-tag-badge { min-width:24px; padding:2px 7px; border-radius:20px; text-align:center; background:var(--p-accent); color:var(--p-on-accent); font-size:12px; font-weight:600; }
.home-tag-panel { position:absolute; z-index:20; top:calc(100% + 8px); right:0; width:410px; max-width:calc(100vw - 48px); max-height:75vh; overflow-y:auto; padding:18px; border:1px solid var(--p-line); border-radius:16px; background:var(--p-surface); box-shadow:0 16px 40px #0003; }
.home-tag-heading { display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:14px; }
.home-tag-close { flex:none; min-width:44px; min-height:44px; margin:-10px -10px -10px 0; border:0; border-radius:10px; background:transparent; color:var(--p-ink); font-size:24px; cursor:pointer; }
.home-tag-hint { margin:8px 0; font-size:12px; color:var(--p-muted); }
.home-tag-match { display:flex; gap:6px; min-width:0; margin:16px 0; padding:0; border:0; }
.home-tag-match legend { padding:0; margin-bottom:8px; font-size:12px; }
.home-tag-match label { display:flex; flex:1; align-items:center; gap:8px; min-height:44px; padding:8px 10px; border:1px solid var(--p-line); border-radius:10px; font-size:12px; cursor:pointer; }
.home-tag-match label:has(:checked) { border-color:var(--p-accent); background:var(--p-soft); font-weight:600; }
.home-tag-match input, .home-tag-option input { flex:none; width:18px; height:18px; margin:0; accent-color:var(--p-accent); }
.home-tag-search > label { display:block; margin-bottom:7px; font-size:12px; font-weight:600; }
.home-tag-search > input { margin:0; font-size:13px; }
.home-tag-selection { margin:14px 0 8px; }
.home-tag-chips { display:flex; flex-wrap:wrap; gap:6px; max-height:110px; overflow-y:auto; padding:3px; margin:5px -3px 0; }
.home-tag-chip { display:inline-flex; align-items:center; justify-content:space-between; gap:10px; max-width:100%; min-height:44px; padding:7px 12px; border:1px solid var(--p-line); border-radius:22px; background:var(--p-soft); color:var(--p-ink); font-size:12px; text-align:left; overflow-wrap:anywhere; cursor:pointer; }
.home-tag-chip > span:last-child { flex:none; font-size:18px; }
.home-tag-options { max-height:220px; overflow-y:auto; padding:3px; margin:0 -3px; }
.home-tag-option { display:flex; align-items:center; gap:12px; min-height:44px; margin:2px 0; padding:9px 12px; border:1px solid transparent; border-radius:10px; cursor:pointer; font-size:13px; overflow-wrap:anywhere; }
.home-tag-option:has(:checked) { background:var(--p-soft); border-color:var(--p-line); font-weight:600; }
.home-tag-option:hover, .home-tag-close:hover, .home-tag-chip:hover { background:var(--p-soft); border-color:var(--p-accent); }
.home-tag-option:focus-within, .home-tag-match label:focus-within { outline:2px solid var(--p-accent); outline-offset:1px; }
.home-tag-actions { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:12px; padding-top:12px; border-top:1px solid var(--p-line); }
.home-tag-actions > .button { margin-left:auto; font-size:12px; }
.home-tag-clear { min-height:44px; padding:6px 0; border:0; background:transparent; color:var(--p-ink); font-size:12px; text-decoration:underline; text-underline-offset:3px; cursor:pointer; }
@media(max-width:700px) { .home-tag-picker { flex-basis:auto; } .home-tag-panel { position:static; width:100%; max-width:none; max-height:none; margin-top:8px; box-shadow:none; } .home-tag-toggle { height:auto; } }
.home-searchbar > .button { flex-shrink:0; }
.home-active-filters { display:flex; align-items:center; flex-wrap:wrap; gap:12px; margin:-18px 0 30px; font-size:13px; }
.home-active-filters > span { max-width:100%; padding:7px 12px; border-radius:12px; background:var(--p-soft); overflow-wrap:anywhere; }
.home-active-filters > .button { margin-left:auto; font-size:12px; }
.home-search-errors { margin-bottom:20px; padding:12px 20px; border:1px solid var(--p-line); border-radius:12px; background:var(--p-soft); font-size:13px; }
.home-search-errors p { margin:4px 0; }
[data-home-results][aria-busy="true"] .home-grid { opacity:.55; }
.home-card-tags { display:flex; flex-wrap:wrap; gap:6px; list-style:none; margin:12px 0 0; padding:0; }
.home-card-tags li { max-width:100%; padding:4px 9px; border-radius:12px; background:var(--p-soft); font-size:10px; overflow-wrap:anywhere; }
.home-card .home-meta span { white-space:normal; overflow-wrap:anywhere; }
.home-page [hidden]{display:none!important}.home-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.home-hero{display:flex;justify-content:space-between;align-items:center;gap:30px;margin-bottom:38px}.home-hero .eyebrow{margin:0 0 18px}.home-hero h1{margin:0;font-size:clamp(36px,4.4vw,60px);font-weight:500;line-height:1.12;letter-spacing:-2px}.home-hero em{font-family:Georgia,serif;font-weight:400;color:var(--p-accent)}.home-intro{margin:20px 0 0;font-size:15px;color:var(--p-muted)}.home-stamp{flex-shrink:0;width:148px;height:148px;border:1px solid var(--p-line);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;background:var(--p-warm);transform:rotate(12deg);margin-right:25px}.home-stamp span{font-size:8px;letter-spacing:2px}.home-stamp strong{font-size:65px;line-height:1.25;font-weight:400}
.home-searchbar{display:flex;gap:16px;margin-bottom:38px}.home-search,.home-filter{display:flex;align-items:center;gap:14px;padding:16px 20px;background:var(--p-surface);border:1px solid var(--p-line);border-radius:14px}.home-search{flex:1}.home-search svg{width:22px;height:22px;flex-shrink:0;color:var(--p-muted)}.home-search input{width:100%;min-width:0;background:transparent;border:0;color:var(--p-ink);font-size:14px}.home-search input::placeholder{color:var(--p-muted)}.home-filter{min-width:270px;justify-content:space-between}.home-filter>span{font-size:11px;color:var(--p-muted)}.home-filter select{background:var(--p-surface);color:var(--p-ink);border:0;font-size:12px;cursor:pointer}
.home-section-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:20px}.home-section-heading h2,.home-create h2{margin:0;font-size:22px;font-weight:500;letter-spacing:-.6px}.home-section-heading>span{font-size:12px;color:var(--p-muted)}.home-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px}.home-card{min-width:0;background:var(--p-surface);border:1px solid var(--p-line);border-radius:19px;overflow:hidden;transition:transform .2s,box-shadow .2s}.home-card:hover{transform:translateY(-4px);box-shadow:0 12px 28px #0000000a}.home-card-image{position:relative;margin:8px;border-radius:12px;overflow:hidden;aspect-ratio:1.25;background:var(--p-soft)}.home-card-image::after{content:'';position:absolute;inset:50% 0 0;background:linear-gradient(transparent,#172f3660);pointer-events:none}.home-card-image>svg,.home-card-image>img{width:100%;height:100%;display:block;object-fit:cover}.home-tag{position:absolute;left:13px;top:13px;font-size:10px;border-radius:20px;padding:4px 10px;background:#fffefaef;color:#344c3e}.home-country{position:absolute;bottom:16px;left:17px;z-index:1;color:#fffefa;font-family:Georgia,serif;font-size:27px;letter-spacing:-.5px}.home-card-body{padding:12px 19px 18px}.home-meta{font-size:10px;color:var(--p-muted);margin:0 0 10px}.home-meta span{white-space:nowrap}.home-card h3{margin:0;font-size:18px;font-weight:600;line-height:1.35;letter-spacing:-.4px}.home-description{font-size:12px;line-height:1.7;color:var(--p-muted);margin:10px 0 0;min-height:62px}.home-card-bottom{display:flex;justify-content:space-between;align-items:center;gap:8px;border-top:1px solid var(--p-line);padding-top:16px;margin-top:18px}.home-card-bottom>span{font-size:10px;color:var(--p-muted)}.home-card-bottom strong{font-size:19px;color:var(--p-ink);font-weight:600}.home-card-link{width:33px;height:33px;display:grid;place-items:center;background:var(--p-soft);border-radius:50%;font-size:21px;flex-shrink:0}.home-card-link[href]:hover{background:var(--p-accent);color:var(--p-on-accent)}.home-create{display:flex;justify-content:space-between;align-items:center;gap:26px;background:var(--p-soft);border-radius:18px;padding:30px 34px;margin-top:42px}.home-create .eyebrow{margin:0 0 8px}.home-create>div>p:last-child{font-size:12px;color:var(--p-muted);margin:9px 0 0}.home-create .button{flex-shrink:0}.home-create button:disabled{opacity:.7;cursor:not-allowed}.home-empty{text-align:center;padding:45px 20px;border:1px dashed var(--p-line);border-radius:16px;color:var(--p-muted)}.home-empty h3{font-size:18px;color:var(--p-ink);margin:0 0 10px}.home-empty p{font-size:13px;margin:0}
@media(max-width:1050px){.home-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.home-card-image{aspect-ratio:1.6}.home-description{min-height:42px}.home-stamp{width:125px;height:125px;margin-right:0}.home-stamp span{font-size:7px}.home-create{align-items:flex-start}.home-filter{min-width:245px}}
@media(max-width:700px){.home-hero h1{font-size:38px;letter-spacing:-1.5px}.home-stamp{display:none}.home-intro{font-size:13px}.home-searchbar{flex-direction:column;gap:10px;margin-bottom:28px}.home-filter{min-width:0}.home-section-heading{align-items:flex-start}.home-section-heading h2{font-size:19px;max-width:240px}.home-section-heading>span{font-size:10px;white-space:nowrap}.home-grid{gap:12px}.home-card-image{aspect-ratio:1.05}.home-card-body{padding:10px 13px 14px}.home-card h3{font-size:16px}.home-meta span{display:block}.home-description{font-size:11px;min-height:76px}.home-card-bottom strong{font-size:17px}.home-country{font-size:23px;left:13px}.home-tag{left:10px;top:10px}.home-create{flex-direction:column;padding:25px}.home-create h2{font-size:21px}}
@media(max-width:400px){.home-grid{grid-template-columns:1fr}.home-card-image{aspect-ratio:1.5}.home-description{min-height:0}.home-meta span{display:inline}.home-section-heading{flex-direction:column;gap:8px}}
@media(prefers-reduced-motion:reduce){.home-card{transition:none}}
</style>
@endpush

@push('scripts')
<script>
// Keep native GET navigation as a fallback and refresh only the search results.
(() => {
    const picker = document.querySelector('[data-home-tag-picker]');
    const form = picker.closest('form');
    const eventSearch = form.querySelector('#home-search');
    const results = document.querySelector('[data-home-results]');
    const activeFilters = document.querySelector('[data-home-active-filters]');
    const status = document.querySelector('[data-home-search-status]');
    const error = document.querySelector('[data-home-search-error]');
    // Short-lived, page-local cache: never persist search results between visits.
    const searchCache = new Map();
    const cacheLifetime = 30_000;
    const cacheLimit = 20;
    let timer;
    let pendingRequest;
    let revision = 0;
    let resultCount = results.querySelector('#home-count').textContent;
    const toggle = picker.querySelector('summary');
    const search = picker.querySelector('#home-tag-search');
    const choices = [...picker.querySelectorAll('[data-home-tag-option]')].map(row => ({
        row,
        input: row.querySelector('input'),
        name: row.querySelector('[data-home-tag-name]').textContent.trim(),
    }));
    const badge = picker.querySelector('[data-home-tag-count]');
    const chips = picker.querySelector('[data-home-tag-chips]');
    const clear = picker.querySelector('[data-home-tag-clear]');
    const closeButton = picker.querySelector('[data-home-tag-close]');
    const normalize = text => text.trim().replace(/\s+/gu, ' ').toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');

    function filterChoices() {
        const query = normalize(search.value);
        let visible = 0;
        choices.forEach(choice => {
            choice.row.hidden = !normalize(choice.name).includes(query);
            if (!choice.row.hidden) visible++;
        });
        const selected = choices.filter(choice => choice.input.checked).length;
        picker.querySelector('[data-home-tag-empty]').hidden = !choices.length || visible > 0;
        picker.querySelector('[data-home-tag-status]').textContent = `${visible} tag${visible === 1 ? '' : 's'} disponible${visible === 1 ? '' : 's'} · ${selected} sélectionné${selected === 1 ? '' : 's'}`;
    }

    function updateSelection() {
        const selected = choices.filter(choice => choice.input.checked);
        badge.textContent = selected.length;
        badge.hidden = selected.length === 0;
        badge.setAttribute('aria-label', `${selected.length} tag${selected.length === 1 ? '' : 's'} sélectionné${selected.length === 1 ? '' : 's'}`);
        picker.querySelector('[data-home-tag-selection]').hidden = selected.length === 0;
        clear.disabled = selected.length === 0;
        chips.replaceChildren();
        selected.forEach((choice, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'home-tag-chip';
            button.setAttribute('aria-label', `Retirer ${choice.name} de la sélection`);
            const name = document.createElement('span');
            name.textContent = choice.name;
            const cross = document.createElement('span');
            cross.textContent = '×';
            cross.setAttribute('aria-hidden', 'true');
            button.append(name, cross);
            button.addEventListener('click', () => {
                choice.input.checked = false;
                updateSelection();
                (chips.children[Math.min(index, chips.children.length - 1)] || search).focus();
                queueSearch();
            });
            chips.append(button);
        });
        filterChoices();
    }

    function closePicker(restoreFocus = false) {
        picker.open = false;
        if (restoreFocus) toggle.focus();
    }

    function searchUrl() {
        const url = new URL(form.action);
        const query = eventSearch.value.trim();
        if (query) url.searchParams.set('q', query);
        choices.filter(choice => choice.input.checked).forEach(choice => url.searchParams.append('tags[]', choice.input.value));
        const mode = form.querySelector('[name="tag_match"]:checked').value;
        if (url.searchParams.has('tags[]') || mode !== 'all') url.searchParams.set('tag_match', mode);
        return url;
    }

    function restoreFilters(url) {
        eventSearch.value = url.searchParams.get('q') || '';
        const selected = new Set([...url.searchParams].filter(([key]) => /^tags\[\d*\]$/.test(key)).map(([, value]) => value));
        choices.forEach(choice => { choice.input.checked = selected.has(choice.input.value); });
        const mode = url.searchParams.get('tag_match') || 'all';
        form.querySelectorAll('[name="tag_match"]').forEach(input => { input.checked = input.value === mode; });
        updateSelection();
    }

    function cachedResults(url) {
        const entry = searchCache.get(url.href);
        if (!entry) return null;
        if (entry.expiresAt <= Date.now()) {
            searchCache.delete(url.href);
            return null;
        }
        // Keep recent searches without extending the freshness of their data.
        searchCache.delete(url.href);
        searchCache.set(url.href, entry);
        return entry.content;
    }

    function rememberResults(url, content) {
        const now = Date.now();
        for (const [key, entry] of searchCache) {
            if (entry.expiresAt <= now) searchCache.delete(key);
        }
        searchCache.delete(url.href);
        searchCache.set(url.href, { content, expiresAt: now + cacheLifetime });
        if (searchCache.size > cacheLimit) searchCache.delete(searchCache.keys().next().value);
    }

    function queueSearch(delay = 0, url = searchUrl(), saveHistory = true, forceRefresh = false) {
        // Invalidate immediately, including while the next text search is debouncing.
        const currentRevision = ++revision;
        clearTimeout(timer);
        pendingRequest?.abort();
        error.hidden = true;
        results.setAttribute('aria-busy', 'true');
        results.querySelector('#home-count').textContent = 'Recherche…';
        status.textContent = 'Recherche en cours…';
        timer = setTimeout(() => refreshResults(url, saveHistory, currentRevision, forceRefresh), delay);
    }

    async function refreshResults(url, saveHistory, currentRevision, forceRefresh) {
        const request = new AbortController();
        pendingRequest = request;
        try {
            let content = forceRefresh ? null : cachedResults(url);
            if (!content) {
                const response = await fetch(url, {
                    signal: request.signal,
                    headers: { Accept: 'text/html' },
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Impossible d’actualiser la recherche. Les derniers résultats restent affichés.');
                const nextPage = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (currentRevision !== revision) return;
                const validation = nextPage.querySelector('[data-home-validation-errors]');
                if (validation) throw new Error(`${validation.textContent.trim()} Les derniers résultats restent affichés.`);
                const nextResults = nextPage.querySelector('[data-home-results]');
                const nextFilters = nextPage.querySelector('[data-home-active-filters]');
                if (response.redirected || !nextResults || !nextFilters) {
                    throw new Error('Impossible d’actualiser la recherche. Les derniers résultats restent affichés.');
                }
                content = { results: nextResults.innerHTML, filters: nextFilters.innerHTML };
                rememberResults(url, content);
            }
            if (currentRevision !== revision) return;
            // Preserve the picker, its scroll position and the currently focused control.
            const filterHadFocus = activeFilters.contains(window.document.activeElement);
            const focusedTag = window.document.activeElement?.dataset.homeRemoveTag;
            if (saveHistory && url.href !== window.location.href) history.pushState(null, '', url);
            results.innerHTML = content.results;
            activeFilters.innerHTML = content.filters;
            resultCount = results.querySelector('#home-count').textContent;
            status.textContent = resultCount;
            window.document.querySelector('[data-home-validation-errors]')?.remove();
            if (filterHadFocus) {
                const nextFocus = [...activeFilters.querySelectorAll('[data-home-remove-tag]')].find(link => link.dataset.homeRemoveTag === focusedTag);
                (nextFocus || activeFilters.querySelector('a') || eventSearch).focus({ preventScroll: true });
            }
        } catch (failure) {
            if (currentRevision !== revision || failure.name === 'AbortError') return;
            results.querySelector('#home-count').textContent = resultCount;
            const message = failure instanceof TypeError
                ? 'Connexion interrompue. Les derniers résultats restent affichés. Vous pouvez réessayer.'
                : failure.message;
            error.querySelector('[data-home-search-error-message]').textContent = message;
            error.hidden = false;
            status.textContent = message;
        } finally {
            if (currentRevision === revision) results.setAttribute('aria-busy', 'false');
        }
    }

    picker.querySelector('[data-home-tag-search-field]').hidden = choices.length === 0;
    clear.hidden = false;
    closeButton.hidden = false;
    search.addEventListener('input', filterChoices);
    search.addEventListener('keydown', event => {
        // Searching the choices must not accidentally submit the event search.
        if (event.key === 'Enter') event.preventDefault();
    });
    choices.forEach(choice => choice.input.addEventListener('change', () => {
        updateSelection();
        queueSearch();
    }));
    clear.addEventListener('click', () => {
        choices.forEach(choice => { choice.input.checked = false; });
        updateSelection();
        search.focus();
        queueSearch();
    });
    closeButton.addEventListener('click', () => closePicker(true));
    picker.addEventListener('toggle', () => {
        if (picker.open && document.activeElement === toggle && choices.length) search.focus();
    });
    picker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && picker.open) {
            event.preventDefault();
            closePicker(true);
        }
    });
    picker.addEventListener('focusout', event => {
        if (event.relatedTarget && !picker.contains(event.relatedTarget)) closePicker();
    });
    document.addEventListener('pointerdown', event => {
        if (!picker.contains(event.target)) closePicker();
    });
    eventSearch.addEventListener('input', () => queueSearch(300));
    form.querySelectorAll('[name="tag_match"]').forEach(input => input.addEventListener('change', () => queueSearch()));
    form.addEventListener('submit', event => {
        event.preventDefault();
        queueSearch();
    });
    activeFilters.addEventListener('click', event => {
        const link = event.target.closest('[data-home-remove-tag], [data-home-reset]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (link.hasAttribute('data-home-reset')) {
            restoreFilters(new URL(form.action));
        } else {
            const choice = choices.find(choice => choice.input.value === link.dataset.homeRemoveTag);
            if (choice) choice.input.checked = false;
            updateSelection();
        }
        queueSearch();
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        restoreFilters(url);
        queueSearch(0, url, false);
    });
    document.querySelector('[data-home-search-retry]').addEventListener('click', () => {
        eventSearch.focus({ preventScroll: true });
        queueSearch(0, searchUrl(), true, true);
    });
    form.querySelectorAll('[data-home-submit]').forEach(button => { button.hidden = true; });
    const done = picker.querySelector('[data-home-tag-done]');
    done.hidden = false;
    done.addEventListener('click', () => closePicker(true));
    updateSelection();
    if (!document.querySelector('[data-home-validation-errors]')) {
        rememberResults(searchUrl(), { results: results.innerHTML, filters: activeFilters.innerHTML });
    }
})();
</script>
@endpush
