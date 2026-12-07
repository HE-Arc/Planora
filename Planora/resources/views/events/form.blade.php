@extends('layouts.planora')

@section('title', 'Votre événement — Planora')

@section('content')
{{-- The controller supplies $event with its location, organizer and tags relations.
     TODO PHP: enforce authorization on the server. --}}
@php
    $mode = in_array($mode ?? 'view', ['view', 'create', 'edit'], true) ? ($mode ?? 'view') : 'view';
    $selectedTagIds = (array) old('tags', session()->hasOldInput() ? [] : $event->tags->modelKeys());
    $newTagInput = old('new_tags', '');
    $newTagInput = is_array($newTagInput) ? implode(', ', array_filter($newTagInput, 'is_string')) : (is_string($newTagInput) ? $newTagInput : '');
    $tagChoices = $tags ?? $event->tags;
    $tagSummary = $tagChoices->whereIn('id', $selectedTagIds)->pluck('name')
        ->concat(explode(',', $newTagInput))->map(fn ($name) => trim($name))
        ->filter(fn ($name) => $name !== '')->unique(fn ($name) => mb_strtolower($name))->implode(', ');
    $tagErrors = $errors->has('tags') || $errors->has('tags.*');
    $newTagErrors = $errors->has('new_tags') || $errors->has('new_tags.*');
    $selectedLocationId = old('location_id', $event->location_id);
    $selectedLocationId = is_scalar($selectedLocationId) ? (string) $selectedLocationId : '';
    $newLocationName = old('new_location.name', '');
    $newLocationName = is_string($newLocationName) ? $newLocationName : '';
    $newLocationAddress = old('new_location.address', '');
    $newLocationAddress = is_string($newLocationAddress) ? $newLocationAddress : '';
