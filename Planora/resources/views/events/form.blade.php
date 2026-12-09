@extends('layouts.planora')

@section('title', 'Votre événement — Planora')

@section('content')
{{-- The controller supplies $event with its location, organizer, tags and images relations. --}}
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
    $photoUrls = $event->imageUrls();
@endphp
<div class="trip-page" data-trip-page data-mode="{{ $mode }}" data-photo-urls="{{ json_encode($photoUrls) }}">
    <div class="trip-topline">
        {{-- TODO PHP: provide $backUrl once the home/listing page is implemented. --}}
        @if(!empty($backUrl))<a class="trip-back" href="{{ $backUrl }}">← Tous les événements</a>@else<span class="trip-back">DES MOMENTS À PARTAGER</span>@endif
    </div>
    <header class="trip-heading">
        <div>
            <p class="eyebrow" data-display="eyebrow">
                <span data-display="location">{{ $event->location?->name ?? 'Lieu à préciser' }}</span>
                · {{ $event->tags->pluck('name')->join(', ') ?: 'Aucun tag' }}
            </p><h1 data-mode-title>{{ $mode === 'create' ? 'Et si on se retrouvait ?' : ($event->title ?? 'Votre prochain événement') }}</h1><p class="trip-lead" data-mode-subtitle>{{ $mode === 'create' ? 'Quelques détails pour donner envie de participer.' : ($mode === 'edit' ? 'Affinez les détails de votre événement.' : 'Une parenthèse pour soi. Des souvenirs à plusieurs.') }}</p></div>
        <span class="trip-status" data-read>{{ $event->status() ?? 'Statut à confirmer' }}</span>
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
            enctype="multipart/form-data"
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
                {{-- Saved photos are visible before the gallery script initializes. --}}
                <div class="trip-gallery-image" data-gallery-image>
                    @if ($photoUrls !== [])
                        <img src="{{ $photoUrls[0] }}" alt="Photo 1 de l’événement">
                    @else
                        <svg viewBox="0 0 800 440" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration de paysage"><path fill="#cbded8" d="M0 0h800v440H0z"/><circle fill="#fff0cb" cx="585" cy="110" r="64"/><path fill="#9db7a1" d="M0 215q190-115 360 0t440-10v235H0z"/><path fill="#77a4a0" d="M0 275q210-40 450 20t350-15v160H0z"/><path fill="#decaa6" d="M0 292q170 5 370 130l430-55v73H0z"/><path fill="#4c817e" d="M0 350q140-18 300 90H0z"/><path fill="none" stroke="#edf2e5" stroke-width="3" opacity=".65" d="M115 284h130m210 36h110m55-29h95"/></svg>
                    @endif
                </div>
                <span class="trip-gallery-caption" data-display="location">{{ $event->location?->name ?? 'Lieu à préciser' }}</span>
                <div class="trip-gallery-controls">
                    <button type="button" data-gallery-prev aria-label="Photo précédente" @disabled(count($photoUrls) < 2)>←</button>
                    <span data-gallery-counter aria-live="polite">{{ $photoUrls !== [] ? '1 / '.count($photoUrls) : 'Illustration' }}</span>
                    <button type="button" data-gallery-next aria-label="Photo suivante" @disabled(count($photoUrls) < 2)>→</button>
                </div>
                <span class="trip-gallery-label">UN MOMENT À PARTAGER</span>
            </section>
            <div class="trip-upload" data-write>
                <label for="trip-photos"><span aria-hidden="true">↥</span><strong>Ajoutez vos photos</strong><small id="trip-photos-help">JPG ou PNG · 2 Mo par photo · 10 nouvelles photos maximum par envoi</small></label>
                <input id="trip-photos" name="photos[]" type="file" accept="image/jpeg,image/png" multiple
                    aria-describedby="trip-photos-help @if($errors->has('photos') || $errors->has('photos.*')) trip-photos-errors @endif"
                    @if($errors->has('photos') || $errors->has('photos.*')) aria-invalid="true" @endif>
                <p class="trip-hint" data-photo-feedback role="status">Aucune nouvelle photo sélectionnée. Les photos choisies seront ajoutées à l’enregistrement.</p>
                @if ($errors->has('photos') || $errors->has('photos.*'))
                    <div id="trip-photos-errors">
                        @foreach ($errors->get('photos') as $message)
                            <p class="trip-field-error">{{ $message }}</p>
                        @endforeach
                        @foreach ($errors->get('photos.*') as $messages)
                            @foreach ($messages as $message)
                                <p class="trip-field-error">{{ $message }}</p>
                            @endforeach
                        @endforeach
                    </div>
                @endif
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
                <dl class="trip-booking-facts"><div><dt>Début</dt><dd data-display="starts_at">{{ !empty($event->starts_at) ? \Carbon\Carbon::parse($event->starts_at)->format('d/m/Y H:i') : 'À préciser' }}</dd></div><div><dt>Fin</dt><dd data-display="ends_at">{{ !empty($event->ends_at) ? \Carbon\Carbon::parse($event->ends_at)->format('d/m/Y H:i') : 'À préciser' }}</dd></div><div><dt>Disponibilités</dt><dd>À confirmer</dd></div></dl>
                {{-- TODO PHP: connect registration and check availability and permissions on the server. --}}
                <button class="button button-primary trip-full" type="submit" data-register form="event-registration" {{ $event->participants()->count() >= $event->max_participants && $user!=null && !$event->participants()->where('users.id', $user->id)->exists() ? 'disabled' : '' }} >
                    @if($user == null)
                        Veuillez-vous connecter
                    @elseif($event->participants()->where('users.id', $user->id)->exists())
                        Ce désinscrire.
                    @elseif($event->participants()->count() >= $event->max_participants)
                        Complet !
                    @else
                        Ça me tente ! <span aria-hidden="true">↗</span>
                    @endif
                </button>
                <p class="trip-hint trip-center">Un premier échange, puis on prépare le départ ensemble.</p>

                <div class="trip-organizer"><span class="avatar" aria-hidden="true">{{ mb_substr($event->organizer?->email ?? 'P', 0, 1) }}</span><div><small>L’organisateur</small><strong>{{ $event->organizer?->email ?? 'Organisateur à préciser' }}</strong></div></div><p class="trip-contact">Contact : <span data-display="contact">{{ $event->contact_email ?? $event->organizer?->email ?? 'Contact à préciser' }}</span></p>
                {{-- TODO PHP: provide $createTripUrl once events.create renders the creation form. --}}
                @if(!empty($createTripUrl))<a href="{{ $createTripUrl }}" class="button button-secondary trip-full">＋ Proposer mon événement</a>@endif
            </section>
            <section class="surface trip-practical" data-write aria-labelledby="trip-practical-heading">
                <h2 id="trip-practical-heading">02 · Les petits détails</h2>
                <label class="form-label" for="trip-starts-at">Date et heure de début <span aria-hidden="true">*</span></label><input class="form-input" id="trip-starts-at" type="datetime-local" name="starts_at" required value="{{ old('starts_at', !empty($event->starts_at) ? \Carbon\Carbon::parse($event->starts_at)->format('Y-m-d\TH:i') : '') }}">
                <label class="form-label" for="trip-ends-at">Date et heure de fin <span aria-hidden="true">*</span></label><input class="form-input" id="trip-ends-at" type="datetime-local" name="ends_at" required value="{{ old('ends_at', !empty($event->ends_at) ? \Carbon\Carbon::parse($event->ends_at)->format('Y-m-d\TH:i') : '') }}">
                <div class="trip-columns"><div><label class="form-label" for="trip-capacity">Nombre de places <span aria-hidden="true">*</span></label><input class="form-input" id="trip-capacity" name="max_participants" type="number" min="1" step="1" required placeholder="6" value="{{ old('max_participants', $event->max_participants) }}"></div><div><label class="form-label" for="trip-price">Tarif / personne (€) <span aria-hidden="true">*</span></label><input class="form-input" id="trip-price" name="price" type="number" min="0" max="999999.99" step="0.01" required placeholder="10" value="{{ old('price', $event->price ?? 0) }}"></div></div>
                <label class="form-label" for="trip-age">Âge minimum <span aria-hidden="true">*</span></label><input class="form-input" id="trip-age" name="min_age" type="number" min="0" step="1" required placeholder="18" value="{{ old('min_age', $event->min_age ?? 0) }}">
                <label class="form-label" for="trip-contact">E-mail de contact</label>
                <input
                    class="form-input"
                    id="trip-contact"
                    name="contact_email"
                    type="email"
                    maxlength="255"
                    value="{{ old('contact_email', $event->contact_email ?? ($mode === 'create' ? $user?->email : $event->organizer?->email)) }}"
                    placeholder="Contact à préciser"
                    aria-describedby="trip-contact-help @error('contact_email') trip-contact-error @enderror"
                    @error('contact_email') aria-invalid="true" @enderror
                >
                <p class="trip-hint" id="trip-contact-help">
                    Laissez vide pour utiliser l’e-mail de l’organisateur.
                </p>
                @error('contact_email')
                    <p class="trip-field-error" id="trip-contact-error">{{ $message }}</p>
                @enderror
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
            action="{{ route('events.register', $event->id) }}"
        >
        @csrf
        </form>
    @endif

</div>
@endsection

@push('styles')
    @vite('resources/css/event-form.css')
@endpush

@push('scripts')
    @vite('resources/js/event-form.js')
@endpush
