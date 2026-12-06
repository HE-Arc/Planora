<?php

use App\Models\Event;
use App\Models\Location;
use App\Models\Tag;
use App\Models\User;

beforeEach(function () {
    if (config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.database') !== ':memory:'
        || config('database.connections.sqlite.url')) {
        throw new RuntimeException('Event search tests require an in-memory SQLite database.');
    }

    foreach (glob(database_path('migrations/*.php')) as $migration) {
        (require $migration)->up();
    }

    $this->withoutVite();
    $organizer = User::create(['email' => 'search@example.test', 'password' => 'test-password']);
    $centre = Location::create(['name' => 'Centre de Neuchâtel', 'address' => 'Rue du Centre 1']);
    $hall = Location::create(['name' => 'Salle du Port', 'address' => 'Rue du Port 2']);
    $this->tags = collect(['music' => 'Musique', 'games' => 'Jeux & rencontres', 'unused' => 'Cuisine', 'chess' => 'Échecs'])
        ->map(fn (string $name) => Tag::create(['name' => $name]));

    $createEvent = function (string $title, string $description, Location $location, array $tags) use ($organizer) {
        $event = Event::create([
            'organizer_id' => $organizer->id,
            'location_id' => $location->id,
            'title' => $title,
            'description' => $description,
            'price' => 0,
            'max_participants' => 12,
            'min_age' => 0,
            'status' => 'open',
            'starts_at' => '2027-06-01T18:00',
            'ends_at' => '2027-06-01T21:00',
        ]);
        $event->tags()->attach($tags);

        return $event;
    };
    $this->events = collect([
        'chess' => $createEvent('Soirée échecs', 'Apprendre les ouvertures ensemble.', $centre, [$this->tags['games']->id, $this->tags['chess']->id]),
        'concert' => $createEvent('Concert acoustique', 'Découvrir des musiciens locaux.', $hall, [$this->tags['music']->id]),
        'workshop' => $createEvent('Atelier musique et jeux', 'Initiation accessible aux débutants.', $hall, [$this->tags['music']->id, $this->tags['games']->id]),
        'untagged' => $createEvent('Marché du quartier', 'Rencontrer des producteurs.', $hall, []),
    ]);
});

it('lists all events and the real database tags on both index URLs', function (string $path) {
    $response = $this->get($path)->assertOk();

    expect($response->viewData('events')->modelKeys())->toEqualCanonicalizing($this->events->pluck('id')->all());
    $xpath = eventSearchXPath($response->getContent());
    $options = $xpath->query('//input[@type="checkbox"][@name="tags[]"]');
    expect(array_map(fn (DOMElement $option) => (int) $option->getAttribute('value'), iterator_to_array($options)))
        ->toBe($response->viewData('tags')->modelKeys());
    expect($response->viewData('tags')->pluck('name')->all())->toBe(['Cuisine', 'Jeux & rencontres', 'Musique', 'Échecs']);
    expect($response->viewData('tagMatch'))->toBe('all');
    expect($xpath->query('//article[@data-home-card]')->length)->toBe(4);
    expect(trim($xpath->query('//*[@id="home-count"]')->item(0)->textContent))->toStartWith('4 événements');
    $response->assertSee('Jeux &amp; rencontres', false)->assertSee('Centre de Neuchâtel');
})->with(['home' => '/', 'resource index' => '/events']);

it('filters by a real association without duplicating events or including untagged events', function () {
    $response = $this->get(route('events.index', ['tags' => [$this->tags['games']->id]]))->assertOk();

    expect($response->viewData('events')->modelKeys())->toEqualCanonicalizing([
        $this->events['chess']->id,
        $this->events['workshop']->id,
    ]);
    expect(eventSearchXPath($response->getContent())->query('//article[@data-home-card]')->length)->toBe(2);
});

it('combines text and tag filters instead of matching either one', function () {
    $response = $this->get(route('events.index', ['q' => 'atelier', 'tags' => [$this->tags['games']->id]]))->assertOk();

    expect($response->viewData('events')->modelKeys())->toBe([$this->events['workshop']->id]);
    $xpath = eventSearchXPath($response->getContent());
    expect($xpath->query('//article[@data-home-card]')->length)->toBe(1);
    expect(trim($xpath->query('//*[@id="home-count"]')->item(0)->textContent))->toStartWith('1 événement');
});

