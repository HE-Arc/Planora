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
        throw new RuntimeException('Event tag tests require an in-memory SQLite database.');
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
    $location = Location::create([
        'name' => 'Test venue',
        'address' => 'Test address',
    ]);
    $this->tagIds = collect(['Hiking', 'Board games', 'Music'])
        ->map(fn (string $name) => Tag::create(['name' => $name])->id)
        ->all();
    $this->eventData = [
        'location_id' => $location->id,
        'title' => 'Original event',
        'description' => 'An event used by the tag tests.',
        'price' => 0,
        'max_participants' => 12,
        'min_age' => 0,
        'starts_at' => '2027-06-01T18:00',
        'ends_at' => '2027-06-01T21:00',
    ];
    $this->event = Event::create([
        ...$this->eventData,
        'organizer_id' => $this->organizer->id,
        'status' => 'open',
    ]);
    $this->event->tags()->attach(array_slice($this->tagIds, 0, 2));
});

it('creates an event with its selected tags and displays their names', function () {
    $selectedTags = [$this->tagIds[0], $this->tagIds[2]];

    $response = $this->post(route('events.store'), [
        ...$this->eventData,
        'title' => 'New event',
        'tags' => $selectedTags,
    ]);

    $event = Event::where('title', 'New event')->firstOrFail();
    $response->assertRedirect(route('events.show', $event))->assertSessionHasNoErrors();
    expect($event->tags()->pluck('tags.id')->all())->toEqualCanonicalizing($selectedTags);
    $this->assertDatabaseCount('events', 2);
    $this->assertDatabaseCount('tags', 3);
    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('<dd data-display="tags">Hiking, Music</dd>', false);
});