@endphp
<div class="trip-page" data-trip-page data-mode="{{ $mode }}">
    <div class="trip-topline">
        {{-- TODO PHP: provide $backUrl once the home/listing page is implemented. --}}
        @if(!empty($backUrl))<a class="trip-back" href="{{ $backUrl }}">← Tous les événements</a>@else<span class="trip-back">DES MOMENTS À PARTAGER</span>@endif
    </div>
    <header class="trip-heading">
        <div><p class="eyebrow" data-display="eyebrow">{{ $event->location?->name ?? 'Lieu à préciser' }} · {{ $event->tags->pluck('name')->join(', ') ?: 'Aucun tag' }}</p><h1 data-mode-title>{{ $mode === 'create' ? 'Et si on se retrouvait ?' : ($event->title ?? 'Votre prochain événement') }}</h1><p class="trip-lead" data-mode-subtitle>{{ $mode === 'create' ? 'Quelques détails pour donner envie de participer.' : ($mode === 'edit' ? 'Affinez les détails de votre événement.' : 'Une parenthèse pour soi. Des souvenirs à plusieurs.') }}</p></div>
        <span class="trip-status" data-read>{{ $event->status ?? 'Statut à confirmer' }}</span>
    </header>
    @if (session('success'))
        <p class="trip-feedback" role="status">
            {{ session('success') }}
        </p>
    @endif

    @if ($errors->any())
        <div class="trip-feedback" role="alert">
            <p>Certains champs doivent être corrigés :</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form
        class="trip-layout"
        data-trip-form
        @if ($mode !== 'view')
            method="POST"
            action="{{ $mode === 'create'
                ? route('events.store')
                : route('events.update', $event) }}"
        @endif>
        @if ($mode !== 'view')
            @csrf

            @if ($mode === 'edit')
                @method('PATCH')
            @endif
        @endif
        <div class="trip-main">
            <section class="trip-gallery" aria-label="Aperçu de l’événement">
                {{-- The gallery displays the event's single stored image URL. --}}
                <div class="trip-gallery-image" data-gallery-image>
                    <svg viewBox="0 0 800 440" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration de paysage"><path fill="#cbded8" d="M0 0h800v440H0z"/><circle fill="#fff0cb" cx="585" cy="110" r="64"/><path fill="#9db7a1" d="M0 215q190-115 360 0t440-10v235H0z"/><path fill="#77a4a0" d="M0 275q210-40 450 20t350-15v160H0z"/><path fill="#decaa6" d="M0 292q170 5 370 130l430-55v73H0z"/><path fill="#4c817e" d="M0 350q140-18 300 90H0z"/><path fill="none" stroke="#edf2e5" stroke-width="3" opacity=".65" d="M115 284h130m210 36h110m55-29h95"/></svg>
                </div>
                <span class="trip-gallery-caption" data-display="location">{{ $event->location?->name ?? 'Lieu à préciser' }}</span>
                <div class="trip-gallery-controls"><button type="button" data-gallery-prev aria-label="Photo précédente">←</button><span data-gallery-counter aria-live="polite">Illustration</span><button type="button" data-gallery-next aria-label="Photo suivante">→</button></div>
                <span class="trip-gallery-label">UN MOMENT À PARTAGER</span>
            </section>
            <div class="trip-upload" data-write>
                {{-- TODO PHP: implement validated image uploads and decide whether
                     to support multiple images; Event currently stores one image_url. --}}
                <label for="trip-photos"><span aria-hidden="true">↥</span><strong>Ajoutez vos photos</strong><small>JPG ou PNG · aperçu local uniquement</small></label>
                <input id="trip-photos" type="file" accept="image/jpeg,image/png" multiple>
                <p class="trip-hint" data-photo-feedback role="status">Aucune photo sélectionnée.</p>
            </div>

            <section class="trip-story" data-read>
                <p class="eyebrow">L’ESPRIT DE L'ÉVÈNEMENT</p><h2>Du temps pour soi.<br><em>Des souvenirs à plusieurs.</em></h2>
                <p class="trip-description" data-display="description">{{ $event->description ?? 'Le programme de cet évènement arrive bientôt.' }}</p>
                <dl class="trip-facts"><div><dt>Âge minimum</dt><dd data-display="min_age">{{ isset($event->min_age) ? $event->min_age.($event->min_age == 1 ? ' an' : ' ans') : 'À préciser' }}</dd></div><div><dt>Le groupe</dt><dd data-display="max_participants">{{ isset($event->max_participants) ? $event->participants()->count().' inscrits sur '.$event->max_participants.' places ' : 'À préciser' }}</dd></div><div><dt>Les tags</dt><dd data-display="tags">{{ $event->tags->pluck('name')->join(', ') ?: 'Aucun tag' }}</dd></div></dl>
            </section>
            <section class="surface trip-fields" data-write aria-labelledby="trip-story-heading">
                <div class="trip-section-heading"><h2 id="trip-story-heading">01 · Racontez l’événement</h2><span>L’envie commence ici</span></div>
                <label class="form-label" for="trip-title">Titre de l’événement <span aria-hidden="true">*</span></label><input class="form-input" id="trip-title" name="title" required maxlength="255" placeholder="Une soirée jeux de société" value="{{ old('title', $event->title) }}">
                <div class="trip-columns trip-location-tags">
                    <div>
                        <label class="form-label" for="trip-location">Lieu <span aria-hidden="true">*</span></label>
                        <div class="trip-select">
                            <select class="form-input" id="trip-location" name="location_id" required @if($errors->has('location_id')) aria-invalid="true" aria-describedby="trip-location-error" @endif>
                                <option value="">Choisir un lieu</option>
                                @foreach(($locations ?? collect([$event->location])->filter()) as $location)
                                    <option value="{{ $location->id }}" @selected($selectedLocationId === (string) $location->id)>{{ $location->name }}</option>
                                @endforeach
                                @if($mode === 'create')
                                    <option value="new" @selected($selectedLocationId === 'new')>＋ Ajouter un lieu…</option>
                                @endif
                            </select>
                            <svg class="trip-select-arrow" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
                        </div>
                        @error('location_id')<p class="trip-field-error" id="trip-location-error">{{ $message }}</p>@enderror
                    </div>
                    <fieldset class="trip-tags">
                        <legend class="form-label" id="trip-tags-label">Tags <span class="trip-tags-optional">Facultatif</span></legend>
                        <details class="trip-tag-picker" data-tag-picker @if($tagErrors || $newTagErrors) open @endif>
                            <summary class="form-input trip-tag-toggle" aria-labelledby="trip-tags-label trip-tags-selection">
                                <span id="trip-tags-selection" data-tag-summary title="{{ $tagSummary }}">{{ $tagSummary ?: 'Choisir des tags' }}</span>
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
                            </summary>
                            <div class="trip-tag-panel">
                                <p class="trip-hint">Cliquez sur un tag pour le sélectionner ou le retirer.</p>
                                <div class="trip-tag-search" data-tag-search-wrapper hidden>
                                    <label class="form-label" for="trip-tag-search">Rechercher un tag existant</label>
                                    <input class="form-input" type="search" id="trip-tag-search" placeholder="Ex. : Musique" autocomplete="off" aria-controls="trip-tag-options">
                                </div>
                                <div class="trip-tag-options" id="trip-tag-options">
                                    @forelse($tagChoices as $tag)
                                        <label class="trip-tag-choice" data-tag-choice>
                                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTagIds))>
                                            <span data-tag-name>{{ $tag->name }}</span>
                                        </label>
                                    @empty
                                        <p class="trip-hint">Aucun tag disponible. Vous pouvez en créer ci-dessous.</p>
                                    @endforelse
                                </div>
                                <p class="trip-hint" data-tag-empty role="status" hidden>Aucun tag ne correspond à cette recherche.</p>
                                <p class="trip-hint" data-tag-count role="status" hidden></p>
                                <details class="trip-new-tags" @if($newTagInput !== '' || $newTagErrors) open @endif>
                                    <summary>Créer des tags</summary>
                                    <label class="form-label" for="trip-new-tags">Noms des nouveaux tags</label>
                                    <input class="form-input" id="trip-new-tags" name="new_tags" value="{{ $newTagInput }}" placeholder="Ex. : Jeux de société, Rencontre" autocomplete="off" aria-describedby="trip-new-tags-help">
                                    <p class="trip-hint" id="trip-new-tags-help">Séparez les noms par des virgules ou appuyez sur Entrée. Jusqu’à 10 tags de 50 caractères, créés à l’enregistrement.</p>
                                    <div class="trip-tag-preview" data-new-tag-preview role="group" aria-label="Nouveaux tags à ajouter"></div>
                                    <p class="trip-hint" data-new-tag-status role="status" hidden></p>
                                </details>
                                <button class="button button-secondary trip-tag-done" type="button" data-tag-done hidden>Terminer</button>
                            </div>
                        </details>
                    </fieldset>
                </div>
                @if($mode === 'create')
                    {{-- JavaScript collapses inactive fields; server validation also works without it. --}}
                    <fieldset class="trip-new-location" data-new-location>
                        <legend>Nouveau lieu</legend>
                        <p class="trip-hint" id="trip-new-location-help">Choisissez « Ajouter un lieu… » pour utiliser ces informations. Le lieu sera créé à l’enregistrement de l’événement.</p>
                        @error('new_location')<p class="trip-field-error">{{ $message }}</p>@enderror
                        <div class="trip-columns">
                            <div>
                                <label class="form-label" for="trip-location-name">Nom du lieu <span aria-hidden="true">*</span></label>
                                <input class="form-input" id="trip-location-name" name="new_location[name]" maxlength="255" value="{{ $newLocationName }}" placeholder="Ex. : Maison de quartier" aria-describedby="trip-new-location-help @error('new_location.name') trip-location-name-error @enderror" @if($errors->has('new_location.name')) aria-invalid="true" @endif>
                                @error('new_location.name')<p class="trip-field-error" id="trip-location-name-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="form-label" for="trip-location-address">Adresse <span aria-hidden="true">*</span></label>
                                <input class="form-input" id="trip-location-address" name="new_location[address]" maxlength="255" value="{{ $newLocationAddress }}" placeholder="Rue, numéro, code postal et ville" aria-describedby="trip-new-location-help @error('new_location.address') trip-location-address-error @enderror" @if($errors->has('new_location.address')) aria-invalid="true" @endif>
                                @error('new_location.address')<p class="trip-field-error" id="trip-location-address-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>
                @endif
                <label class="form-label" for="trip-description">Votre idée, en quelques mots <span aria-hidden="true">*</span></label><textarea class="form-input" id="trip-description" name="description" rows="6" required placeholder="Le programme, les envies, ce que vous aimeriez partager…">{{ old('description', $event->description) }}</textarea><p class="trip-hint">Les champs marqués d’un * sont obligatoires.</p>
            </section>
        </div>
        <aside class="trip-sidebar">
            <section class="surface trip-booking" data-read aria-label="Informations et inscription">
                <p class="eyebrow">ENVIE DE PARTICIPER ?</p><p class="trip-price"><span data-display="price">{{ $event->price ?? '—' }}</span> € <small>/ personne</small></p><p class="trip-hint">Tarif par personne</p>
                {{-- TODO PHP: define which registration statuses consume a place,
                     then calculate the remaining capacity. --}}
                <dl class="trip-booking-facts"><div><dt>Début</dt><dd data-display="starts_at">{{ !empty($event->starts_at) ? \Carbon\Carbon::parse($event->starts_at)->format('d/m/Y H:i') : 'À préciser' }}</dd></div><div><dt>Fin</dt><dd data-display="ends_at">{{ !empty($event->ends_at) ? \Carbon\Carbon::parse($event->ends_at)->format('d/m/Y H:i') : 'À préciser' }}</dd></div><div><dt>Disponibilités</dt><dd>À confirmer</dd></div></dl>
                {{-- TODO PHP: connect registration and check availability and permissions on the server. --}}
                <button class="button button-primary trip-full" type="submit" data-register form="event-registration" {{ $event->participants()->count() >= $event->max_participants && !$event->participants()->where('users.id', 1)->exists() ? 'disabled' : '' }} >  {{-- TODO: implement logined user instead of temporary test value --}}
                    @if($event->participants()->where('users.id', 1)->exists())   {{-- TODO: implement logined user instead of temporary test value --}}
                        Ce désinscrire.
                    @elseif($event->participants()->count() >= $event->max_participants)
                        Complet !
                    @else
                        Ça me tente ! <span aria-hidden="true">↗</span>
                    @endif
                </button>  {{-- TODO: text change if logined user is already regitered to this event --}}
                <p class="trip-hint trip-center">Un premier échange, puis on prépare le départ ensemble.</p>

                <div class="trip-organizer"><span class="avatar" aria-hidden="true">{{ mb_substr($event->organizer?->email ?? 'P', 0, 1) }}</span><div><small>L’organisateur</small><strong>{{ $event->organizer?->email ?? 'Organisateur à préciser' }}</strong></div></div><p class="trip-contact">Contact : <span data-display="contact">{{ $event->organizer?->email ?? 'Contact à préciser' }}</span></p>
                {{-- TODO PHP: provide $createTripUrl once events.create renders the creation form. --}}
                @if(!empty($createTripUrl))<a href="{{ $createTripUrl }}" class="button button-secondary trip-full">＋ Proposer mon événement</a>@endif
            </section>
            <section class="surface trip-practical" data-write aria-labelledby="trip-practical-heading">
                <h2 id="trip-practical-heading">02 · Les petits détails</h2>
                <label class="form-label" for="trip-starts-at">Date et heure de début <span aria-hidden="true">*</span></label><input class="form-input" id="trip-starts-at" type="datetime-local" name="starts_at" required value="{{ old('starts_at', !empty($event->starts_at) ? \Carbon\Carbon::parse($event->starts_at)->format('Y-m-d\TH:i') : '') }}">
                <label class="form-label" for="trip-ends-at">Date et heure de fin <span aria-hidden="true">*</span></label><input class="form-input" id="trip-ends-at" type="datetime-local" name="ends_at" required value="{{ old('ends_at', !empty($event->ends_at) ? \Carbon\Carbon::parse($event->ends_at)->format('Y-m-d\TH:i') : '') }}">
                <div class="trip-columns"><div><label class="form-label" for="trip-capacity">Nombre de places <span aria-hidden="true">*</span></label><input class="form-input" id="trip-capacity" name="max_participants" type="number" min="1" step="1" required placeholder="6" value="{{ old('max_participants', $event->max_participants) }}"></div><div><label class="form-label" for="trip-price">Tarif / personne (€) <span aria-hidden="true">*</span></label><input class="form-input" id="trip-price" name="price" type="number" min="0" max="999999.99" step="0.01" required placeholder="10" value="{{ old('price', $event->price ?? 0) }}"></div></div>
                <label class="form-label" for="trip-age">Âge minimum <span aria-hidden="true">*</span></label><input class="form-input" id="trip-age" name="min_age" type="number" min="0" step="1" required placeholder="18" value="{{ old('min_age', $event->min_age ?? 0) }}">
                <label class="form-label" for="trip-contact">Contact de l’organisateur</label><input class="form-input" id="trip-contact" type="email" readonly value="{{ $event->organizer?->email ?? '' }}" placeholder="Contact à préciser">
                <button class="button button-primary trip-full" type="submit"><span data-submit-label>{{ $mode === 'create' ? 'Proposer l’événement' : 'Enregistrer les modifications' }}</span><span aria-hidden="true">↗</span></button>
                <p class="trip-hint trip-center">Les petits détails font les beaux événements.</p>
            </section>
        </aside>
        <p class="trip-feedback" data-feedback role="status" hidden></p>
    </form>

    @if ($mode === "view")
        <form 
            id="event-registration" 
            method="POST" 
            action="{{ route('events.register', $event->id) }}" {{-- TODO PHP: --}}
        >
        @csrf
        </form>
    @endif

