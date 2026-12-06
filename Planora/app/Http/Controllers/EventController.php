<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventController extends Controller
{
    /**
     * Display the specified event.
     */
    public function show(Event $event) {
        $event->load(['location', 'organizer', 'tags']);

        return view('events.form', [
            'mode' => 'view',
            'event' => $event,
            'locations' => Location::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function create() {
        return view('events.form', [
            'mode' => 'create',
            'event' => new Event(),
            'locations' => Location::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $events = \App\Models\Event::latest()->get();
        return view('home', ['events' => $events]);
    }

    /**
     * Create a new event.
     */
    public function store(SaveEventRequest $request)
    {
        //To-do Later : use real logged user
        $organizer = User::where('email', 'Sacha.Gruring@he-arc.ch')->first();

        abort_if(
            $organizer === null,
            503,
            "demo user not in database"
        );

        $event = DB::transaction(function () use ($request, $organizer) {
            $eventData = $request->safe()->except(['tags', 'new_tags', 'new_location']);

            if ($eventData['location_id'] === 'new') {
                $location = Location::create($request->validated('new_location'));
                $eventData['location_id'] = $location->id;
            }

            $event = new Event($eventData);
            $event->organizer()->associate($organizer);
            $event->status = 'open';
            $event->save();
            $this->syncTags($event, $request);

            return $event;
        });

        return redirect()->route('events.show', $event)
            ->with('success','Event created successfully.');
    }

    public function edit(Event $event) {
        $event->load(['location', 'organizer', 'tags']);

        return view('events.form', [
            'mode' => 'edit',
            'event' => $event,
            'locations' => Location::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified event.
     */
    public function update(SaveEventRequest $request, Event $event)
    {
        DB::transaction(function () use ($request, $event) {
            $event->update($request->safe()->except(['tags', 'new_tags']));
            $this->syncTags($event, $request);
        });

        return redirect()->route('events.show', $event)
            ->with('success','Event updated successfully');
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
    public function destroy(string $id)
    {
        $event = \App\Models\Event::find($id);
        $event->delete();
        return redirect()->route('events.index')
            ->with('success','Event deleted successfully');
    }

    public function publish()
    {

    }

    public function search()
    {
        
    }
}
