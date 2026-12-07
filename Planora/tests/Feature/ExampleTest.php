<?php

test('the application returns a successful response', function () {
    if (config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.database') !== ':memory:'
        || config('database.connections.sqlite.url')) {
        throw new RuntimeException('The home page test requires an in-memory SQLite database.');
    }

    foreach (glob(database_path('migrations/*.php')) as $migration) {
        (require $migration)->up();
    }

    $this->withoutVite();
    $response = $this->get('/');

    $response->assertStatus(200);
});
