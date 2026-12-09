<?php

use App\Models\Event;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    if (config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.database') !== ':memory:'
        || config('database.connections.sqlite.url')) {
        throw new RuntimeException('Event image tests require an in-memory SQLite database.');
    }

    foreach (glob(database_path('migrations/*.php')) as $migration) {
        (require $migration)->up();
    }

    $this->withoutVite();
    Storage::fake('public');
    $this->organizer = User::create([
        'email' => 'images@example.test',
        'password' => 'test-password',
        'role_id' => Role::create(['name' => 'organizer'])->id,
    ]);
    $this->actingAs($this->organizer);
    $this->eventData = [
        'location_id' => Location::create(['name' => 'Local venue', 'address' => 'Test address'])->id,
        'title' => 'Event with photos',
        'description' => 'An event used by the image tests.',
        'price' => 0,
        'max_participants' => 12,
        'min_age' => 0,
        'contact_email' => 'contact@example.test',
        'starts_at' => '2027-06-01T18:00',
        'ends_at' => '2027-06-01T21:00',
    ];
});

it('stores multiple photos and renders them in the gallery and event list', function () {
    $response = $this->post(route('events.store'), [
        ...$this->eventData,
        'photos' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.jpg')],
    ])->assertSessionHasNoErrors();

    $event = Event::firstOrFail();
    $response->assertRedirect(route('events.show', $event));
    expect($event->images)->toHaveCount(2);
    expect($event->contact_email)->toBe('contact@example.test');
    Storage::disk('public')->assertExists($event->images->pluck('path')->all());
    expect($event->imageUrls())->toBe($event->images->map(fn ($image) => asset('storage/'.$image->path))->all());

    $this->get(route('events.show', $event))->assertOk()->assertSee($event->coverImageUrl());
    $this->get(route('events.edit', $event))->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="photos[]"', false);
    $this->get(route('events.index'))->assertOk()->assertSee($event->coverImageUrl());
});

it('appends photos on edit while preserving old uploads and the legacy image', function () {
    $event = Event::create([
        ...$this->eventData,
        'organizer_id' => $this->organizer->id,
        'status' => 'open',
        'image_url' => 'https://example.test/legacy.jpg',
    ]);
    Storage::disk('public')->put('events/existing.jpg', 'existing image');
    $event->images()->create(['path' => 'events/existing.jpg']);

    $this->patch(route('events.update', $event), [
        ...$this->eventData,
        'photos' => [UploadedFile::fake()->image('new.png')],
    ])->assertSessionHasNoErrors()->assertRedirect(route('events.show', $event));

    $event->refresh();
    expect($event->images)->toHaveCount(2);
    expect($event->imageUrls())->toHaveCount(3);
    expect($event->coverImageUrl())->toBe('https://example.test/legacy.jpg');
    Storage::disk('public')->assertExists($event->images->pluck('path')->all());

    $this->patch(route('events.update', $event), $this->eventData)->assertSessionHasNoErrors();
    expect($event->refresh()->images)->toHaveCount(2);
});

it('rejects invalid photo batches before saving any event or file', function (string $invalidCase) {
    $photos = match ($invalidCase) {
        'type' => [UploadedFile::fake()->image('valid.png'), UploadedFile::fake()->create('document.pdf', 10, 'application/pdf')],
        'size' => [UploadedFile::fake()->image('large.jpg')->size(2049)],
        'count' => array_map(fn ($index) => UploadedFile::fake()->image('photo'.$index.'.png'), range(1, 11)),
    };

    $this->post(route('events.store'), [...$this->eventData, 'photos' => $photos])
        ->assertSessionHasErrors($invalidCase === 'count' ? 'photos' : 'photos.'.($invalidCase === 'type' ? 1 : 0));

    $this->assertDatabaseCount('events', 0);
    $this->assertDatabaseCount('event_images', 0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with(['type', 'size', 'count']);

it('rejects guest and participant uploads', function () {
    auth()->logout();
    $this->post(route('events.store'), [
        ...$this->eventData,
        'photos' => [UploadedFile::fake()->image('guest.png')],
    ])->assertForbidden();

    $participant = User::create([
        'email' => 'participant@example.test',
        'password' => 'test-password',
        'role_id' => Role::create(['name' => 'participant'])->id,
    ]);
    $this->actingAs($participant)->post(route('events.store'), [
        ...$this->eventData,
        'photos' => [UploadedFile::fake()->image('participant.png')],
    ])->assertForbidden();
    $this->assertDatabaseCount('events', 0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('prevents another organizer from editing or deleting the event and its images', function () {
    $event = Event::create([...$this->eventData, 'organizer_id' => $this->organizer->id, 'status' => 'open']);
    $other = User::create([
        'email' => 'other@example.test',
        'password' => 'test-password',
        'role_id' => $this->organizer->role_id,
    ]);

    $this->actingAs($other)->get(route('events.edit', $event))->assertForbidden();
    $this->patch(route('events.update', $event), [
        ...$this->eventData,
        'photos' => [UploadedFile::fake()->image('not-owned.png')],
    ])->assertForbidden();
    $this->delete(route('events.destroy', $event))->assertForbidden();
    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseCount('event_images', 0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('removes newly written files if saving the image record fails', function () {
    DB::statement("CREATE TRIGGER reject_event_image BEFORE INSERT ON event_images BEGIN SELECT RAISE(ABORT, 'image insert failure'); END");
    $this->withoutExceptionHandling();

    try {
        $this->post(route('events.store'), [
            ...$this->eventData,
            'photos' => [UploadedFile::fake()->image('rolled-back.png')],
        ]);
        $this->fail('The image insert should fail.');
    } catch (QueryException $exception) {
        expect($exception->getMessage())->toContain('image insert failure');
    }

    $this->assertDatabaseCount('events', 0);
    $this->assertDatabaseCount('event_images', 0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('deletes event image files without deleting unrelated public files', function () {
    $event = Event::create([...$this->eventData, 'organizer_id' => $this->organizer->id, 'status' => 'open']);
    Storage::disk('public')->put('events/owned.jpg', 'event photo');
    Storage::disk('public')->put('profile-photos/unrelated.jpg', 'profile photo');
    $event->images()->create(['path' => 'events/owned.jpg']);

    $this->delete(route('events.destroy', $event))->assertRedirect(route('events.index'));

    $this->assertDatabaseCount('events', 0);
    $this->assertDatabaseCount('event_images', 0);
    Storage::disk('public')->assertMissing('events/owned.jpg');
    Storage::disk('public')->assertExists('profile-photos/unrelated.jpg');
});
