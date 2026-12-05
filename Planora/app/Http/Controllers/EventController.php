<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;
use App\Models\Role;

use Illuminate\Support\Facades\Auth;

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
        //To-do Later : use real logged user
        $organizer = User::where('email', 'sacha.gruring@he-arc.ch')->first();

        abort_if(
            $organizer === null,
            503,
            "demo user not in database"
        );

        $event = new Event($request->validated());
        $event->organizer()->associate($organizer);
        $event->status = 'open';
        $event->save();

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
        $event->update($request->validated());
        return redirect()->route('events.show', $event)
            ->with('success','Event updated successfully');
    }

    /**
     * Remove the specified event.
     */
    public function destroy(string $id)
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour supprimer un événement.'
                ]);
        }

        $role = Role::find($user->role_id);
        
        if ($role->name !== 'organizer') {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'Vous n’avez pas les droits pour supprimer un événement.'
                ]);
        }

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
