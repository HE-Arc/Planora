<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;
use App\Models\Role;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use App\Enums\EventStatus;

class EventController extends Controller
{
    /**
     * Display the specified event.
     */
    public function show(Event $event) {
        $event->load(['location', 'organizer', 'tags', 'images']);
        $user = Auth::user();
        
        return view('events.form', [
            'mode' => 'view',
            'event' => $event,
            'locations' => Location::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'user' => $user,
        ]);
    }

    public function create() {
        $user = Auth::user();
        if ($user === null) {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour créer un événement.'
                ]);
        }
        $role = Role::find($user->role_id);
        if ($role?->name !== 'organizer') {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour créer un événement.'
                ]);
        }

        return view('events.form', [
            'mode' => 'create',
            'event' => new Event(),
            'locations' => Location::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'status' => EventStatus::OPEN,
            'user' => $user,
        ]);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:200'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['bail', 'required', 'integer', 'distinct', 'exists:tags,id'],
            'tag_match' => ['bail', 'nullable', 'string', 'in:all,any'],
        ], [
            'q.string' => 'La recherche doit être du texte.',
            'q.max' => 'La recherche ne doit pas dépasser 200 caractères.',
            'tags.array' => 'La sélection de tags est invalide.',
            'tags.*.required' => 'Un tag sélectionné est invalide.',
            'tags.*.integer' => 'Un tag sélectionné est invalide.',
            'tags.*.distinct' => 'Chaque tag ne peut être sélectionné qu’une seule fois.',
            'tags.*.exists' => 'Un tag n’est plus disponible. Choisissez un autre tag.',
            'tag_match.string' => 'Le mode de recherche des tags est invalide.',
            'tag_match.in' => 'Le mode de recherche des tags est invalide.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('events.index')->withErrors($validator);
        }

        $filters = $validator->validated();
        $search = Str::squish($filters['q'] ?? '');
        $tags = Tag::orderBy('name')->get(['id', 'name']);
        $selectedTags = $tags->whereIn('id', $filters['tags'] ?? [])->values();
        $tagMatch = $filters['tag_match'] ?? 'all';
        $events = Event::with(['tags', 'location', 'images'])
            ->when($selectedTags->isNotEmpty(), fn ($query) => $query->whereHas(
                'tags',
                fn ($tagsQuery) => $tagsQuery->whereIn('tags.id', $selectedTags->modelKeys()),
                '>=',
                $tagMatch === 'all' ? $selectedTags->count() : 1,
            ))
            ->latest()->get();

        if ($search !== '') {
            // Preserve accent-insensitive, literal substring search across database engines.
            $normalize = fn (string $text): string => Str::lower(Str::transliterate(Str::squish($text), unknown: null));
            $query = $normalize($search);
            $events = $events->filter(fn (Event $event) => str_contains($normalize(implode(' ', [
                $event->title,
                $event->description,
                $event->location?->name,
                $event->tags->pluck('name')->join(' '),
            ])), $query))->values();
        }

        return view('home', compact('events', 'tags', 'search', 'selectedTags', 'tagMatch'));
    }

    public function eventsDashboard()
    {
        $events = \App\Models\Event::latest()->get();

        $user = Auth::user();

        if ($user === null) {
            return view('home', ['events' => $events]);
        }

        $role = Role::find($user->role_id);
        
        if ($role->name !== 'organizer') {
            return view('home', ['events' => $events]);
        }

        return view('events.dashboard', [
            'events' => $events
        ]);
    }

    /**
     * Create a new event.
     */
    public function store(SaveEventRequest $request)
    {
        if(Auth::user() === null){
            return redirect()->route('users.set');
        }

        $organizer = User::where('id', Auth::user()->id)->first();

        abort_if(
            $organizer === null,
            503,
            "demo user not in database"
        );

        $storedPaths = [];

        try {
            $event = DB::transaction(function () use ($request, $organizer, &$storedPaths) {
                $eventData = $request->safe()->except(['tags', 'new_tags', 'new_location', 'photos']);

                if ($eventData['location_id'] === 'new') {
                    $location = Location::create($request->validated('new_location'));
                    $eventData['location_id'] = $location->id;
                }

                $event = new Event($eventData);
                $event->organizer()->associate($organizer);
                $event->status = 'open';
                $event->save();
                $this->syncTags($event, $request);
                $this->storeImages($event, $request, $storedPaths);

                return $event;
            });
        } catch (\Throwable $exception) {
            // Database rollbacks do not remove uploaded files.
            $this->deleteStoredImages($storedPaths);
            throw $exception;
        }

        return redirect()->route('events.show', $event)
            ->with('success','Event created successfully.');
    }

    public function edit(Event $event) {
        $user = Auth::user();
        if ($user === null) {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour créer un événement.'
                ]);
        }
        $role = Role::find($user->role_id);
        if ($role?->name !== 'organizer') {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour créer un événement.'
                ]);
        }
        abort_unless((int) $event->organizer_id === (int) $user->id, 403);
        $event->load(['location', 'organizer', 'tags', 'images']);

        return view('events.form', [
            'mode' => 'edit',
            'event' => $event,
            'locations' => Location::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'user' => $user,
        ]);
    }

    /**
     * Update the specified event.
     */
    public function update(SaveEventRequest $request, Event $event)
    {
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $event, &$storedPaths) {
                $event->update($request->safe()->except(['tags', 'new_tags', 'new_location', 'photos']));
                $this->syncTags($event, $request);
                $this->storeImages($event, $request, $storedPaths);
            });
        } catch (\Throwable $exception) {
            $this->deleteStoredImages($storedPaths);
            throw $exception;
        }

        return redirect()->route('events.show', $event)
            ->with('success','Event updated successfully');
    }

    private function storeImages(Event $event, SaveEventRequest $request, array &$storedPaths): void
    {
        foreach ($request->file('photos', []) as $index => $file) {
            $path = $file->store('events/'.$event->id, 'public');

            if ($path === false) {
                throw ValidationException::withMessages([
                    'photos.'.$index => 'Impossible d’enregistrer cette photo. Réessayez.',
                ]);
            }

            $storedPaths[] = $path;
            $event->images()->create(['path' => $path]);
        }
    }

    private function deleteStoredImages(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            if (! Storage::disk('public')->delete($paths)) {
                report(new \RuntimeException('Some event image files could not be deleted.'));
            }
        } catch (\Throwable $exception) {
            // Keep a cleanup failure from hiding the original database error.
            report($exception);
        }
    }

    private function syncTags(Event $event, SaveEventRequest $request): void
    {
        $tagIds = $request->validated('tags');
        $newNames = $request->validated('new_tags');

        if ($newNames !== []) {
            // Prefer selected tags if the catalogue already contains equivalent names.
            $tagsByName = Tag::get(['id', 'name'])
                ->sortBy(fn (Tag $tag) => in_array($tag->id, $tagIds) ? 1 : 0)
                ->keyBy(fn (Tag $tag) => mb_strtolower(Str::squish($tag->name)));

            foreach ($newNames as $name) {
                $key = mb_strtolower($name);
                $tag = $tagsByName->get($key);

                if ($tag === null) {
                    $tag = Tag::create(['name' => $name]);
                    $tagsByName->put($key, $tag);
                }

                $tagIds[] = $tag->id;
            }
        }

        $event->tags()->sync(array_unique($tagIds));
    }

    /**
     * Remove the specified event.
     */
    public function destroy(Event $event)
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour supprimer un événement.'
                ]);
        }

        $role = Role::find($user->role_id);
        
        if ($role?->name !== 'organizer') {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour supprimer un événement.'
                ]);
        }

        abort_unless((int) $event->organizer_id === (int) $user->id, 403);
        $paths = $event->images()->pluck('path')->all();
        abort_unless($event->deleteOrFail(), 500, 'Impossible de supprimer cet événement.');
        $this->deleteStoredImages($paths);
        return redirect()->route('events.index')
            ->with('success','Event deleted successfully');
    }

    public function register(Event $event)
    {
        if(Auth::user() === null){
            return redirect()->route('users.set')->withErrors([
                    'email' => 'Vous avez besoin d\'être connecté pour vous inscrire.'
                ]);
        }

        $user = User::where('id', Auth::user()->id)->first();
        abort_if($user === null, 503, 'user not found');

        // Check if participant already registered for this event
        if ($event->participants()->where('users.id', $user->id)->exists()) {
            // delete the registration to the event
            $event->participants()->detach($user->id);
            if($event->participants()->count() < $event->max_participants){
                $event->update([
                    'status' => EventStatus::OPEN,
                ]);
            }
            return back()->with('success', 'Registration cancelled!');
        }

        if ($event->participants()->count() >= $event->max_participants) {
            return back()->with('error', 'Event is full!');
        }

        // registre to the event
        $event->participants()->attach($user->id);
        if($event->participants()->count() >= $event->max_participants){
            $event->update([
                'status' => EventStatus::COMPLETED,
            ]);
        }

        return back()->with('success', 'Registration successful!');
    }
}
