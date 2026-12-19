<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;

test('eloquent strict mode is enabled outside production', function () {
    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue();
});
