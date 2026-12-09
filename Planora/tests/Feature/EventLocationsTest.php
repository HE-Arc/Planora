<?php

use App\Models\Event;
use App\Models\Location;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    if (config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.database') !== ':memory:'
        || config('database.connections.sqlite.url')) {
        throw new RuntimeException('Event location tests require an in-memory SQLite database.');
    }

    // Apply the application schema directly to the isolated connection.
    foreach (glob(database_path('migrations/*.php')) as $migration) {
        (require $migration)->up();
    }

    $this->withoutVite();
    $this->organizer = User::create([
        'email' => 'Sacha.Gruring@he-arc.ch',
        'password' => 'test-password',
        'role_id' => Role::create(['name' => 'organizer'])->id,
    ]);
    $this->actingAs($this->organizer);
    $this->location = Location::create(['name' => 'Existing venue', 'address' => 'Existing address']);
    $this->tag = Tag::create(['name' => 'Music']);
    $this->eventData = [
        'location_id' => $this->location->id,
        'title' => 'Local event',
        'description' => 'An event used by the location tests.',
        'price' => 0,
        'max_participants' => 12,
        'min_age' => 0,
        'starts_at' => '2027-06-01T18:00',
        'ends_at' => '2027-06-01T21:00',
    ];
    $this->newLocation = ['name' => 'Café & jeux', 'address' => 'Rue du Centre 12, Neuchâtel'];
});

it('uses an existing location and ignores inactive new location fields', function () {
    $this->post(route('events.store'), [
        ...$this->eventData,
        'new_location' => ['name' => ['invalid draft'], 'address' => ''],
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect(Event::firstOrFail()->location_id)->toBe($this->location->id);
    $this->assertDatabaseCount('locations', 1);
    $this->assertDatabaseCount('events', 1);
});

it('creates a location with the event and its tags', function () {
    $response = $this->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => $this->newLocation,
        'tags' => [$this->tag->id],
        'new_tags' => 'Board games',
    ])->assertSessionHasNoErrors();

    $event = Event::firstOrFail();
    $response->assertRedirect(route('events.show', $event));
    expect($event->location->only(['name', 'address']))->toBe($this->newLocation);
    expect($event->tags()->pluck('name')->all())->toEqualCanonicalizing(['Music', 'Board games']);
    $this->assertDatabaseCount('locations', 2);
    $this->assertDatabaseCount('events', 1);
    $this->get(route('events.show', $event))->assertOk()->assertSee('Café &amp; jeux', false);
});

it('allows the first event location when the catalogue is empty', function () {
    $this->location->delete();
    $response = $this->get(route('events.create'))->assertOk();
    expect(eventLocationXPath($response->getContent())
        ->query('//select[@name="location_id"]/option[@value="new"]')->length)->toBe(1);

    $this->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => $this->newLocation,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseCount('locations', 1);
    expect(Event::firstOrFail()->location->name)->toBe($this->newLocation['name']);
});

it('accepts location names and addresses at the database length limit', function () {
    $location = ['name' => str_repeat('n', 255), 'address' => str_repeat('a', 255)];

    $this->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => $location,
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect(Event::firstOrFail()->location->only(['name', 'address']))->toBe($location);
});

it('rejects invalid new locations before saving anything', function (string $invalidCase) {
    $newLocation = match ($invalidCase) {
        'missing object' => null,
        'invalid object' => 'Somewhere',
        'empty name' => ['name' => '   ', 'address' => 'Valid address'],
        'array name' => ['name' => ['Venue'], 'address' => 'Valid address'],
        'long name' => ['name' => str_repeat('x', 256), 'address' => 'Valid address'],
        'missing address' => ['name' => 'Valid venue'],
        'array address' => ['name' => 'Valid venue', 'address' => ['Street']],
        'long address' => ['name' => 'Valid venue', 'address' => str_repeat('x', 256)],
    };
    $error = match ($invalidCase) {
        'missing object', 'invalid object' => 'new_location',
        'empty name', 'array name', 'long name' => 'new_location.name',
        default => 'new_location.address',
    };

    $this->from(route('events.create'))->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => $newLocation,
        'new_tags' => 'Unsaved tag',
    ])->assertSessionHasErrors($error);

    $this->withCookie(config('session.cookie'), session()->getId())->get(route('events.create'))->assertOk();
    $this->assertDatabaseCount('locations', 1);
    $this->assertDatabaseCount('events', 0);
    $this->assertDatabaseCount('tags', 1);
})->with(['missing object', 'invalid object', 'empty name', 'array name', 'long name', 'missing address', 'array address', 'long address']);