it('creates an event without tags when the field is omitted', function () {
    $this->post(route('events.store'), [
        ...$this->eventData,
        'title' => 'Untagged event',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $event = Event::where('title', 'Untagged event')->firstOrFail();
    expect($event->tags()->count())->toBe(0);
});

it('creates an event with existing and new tags', function () {
    $this->post(route('events.store'), [
        ...$this->eventData,
        'title' => 'New event',
        'tags' => [$this->tagIds[0]],
        'new_tags' => '  Coffee, Board   games, coffee, Échecs  ',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $event = Event::where('title', 'New event')->firstOrFail();
    expect($event->tags()->pluck('name')->all())
        ->toEqualCanonicalizing(['Hiking', 'Board games', 'Coffee', 'Échecs']);
    $this->assertDatabaseCount('tags', 5);
    $this->assertDatabaseHas('tags', ['name' => 'Coffee']);
    $this->assertDatabaseHas('tags', ['name' => 'Échecs']);
});

it('reuses tag names regardless of case or repeated whitespace when editing', function () {
    $existingTag = Tag::create(['name' => 'Échecs en plein air']);

    $this->patch(route('events.update', $this->event), [
        ...$this->eventData,
        'tags' => [$existingTag->id],
        'new_tags' => [' éCHECS  en plein air ', 'Balade   nature', 'BALADE NATURE'],
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($this->event->tags()->pluck('name')->all())
        ->toEqualCanonicalizing(['Échecs en plein air', 'Balade nature']);
    $this->assertDatabaseCount('tags', 5);
    $this->assertDatabaseCount('event_tag', 2);
});

it('ignores an empty new tag entry', function ($newTags) {
    $this->post(route('events.store'), [
        ...$this->eventData,
        'title' => 'Untagged event',
        'new_tags' => $newTags,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $event = Event::where('title', 'Untagged event')->firstOrFail();
    expect($event->tags()->count())->toBe(0);
    $this->assertDatabaseCount('tags', 3);
})->with(['empty text' => '', 'null' => null, 'blank names' => ' ,  , ']);

it('counts repeated equivalent new names once and keeps the first spelling', function () {
    $names = ['Échecs en plein air', ...array_fill(0, 11, ' éCHECS  en plein air ')];

    $this->post(route('events.store'), [
        ...$this->eventData,
        'title' => 'Repeated tags event',
        'new_tags' => implode(',', $names),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $event = Event::where('title', 'Repeated tags event')->firstOrFail();
    expect($event->tags()->pluck('name')->all())->toBe(['Échecs en plein air']);
    $this->assertDatabaseCount('tags', 4);
});

it('keeps the selected tag when equivalent catalogue names already exist', function () {
    Tag::create(['name' => 'MUSIC']);

    $this->patch(route('events.update', $this->event), [
        ...$this->eventData,
        'tags' => [$this->tagIds[2]],
        'new_tags' => 'music',
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($this->event->tags()->pluck('tags.id')->all())->toBe([$this->tagIds[2]]);
    $this->assertDatabaseCount('tags', 4);
});

it('rejects invalid new tags without saving any changes', function (string $invalidCase) {
    $newTags = match ($invalidCase) {
        'number' => 42,
        'boolean' => true,
        'nested array' => [['name' => 'Coffee']],
        'non-string name' => [42],
        'null name' => [null],
        'long name' => str_repeat('x', 51),
        'too many names' => implode(',', array_map(fn ($number) => 'Tag '.$number, range(1, 11))),
    };
    $errorKey = in_array($invalidCase, ['number', 'boolean', 'too many names']) ? 'new_tags' : 'new_tags.0';
    $payload = [...$this->eventData, 'title' => 'Rejected event', 'new_tags' => $newTags];

    $this->post(route('events.store'), $payload)->assertSessionHasErrors($errorKey);
    $this->patch(route('events.update', $this->event), $payload)->assertSessionHasErrors($errorKey);

    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseCount('tags', 3);
    $this->assertDatabaseCount('event_tag', 2);
    expect($this->event->fresh()->title)->toBe('Original event');
})->with(['number', 'boolean', 'nested array', 'non-string name', 'null name', 'long name', 'too many names']);

it('keeps new tag text when another field fails validation', function () {
    $newTags = 'Chess, Coffee & cakes';
    $createUrl = route('events.create');

    $this->from($createUrl)->post(route('events.store'), [
        ...$this->eventData,
        'title' => '',
        'new_tags' => $newTags,
    ])->assertRedirect($createUrl)
        ->assertSessionHasErrors('title')
        ->assertSessionHasInput('new_tags', $newTags);

    $response = $this->get($createUrl)->assertOk();
    $input = eventTagXPath($response->getContent())->query('//input[@name="new_tags"]')->item(0);
    expect($input)->not->toBeNull();
    expect($input->getAttribute('value'))->toBe($newTags);
    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseCount('tags', 3);
});

it('replaces the tag selection without duplicating associations', function () {
    $selectedTags = [$this->tagIds[1], $this->tagIds[2]];
    $payload = [...$this->eventData, 'tags' => $selectedTags];

    $this->patch(route('events.update', $this->event), $payload)
        ->assertSessionHasNoErrors()->assertRedirect(route('events.show', $this->event));
    $this->patch(route('events.update', $this->event), $payload)
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($this->event->tags()->pluck('tags.id')->all())->toEqualCanonicalizing($selectedTags);
    $this->assertDatabaseCount('event_tag', 2);
    $this->assertDatabaseCount('tags', 3);
});

it('removes all associations when no tag is selected', function (bool $omitField) {
    $payload = $this->eventData;
    if (!$omitField) {
        $payload['tags'] = [];
    }

    $this->patch(route('events.update', $this->event), $payload)
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($this->event->tags()->count())->toBe(0);
    $this->assertDatabaseCount('tags', 3);
})->with(['omitted field' => true, 'empty array' => false]);

it('rejects invalid tags without creating or modifying an event', function (string $invalidCase) {
    $tags = match ($invalidCase) {
        'unknown' => [999999],
        'duplicate' => [$this->tagIds[0], $this->tagIds[0]],
        'non-array' => 'Hiking',
        'non-integer' => ['Hiking'],
    };
    $payload = [...$this->eventData, 'title' => 'Rejected event', 'tags' => $tags];
    $errorKey = $invalidCase === 'non-array' ? 'tags' : 'tags.0';

    $this->post(route('events.store'), $payload)->assertSessionHasErrors($errorKey);
    $this->patch(route('events.update', $this->event), $payload)->assertSessionHasErrors($errorKey);

    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseCount('event_tag', 2);
    expect($this->event->fresh()->title)->toBe('Original event');
    expect($this->event->tags()->pluck('tags.id')->all())
        ->toEqualCanonicalizing(array_slice($this->tagIds, 0, 2));
})->with(['unknown', 'duplicate', 'non-array', 'non-integer']);

it('preselects the persisted tags when editing an event', function () {
    $response = $this->get(route('events.edit', $this->event))->assertOk();

    expect(selectedEventTagIds($response->getContent()))
        ->toEqualCanonicalizing(array_slice($this->tagIds, 0, 2));
});

it('keeps the submitted selection after another field fails validation', function (bool $clearSelection) {
    $selectedTags = $clearSelection ? [] : [$this->tagIds[2]];
    $payload = [...$this->eventData, 'title' => ''];
    if (!$clearSelection) {
        $payload['tags'] = $selectedTags;
    }
    $editUrl = route('events.edit', $this->event);

    $response = $this->from($editUrl)->patch(route('events.update', $this->event), $payload)
        ->assertRedirect($editUrl)
        ->assertSessionHasErrors('title');
    if (!$clearSelection) {
        $response->assertSessionHasInput('tags', $selectedTags);
    }

    $response = $this->get($editUrl)->assertOk();
    expect(selectedEventTagIds($response->getContent()))->toEqualCanonicalizing($selectedTags);
    expect($this->event->tags()->pluck('tags.id')->all())
        ->toEqualCanonicalizing(array_slice($this->tagIds, 0, 2));
})->with(['changed selection' => false, 'cleared selection' => true]);

it('rolls back the event and its associations when attaching tags fails', function (bool $createEvent) {
    // Force a database failure after validation, without mocking relation internals.
    DB::unprepared("CREATE TRIGGER reject_tag_insert BEFORE INSERT ON event_tag
        BEGIN SELECT RAISE(ABORT, 'Tag attachment failed'); END");
    $this->withoutExceptionHandling();
    $payload = [
        ...$this->eventData,
        'title' => 'Rolled back event',
        'tags' => [$this->tagIds[2]],
        'new_tags' => 'Rolled back tag',
    ];

    expect(fn () => $createEvent
        ? $this->post(route('events.store'), $payload)
        : $this->patch(route('events.update', $this->event), $payload)
    )->toThrow(QueryException::class);

    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseCount('tags', 3);
    expect($this->event->fresh()->title)->toBe('Original event');
    expect($this->event->tags()->pluck('tags.id')->all())
        ->toEqualCanonicalizing(array_slice($this->tagIds, 0, 2));
})->with(['creation' => true, 'modification' => false]);

function selectedEventTagIds(string $html): array
{
    $inputs = eventTagXPath($html)->query('//input[@name="tags[]"][@checked]');

    return array_map(
        fn (DOMElement $input) => (int) $input->getAttribute('value'),
        iterator_to_array($inputs),
    );
}

function eventTagXPath(string $html): DOMXPath
{
    $document = new DOMDocument();
    $previousErrorHandling = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorHandling);

    return new DOMXPath($document);
}
