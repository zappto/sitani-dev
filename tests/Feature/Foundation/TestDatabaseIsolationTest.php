<?php

declare(strict_types=1);

test('tests use the isolated postgresql test database', function () {
    expect(config('database.default'))->toBe('pgsql')
        ->and(config('database.connections.pgsql.database'))->toBe('sitani_test');
});