it('matches all selected tags by default and supports either matching mode', function (array $tagKeys, ?string $mode, array $eventKeys) {
    $query = ['tags' => array_map(fn (string $key) => $this->tags[$key]->id, $tagKeys)];
    if ($mode !== null) {
        $query['tag_match'] = $mode;
    }

    $response = $this->get(route('events.index', $query))->assertOk();

    expect($response->viewData('events')->modelKeys())->toEqualCanonicalizing(
        array_map(fn (string $key) => $this->events[$key]->id, $eventKeys),
    );
    expect($response->viewData('selectedTags')->modelKeys())->toEqualCanonicalizing($query['tags']);
    expect($response->viewData('tagMatch'))->toBe($mode ?? 'all');
})->with([
    'default intersection' => [['music', 'games'], null, ['workshop']],
    'explicit intersection' => [['games', 'chess'], 'all', ['chess']],
    'empty intersection' => [['music', 'chess'], 'all', []],
    'union without duplicates' => [['music', 'games'], 'any', ['chess', 'concert', 'workshop']],
]);

it('still requires matching text when any selected tag may match', function () {
    $response = $this->get(route('events.index', [
        'q' => 'atelier',
        'tags' => [$this->tags['games']->id, $this->tags['music']->id],
        'tag_match' => 'any',
    ]))->assertOk();

    expect($response->viewData('events')->modelKeys())->toBe([$this->events['workshop']->id]);
});

it('does not exclude untagged events when no tags are selected in either mode', function (string $mode) {
    $response = $this->get(route('events.index', ['tag_match' => $mode]))->assertOk();

    expect($response->viewData('events')->modelKeys())->toEqualCanonicalizing($this->events->pluck('id')->all());
})->with(['all', 'any']);

it('renders a large tag catalogue and preserves a large selection without requiring JavaScript', function () {
    $tagIds = collect(range(1, 100))->map(fn (int $number) => Tag::create([
        'name' => sprintf('Activité %03d', $number),
    ])->id)->all();
    $this->events['workshop']->tags()->attach($tagIds);

    $response = $this->get(route('events.index', ['tags' => $tagIds]))->assertOk();
    $xpath = eventSearchXPath($response->getContent());

    expect($response->viewData('events')->modelKeys())->toBe([$this->events['workshop']->id]);
    expect($xpath->query('//input[@type="checkbox"][@name="tags[]"]')->length)->toBe(104);
    expect($xpath->query('//input[@name="tags[]"][@checked]')->length)->toBe(100);
    expect($xpath->query('//input[@id="home-tag-search"]')->length)->toBe(1);
});

it('searches titles descriptions locations and tag names without case or accent differences', function (string $query, array $keys) {
    $response = $this->get(route('events.index', ['q' => $query]))->assertOk();

    expect($response->viewData('events')->modelKeys())->toEqualCanonicalizing(
        array_map(fn (string $key) => $this->events[$key]->id, $keys),
    );
})->with([
    'title and whitespace' => ['  SOIREE   ECHECS  ', ['chess']],
    'description' => ['DEBUTANTS', ['workshop']],
    'location' => ['NEUCHATEL', ['chess']],
    'associated tag' => ['jeux & rencontres', ['chess', 'workshop']],
]);

it('treats percent and underscore characters as literal search text', function (string $query, string $field) {
    $event = $this->events['concert'];
    $event->update([$field => 'Rencontre 100% locale_code']);
    $response = $this->get(route('events.index', ['q' => $query]))->assertOk();

    expect($response->viewData('events')->modelKeys())->toBe([$event->id]);
})->with(['percent' => ['%', 'title'], 'underscore' => ['_', 'description']]);

it('preserves emoji searches instead of treating them as empty text', function () {
    $url = route('events.index', ['q' => '🎲']);
    $this->get($url)->assertOk()
        ->assertViewHas('events', fn ($events) => $events->isEmpty());

    $event = $this->events['workshop'];
    $event->update(['title' => 'Atelier jeux 🎲']);
    $response = $this->get($url)->assertOk();

    expect($response->viewData('events')->modelKeys())->toBe([$event->id]);
});

it('preserves multiple selections and matching mode and provides a reset to the unfiltered listing', function () {
    $tagIds = [$this->tags['games']->id, $this->tags['music']->id];
    $response = $this->get(route('events.index', ['q' => '  atelier  ', 'tags' => $tagIds, 'tag_match' => 'any']))->assertOk();
    $xpath = eventSearchXPath($response->getContent());
    $input = $xpath->query('//input[@name="q"]')->item(0);
    $selected = $xpath->query('//input[@name="tags[]"][@checked]');
    $mode = $xpath->query('//input[@name="tag_match"][@checked]')->item(0);
    $form = $xpath->query('//form[.//input[@name="q"]]')->item(0);

    expect($input->getAttribute('value'))->toBe('atelier');
    expect(array_map(fn (DOMElement $checkbox) => (int) $checkbox->getAttribute('value'), iterator_to_array($selected)))
        ->toEqualCanonicalizing($tagIds);
    expect($mode->getAttribute('value'))->toBe('any');
    expect(strtolower($form->getAttribute('method')))->toBe('get');
    expect($form->getAttribute('action'))->toBe(route('events.index'));
    $resetLinks = $xpath->query('//a[@href="'.route('events.index').'"][contains(., "Réinitialiser")]');
    expect($resetLinks->length)->toBeGreaterThan(0);
    $this->get($resetLinks->item(0)->getAttribute('href'))->assertOk()
        ->assertViewHas('events', fn ($events) => $events->count() === 4);
});