</div>
@endsection

@push('styles')
<style>
.trip-location-tags { position:relative; }
.trip-location-tags > div { min-width:0; }
.trip-select { position:relative; }
.trip-select select { appearance:none; padding-right:44px; }
.trip-select-arrow { position:absolute; right:14px; top:50%; width:18px; height:18px; transform:translateY(-50%); pointer-events:none; }
.trip-new-location { min-width:0; margin:20px 0 0; padding:12px 16px 16px; border:1px solid var(--p-line); border-radius:12px; }
.trip-new-location legend { padding:0 6px; font-size:13px; font-weight:600; }
.trip-new-location > .trip-hint { margin-top:0; }
.trip-field-error { margin:8px 0 0; color:var(--p-ink); font-size:12px; font-weight:600; }
.trip-new-location .trip-columns > div { min-width:0; }
@media (max-width:1000px) { .trip-new-location .trip-columns { grid-template-columns:1fr; gap:0; } }
.trip-tags { min-width:0; margin:20px 0 0; padding:0; border:0; }
.trip-tags legend { padding:0; margin:0 0 8px; }
.trip-tags-optional { margin-left:8px; color:var(--p-muted); font-weight:400; }
.trip-tags .trip-hint { margin-top:8px; font-size:12px; }
.trip-tag-toggle { display:flex; align-items:center; gap:10px; cursor:pointer; list-style:none; }
.trip-tag-toggle::-webkit-details-marker { display:none; }
.trip-tag-toggle > span { flex:1; min-width:0; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
.trip-tag-toggle > svg { flex:none; width:18px; height:18px; }
.trip-tag-picker[open] > .trip-tag-toggle > svg { transform:rotate(180deg); }
.trip-tag-panel { position:absolute; z-index:10; top:calc(100% + 8px); right:0; width:min(460px,100%); max-height:min(440px,60vh); overflow-y:auto; overscroll-behavior:contain; padding:18px; border:1px solid var(--p-line); border-radius:14px; background:var(--p-surface); box-shadow:0 12px 32px #0003; }
.trip-tag-panel > .trip-hint:first-child { margin-top:0; }
.trip-tag-done { display:flex; min-height:44px; margin:16px 0 0 auto; padding:8px 16px; font-size:12px; }
.trip-tag-search { margin:14px 0; }
.trip-tag-search .form-label { margin-top:0; }
.trip-tag-options { display:flex; flex-wrap:wrap; gap:8px; padding:5px; margin:10px -5px 0; }
.trip-tag-choice { display:inline-flex; align-items:center; gap:9px; min-height:44px; max-width:100%; padding:9px 14px; border:1px solid var(--p-line); border-radius:24px; background:var(--p-bg); font-size:13px; cursor:pointer; overflow-wrap:anywhere; }
.trip-tag-choice:hover { border-color:var(--p-accent); }
.trip-tag-choice:has(:checked) { background:var(--p-soft); border-color:var(--p-accent); font-weight:600; }
.trip-tag-choice:focus-within { outline:2px solid var(--p-accent); outline-offset:2px; }
.trip-tag-choice input { flex:none; width:18px; height:18px; margin:0; accent-color:var(--p-accent); cursor:pointer; }
.trip-new-tags { margin-top:14px; padding-top:8px; border-top:1px solid var(--p-line); }
.trip-new-tags > summary { display:flex; align-items:center; gap:8px; min-height:44px; cursor:pointer; list-style:none; font-size:13px; font-weight:600; }
.trip-new-tags > summary::-webkit-details-marker { display:none; }
.trip-new-tags > summary::before { content:'+'; font-size:18px; }
.trip-new-tags[open] > summary::before { content:'−'; }
.trip-new-tags .form-label { margin-top:8px; }
.trip-tag-preview { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
.trip-tag-preview:empty { display:none; }
.trip-tag-draft { display:inline-flex; align-items:center; gap:8px; max-width:100%; padding-left:12px; border:1px dashed var(--p-accent); border-radius:24px; background:var(--p-soft); font-size:13px; overflow-wrap:anywhere; }
.trip-tag-draft small { color:var(--p-muted); font-size:10px; }
.trip-tag-remove { flex:none; min-width:44px; min-height:44px; padding:8px; border:0; border-radius:50%; background:transparent; color:var(--p-ink); cursor:pointer; }
.trip-tag-remove:hover { background:var(--p-line); }
@media (min-width:761px) and (max-width:1000px), (max-width:520px) {
    .trip-columns.trip-location-tags { grid-template-columns:1fr; gap:0; }
}
/* Page-specific styles stay in this view and inherit the shared theme tokens. */
.trip-page [hidden]{display:none!important}.trip-page[data-mode=view] [data-write]{display:none}.trip-page:not([data-mode=view]) [data-read]{display:none}.trip-topline{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:34px}.trip-back{font-size:11px;color:var(--p-muted)!important;letter-spacing:.5px}.trip-mode-switch{border:0;padding:0;margin:0;display:flex;gap:3px;background:var(--p-soft);border-radius:10px}.trip-mode-switch legend{font-size:9px;color:var(--p-muted);padding:0 0 5px}.trip-mode-switch label{position:relative;cursor:pointer}.trip-mode-switch input{position:absolute;opacity:0;width:100%;height:100%;margin:0}.trip-mode-switch span{display:block;padding:7px 13px;font-size:11px;border-radius:8px;border:1px solid transparent}.trip-mode-switch input:checked+span{background:var(--p-surface);border-color:var(--p-line)}.trip-mode-switch input:focus-visible+span{outline:3px solid var(--p-accent);outline-offset:2px}.trip-heading{display:flex;align-items:center;justify-content:space-between;gap:25px;margin-bottom:32px}.trip-heading .eyebrow{margin:0 0 12px;text-transform:uppercase}.trip-heading h1{margin:0;font-size:clamp(32px,3.7vw,49px);line-height:1.15;font-weight:500;letter-spacing:-1.7px}.trip-lead{font-size:14px;color:var(--p-muted);margin:17px 0 0}.trip-status{font-size:11px;white-space:nowrap;background:var(--p-soft);padding:8px 14px;border-radius:30px}.trip-layout{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:32px;align-items:start}.trip-main{min-width:0}.trip-gallery{position:relative;overflow:hidden;border-radius:20px;background:var(--p-soft)}.trip-gallery-image{height:375px}.trip-gallery-image svg,.trip-gallery-image img{display:block;width:100%;height:100%;object-fit:cover}.trip-gallery::after{content:'';position:absolute;inset:55% 0 0;background:linear-gradient(transparent,#18312f80);pointer-events:none}.trip-gallery-caption{position:absolute;bottom:32px;left:32px;color:#fffefa;font:42px Georgia,serif;z-index:1}.trip-gallery-label{position:absolute;top:22px;left:25px;color:#25392f;letter-spacing:2px;font-size:9px;background:#fffefaab;border-radius:20px;padding:6px 11px}.trip-gallery-controls{position:absolute;bottom:27px;right:24px;display:flex;align-items:center;gap:10px;z-index:1}.trip-gallery-controls button{border:0;cursor:pointer;width:33px;height:33px;border-radius:50%;background:#fffefa;color:#25392f;font-size:17px}.trip-gallery-controls button:disabled{opacity:.45;cursor:default}.trip-gallery-controls span{font-size:10px;color:#fffefa}.trip-story{padding:32px 0}.trip-story .eyebrow{margin:0 0 15px}.trip-story h2{margin:0;font-size:30px;line-height:1.25;font-weight:500;letter-spacing:-.7px}.trip-story em{font-family:Georgia,serif;font-weight:400}.trip-description{font-size:14px;line-height:1.9;color:var(--p-muted);margin:19px 0 0;white-space:pre-line}.trip-facts{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin:28px 0 0;padding-top:23px;border-top:1px solid var(--p-line)}.trip-facts dt{font-size:11px;color:var(--p-muted);margin-bottom:6px}.trip-facts dd{margin:0;font-size:13px;font-weight:600}.trip-sidebar{position:sticky;top:24px}.trip-booking .eyebrow{margin:0 0 12px}.trip-price{font-size:40px;letter-spacing:-1px;margin:0;line-height:1.2}.trip-price small{font-size:12px;letter-spacing:0;color:var(--p-muted)}.trip-hint{font-size:11px;color:var(--p-muted);margin:12px 0 0;line-height:1.7}.trip-center{text-align:center}.trip-booking-facts{margin:24px 0}.trip-booking-facts>div{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid var(--p-line);padding:13px 0;font-size:12px}.trip-booking-facts dt{color:var(--p-muted)}.trip-booking-facts dd{margin:0;font-weight:600}.trip-full{width:100%}.trip-organizer{display:flex;align-items:center;gap:12px;border-top:1px solid var(--p-line);padding-top:23px;margin-top:25px}.trip-organizer small,.trip-organizer strong{display:block}.trip-organizer small{font-size:10px;color:var(--p-muted)}.trip-organizer strong{font-size:13px}.trip-contact{font-size:11px;color:var(--p-muted);margin:14px 0 0;overflow-wrap:anywhere}.trip-booking .button-secondary{margin-top:20px}.trip-fields{margin-top:24px}.trip-fields h2,.trip-practical h2{font-size:20px;font-weight:500;letter-spacing:-.5px;margin:0}.trip-section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px}.trip-section-heading>span{font-size:10px;color:var(--p-muted)}.trip-columns{display:grid;grid-template-columns:1fr 1fr;gap:14px}.trip-fields textarea{resize:vertical;min-height:150px}.trip-practical .form-input,.trip-fields .form-input{font-size:13px}.trip-practical .button{margin-top:25px}.trip-upload{border:1px dashed var(--p-line);border-radius:14px;padding:17px 22px;margin-top:14px;background:var(--p-surface)}.trip-upload label{display:flex;align-items:center;gap:12px;flex-wrap:wrap;cursor:pointer;margin-bottom:12px}.trip-upload label>span{font-size:26px;color:var(--p-accent)}.trip-upload strong{font-size:13px}.trip-upload small{font-size:10px;color:var(--p-muted)}.trip-upload input{max-width:100%;font-size:11px}.trip-feedback{grid-column:1/-1;margin:0;border:1px solid var(--p-line);border-radius:12px;background:var(--p-soft);padding:16px 20px;font-size:13px;color:var(--p-ink)}
@media(max-width:1000px){.trip-layout{grid-template-columns:minmax(0,1fr) 300px;gap:22px}.trip-gallery-image{height:320px}.trip-section-heading{align-items:flex-start;flex-direction:column}.trip-sidebar .surface{padding:23px}.trip-heading h1{font-size:38px}}
@media(max-width:760px){.trip-topline{align-items:flex-start;flex-direction:column;gap:18px;margin-bottom:25px}.trip-heading{align-items:flex-start;flex-direction:column;gap:18px}.trip-heading h1{font-size:35px}.trip-lead{font-size:13px}.trip-layout{grid-template-columns:1fr;gap:22px}.trip-sidebar{position:static}.trip-gallery-image{height:300px}.trip-gallery-caption{font-size:33px;left:23px;bottom:30px}.trip-gallery-controls{right:16px;gap:7px}.trip-gallery-controls span{font-size:9px}.trip-facts{gap:12px}.trip-facts dd{font-size:12px}.trip-story{padding-bottom:0}.trip-section-heading{flex-direction:row}.trip-section-heading>span{display:none}}
@media(max-width:400px){.trip-columns{grid-template-columns:1fr}.trip-gallery-image{height:270px}.trip-gallery-controls{bottom:14px}.trip-gallery-caption{bottom:60px}.trip-facts{grid-template-columns:1fr;gap:16px}.trip-mode-switch span{padding:7px 11px}}
</style>
@endpush

@push('scripts')
<script>
// The controller selects the mode; valid forms submit to Laravel.
(() => {
    const page = document.querySelector('[data-trip-page]');
    const form = page.querySelector('[data-trip-form]');
    const mode = page.dataset.mode;
    const feedback = page.querySelector('[data-feedback]');
    const showFeedback = text => { feedback.textContent = text; feedback.hidden = false; };
    form.querySelectorAll('input, select, textarea').forEach(field => { field.disabled = mode === 'view'; });
    const newLocation = page.querySelector('[data-new-location]');
    if (newLocation) {
        const locationSelect = form.elements.location_id;
        const syncLocationFields = () => {
            const creatingLocation = locationSelect.value === 'new';
            newLocation.hidden = !creatingLocation;
            newLocation.disabled = !creatingLocation;
            newLocation.querySelectorAll('input').forEach(input => { input.required = creatingLocation; });
        };
        locationSelect.addEventListener('change', syncLocationFields);
        syncLocationFields();
    }
    if (mode !== 'view') {
        const picker = page.querySelector('[data-tag-picker]');
        const pickerToggle = picker.querySelector('summary');
        const selection = page.querySelector('[data-tag-summary]');
        const choices = [...page.querySelectorAll('[data-tag-choice]')];
        const search = page.querySelector('#trip-tag-search');
        const count = page.querySelector('[data-tag-count]');
        const newTags = page.querySelector('#trip-new-tags');
        const preview = page.querySelector('[data-new-tag-preview]');
        const status = page.querySelector('[data-new-tag-status]');
        const cleanName = name => name.trim().replace(/\s+/gu, ' ');
        const nameKey = name => cleanName(name).toLowerCase();
        const searchKey = name => nameKey(name).normalize('NFD').replace(/\p{M}/gu, '');
        const existingNames = new Map(choices.map(choice => {
            const name = cleanName(choice.querySelector('[data-tag-name]').textContent);
            return [nameKey(name), name];
        }));
        const draftNames = () => {
            const names = new Map();
            newTags.value.split(',').map(cleanName).filter(Boolean).forEach(name => {
                if (!names.has(nameKey(name))) names.set(nameKey(name), name);
            });
            return [...names.values()];
        };

        function updateTagSummary() {
            const names = new Map();
            choices.filter(choice => choice.querySelector('input').checked).forEach(choice => {
                const name = cleanName(choice.querySelector('[data-tag-name]').textContent);
                names.set(nameKey(name), name);
            });
            draftNames().forEach(name => {
                const key = nameKey(name);
                if (!names.has(key)) names.set(key, existingNames.get(key) || name);
            });
            const text = [...names.values()].join(', ');
            selection.textContent = text || 'Choisir des tags';
            selection.title = text;
        }

        function updateTagChoices() {
            const query = searchKey(search.value);
            let visible = 0;
            let selected = 0;
            choices.forEach(choice => {
                choice.hidden = !searchKey(choice.querySelector('[data-tag-name]').textContent).includes(query);
                if (!choice.hidden) visible++;
                if (choice.querySelector('input').checked) selected++;
            });
            page.querySelector('[data-tag-empty]').hidden = !choices.length || visible > 0;
            count.textContent = selected ? `${selected} tag${selected > 1 ? 's' : ''} sélectionné${selected > 1 ? 's' : ''}.` : 'Aucun tag sélectionné.';
            updateTagSummary();
        }

        function updateNewTags() {
            const names = draftNames();
            preview.replaceChildren();
            names.forEach((name, index) => {
                const chip = document.createElement('span');
                chip.className = 'trip-tag-draft';
                const label = document.createElement('span');
                label.textContent = name;
                chip.append(label);
                if (existingNames.has(nameKey(name))) {
                    const badge = document.createElement('small');
                    badge.textContent = 'Existant';
                    chip.append(badge);
                }
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'trip-tag-remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', `Retirer le tag ${name}`);
                remove.addEventListener('click', () => {
                    newTags.value = names.filter(item => nameKey(item) !== nameKey(name)).join(', ');
                    updateNewTags();
                    const buttons = preview.querySelectorAll('button');
                    (buttons[index] || buttons[buttons.length - 1] || newTags).focus();
                });
                chip.append(remove);
                preview.append(chip);
            });
            status.hidden = names.length === 0;
            status.textContent = `${names.length} tag${names.length > 1 ? 's' : ''} à associer à l’enregistrement. Les noms déjà présents seront réutilisés.`;
            updateTagSummary();
        }

        // Native checkboxes and comma-separated names also work without JavaScript.
        const closePicker = () => { picker.open = false; pickerToggle.focus(); };
        const done = page.querySelector('[data-tag-done]');
        done.hidden = false;
        done.addEventListener('click', closePicker);
        picker.addEventListener('keydown', event => {
            if (event.key === 'Escape' && picker.open) {
                event.preventDefault();
                closePicker();
            }
        });
        document.addEventListener('pointerdown', event => {
            if (!picker.contains(event.target)) picker.open = false;
        });
        picker.addEventListener('focusout', event => {
            if (event.relatedTarget && !picker.contains(event.relatedTarget)) picker.open = false;
        });
        page.querySelector('[data-tag-search-wrapper]').hidden = choices.length === 0;
        count.hidden = choices.length === 0;
        search.addEventListener('input', updateTagChoices);
        search.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.isComposing) event.preventDefault();
        });
        choices.forEach(choice => choice.querySelector('input').addEventListener('change', updateTagChoices));
        newTags.addEventListener('input', updateNewTags);
        newTags.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.isComposing) {
                event.preventDefault();
                if (newTags.value.trim() && !newTags.value.trim().endsWith(',')) newTags.value = newTags.value.trimEnd() + ', ';
                updateNewTags();
            }
        });
        updateTagChoices();
        updateNewTags();
    }
    const startsAt = form.elements.starts_at;
    const endsAt = form.elements.ends_at;
    const validateDates = () => {
        endsAt.setCustomValidity(endsAt.value && startsAt.value && endsAt.value <= startsAt.value ? 'La fin doit être prévue après le début.' : '');
    };
    startsAt.addEventListener('input', validateDates);
    endsAt.addEventListener('input', validateDates);
    validateDates();
    form.addEventListener('submit', event => {
        validateDates();

        if (mode === 'view' || !form.reportValidity()) {
            event.preventDefault();
        }
    });
    const imageContainer = page.querySelector('[data-gallery-image]');
    const illustration = imageContainer.innerHTML;
    // Local file selections remain previews and are never uploaded.
    const imageUrl = @json($event->image_url);
    const serverPhotos = imageUrl ? [imageUrl] : [];
    let localPhotos = [];
    let photoIndex = 0;
    const previous = page.querySelector('[data-gallery-prev]');
    const next = page.querySelector('[data-gallery-next]');
    function syncGallery() {
        const photos = mode !== 'view' && localPhotos.length ? localPhotos : serverPhotos;
        photoIndex = photos.length ? photoIndex % photos.length : 0;
        if (photos.length) {
            const image = document.createElement('img');
            image.src = photos[photoIndex];
            image.alt = `Photo ${photoIndex + 1} de l’événement`;
            imageContainer.replaceChildren(image);
        } else imageContainer.innerHTML = illustration;
        page.querySelector('[data-gallery-counter]').textContent = photos.length ? `${photoIndex + 1} / ${photos.length}` : 'Illustration';
        previous.disabled = next.disabled = photos.length < 2;
    }
    previous.addEventListener('click', () => { const length = (mode !== 'view' && localPhotos.length ? localPhotos : serverPhotos).length; photoIndex = (photoIndex - 1 + length) % length; syncGallery(); });
    next.addEventListener('click', () => { photoIndex++; syncGallery(); });
    page.querySelector('#trip-photos').addEventListener('change', event => {
        localPhotos.forEach(url => URL.revokeObjectURL(url));
        const selected = [...event.target.files].filter(file => ['image/jpeg', 'image/png'].includes(file.type));
        localPhotos = selected.map(file => URL.createObjectURL(file));
        photoIndex = 0;
        page.querySelector('[data-photo-feedback]').textContent = selected.length ? `${selected.length} photo${selected.length > 1 ? 's' : ''} en aperçu. Aucun fichier envoyé.` : 'Aucune photo JPG ou PNG sélectionnée.';
        syncGallery();
    });
    window.addEventListener('pagehide', () => localPhotos.forEach(url => URL.revokeObjectURL(url)));
    syncGallery();
})();
</script>
@endpush