it('rejects invalid existing location selections', function ($locationId) {
    $this->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => $locationId,
    ])->assertSessionHasErrors('location_id');

    $this->assertDatabaseCount('events', 0);
    $this->assertDatabaseCount('locations', 1);
})->with(['empty' => null, 'unknown' => 999999, 'text' => 'Somewhere', 'array' => [[1]]]);

it('retains the new location choice and escaped values after a validation error', function () {
    $createUrl = route('events.create');
    $this->from($createUrl)->post(route('events.store'), [
        ...$this->eventData,
        'title' => '',
        'location_id' => 'new',
        'new_location' => $this->newLocation,
    ])->assertRedirect($createUrl)
        ->assertSessionHasErrors('title')
        ->assertSessionHasInput('location_id', 'new')
        ->assertSessionHasInput('new_location', $this->newLocation);

    $response = $this->withCookie(config('session.cookie'), session()->getId())->get($createUrl)->assertOk();
    $xpath = eventLocationXPath($response->getContent());
    expect($xpath->query('//select[@name="location_id"]/option[@value="new"][@selected]')->length)->toBe(1);
    foreach ($this->newLocation as $field => $value) {
        $input = $xpath->query('//input[@name="new_location['.$field.']"]')->item(0);
        expect($input)->not->toBeNull();
        expect($input->getAttribute('value'))->toBe($value);
    }
    $this->assertDatabaseCount('locations', 1);
    $this->assertDatabaseCount('events', 0);
});

it('shows new location validation errors in the creation form', function () {
    $createUrl = route('events.create');
    $this->from($createUrl)->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => ['name' => 'Café & jeux', 'address' => ''],
    ])->assertRedirect($createUrl)->assertSessionHasErrors('new_location.address');

    // Preserve the browser's session cookie when following the redirect.
    $response = $this->withCookie(config('session.cookie'), session()->getId())->get($createUrl)->assertOk();
    expect(eventLocationXPath($response->getContent())->query('//select[@name="location_id"]/option[@value="new"][@selected]')->length)->toBe(1);
    $response->assertSee('Indiquez l’adresse du lieu.')->assertSee('Café &amp; jeux', false);
});

it('rolls back the new location and event if saving tag associations fails', function () {
    DB::unprepared("CREATE TRIGGER reject_location_event_tag BEFORE INSERT ON event_tag
        BEGIN SELECT RAISE(ABORT, 'Tag attachment failed'); END");
    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('events.store'), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => $this->newLocation,
        'new_tags' => 'Unsaved tag',
    ]))->toThrow(QueryException::class);

    $this->assertDatabaseCount('locations', 1);
    $this->assertDatabaseCount('events', 0);
    $this->assertDatabaseCount('tags', 1);
    $this->assertDatabaseCount('event_tag', 0);
});

it('keeps editing limited to existing locations', function () {
    $event = Event::create([
        ...$this->eventData,
        'organizer_id' => $this->organizer->id,
        'status' => 'open',
    ]);
    $otherLocation = Location::create(['name' => 'Another venue', 'address' => 'Another address']);
    $response = $this->get(route('events.edit', $event))->assertOk();
    expect(eventLocationXPath($response->getContent())
        ->query('//select[@name="location_id"]/option[@value="new"]')->length)->toBe(0);

    $this->patch(route('events.update', $event), [
        ...$this->eventData,
        'location_id' => $otherLocation->id,
    ])->assertSessionHasNoErrors()->assertRedirect(route('events.show', $event));
    expect($event->fresh()->location_id)->toBe($otherLocation->id);

    $this->patch(route('events.update', $event), [
        ...$this->eventData,
        'location_id' => 'new',
        'new_location' => $this->newLocation,
    ])->assertSessionHasErrors('location_id');
    expect($event->fresh()->location_id)->toBe($otherLocation->id);
    $this->assertDatabaseCount('locations', 2);
    $this->assertDatabaseCount('events', 1);
});

function eventLocationXPath(string $html): DOMXPath
{
    $document = new DOMDocument();
    $previousErrorHandling = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorHandling);

    return new DOMXPath($document);
}