it('removes one applied tag without losing the search text matching mode or other tags', function () {
    $response = $this->get(route('events.index', [
        'q' => 'atelier',
        'tags' => [$this->tags['games']->id, $this->tags['music']->id],
        'tag_match' => 'any',
    ]))->assertOk();
    $xpath = eventSearchXPath($response->getContent());
    $removeLink = $xpath->query('//a[@aria-label="Retirer le filtre Musique"]')->item(0);

    expect($removeLink)->not->toBeNull();
    $this->get($removeLink->getAttribute('href'))->assertOk()
        ->assertViewHas('search', 'atelier')
        ->assertViewHas('tagMatch', 'any')
        ->assertViewHas('selectedTags', fn ($tags) => $tags->modelKeys() === [$this->tags['games']->id])
        ->assertViewHas('events', fn ($events) => $events->modelKeys() === [$this->events['workshop']->id]);
});

it('shows an empty state and zero count for unused tags and unmatched combined filters', function (string $kind) {
    $query = $kind === 'unused tag'
        ? ['tags' => [$this->tags['unused']->id]]
        : ['tags' => [$this->tags['music']->id], 'q' => 'échecs'];
    $response = $this->get(route('events.index', $query))->assertOk();
    $xpath = eventSearchXPath($response->getContent());

    expect($response->viewData('events'))->toHaveCount(0);
    expect($xpath->query('//article[@data-home-card]')->length)->toBe(0);
    expect($xpath->query('//*[@id="home-empty"]')->length)->toBe(1);
    expect($xpath->query('//*[@id="home-empty"]')->item(0)->hasAttribute('hidden'))->toBeFalse();
    expect(trim($xpath->query('//*[@id="home-count"]')->item(0)->textContent))->toStartWith('0 ');
})->with(['unused tag', 'combined mismatch']);

it('redirects invalid search parameters to the clean index with validation errors', function (array $query, string $error) {
    $this->from(route('events.index', $query))->get(route('events.index', $query))
        ->assertRedirect(route('events.index'))->assertSessionHasErrors($error);

    // Follow the redirect with the browser's session cookie.
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('events.index'))
        ->assertOk()->assertViewHas('events', fn ($events) => $events->count() === 4);
})->with([
    'array text' => [['q' => ['invalid']], 'q'],
    'long text' => [['q' => str_repeat('x', 201)], 'q'],
    'scalar selection' => [['tags' => 1], 'tags'],
    'nested array tag' => [['tags' => [[1]]], 'tags.0'],
    'text tag' => [['tags' => ['music']], 'tags.0'],
    'unknown tag' => [['tags' => [999999]], 'tags.0'],
    'empty tag' => [['tags' => ['']], 'tags.0'],
    'duplicate tags' => [['tags' => [1, '1']], 'tags.0'],
    'unknown matching mode' => [['tag_match' => 'invalid'], 'tag_match'],
    'array matching mode' => [['tag_match' => ['all']], 'tag_match'],
]);

it('accepts an empty search and empty tag selection', function () {
    $this->get(route('events.index', ['q' => '   ', 'tags' => [], 'tag_match' => '']))->assertOk()
        ->assertViewHas('events', fn ($events) => $events->count() === 4)
        ->assertViewHas('search', '')
        ->assertViewHas('selectedTags', fn ($tags) => $tags->isEmpty())
        ->assertViewHas('tagMatch', 'all');
});

it('renders the empty catalogue without requiring events or tags', function () {
    Event::query()->delete();
    Tag::query()->delete();
    $response = $this->get(route('events.index'))->assertOk();
    $xpath = eventSearchXPath($response->getContent());

    expect($response->viewData('events'))->toHaveCount(0);
    expect($response->viewData('tags'))->toHaveCount(0);
    expect($xpath->query('//input[@name="tags[]"]')->length)->toBe(0);
    expect($xpath->query('//*[@id="home-empty"]')->item(0)->hasAttribute('hidden'))->toBeFalse();
});

function eventSearchXPath(string $html): DOMXPath
{
    $document = new DOMDocument();
    $previousErrorHandling = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorHandling);

    return new DOMXPath($document);
}
