<?php

declare(strict_types=1);

use App\Data\CatalogSearchData;

test('normalizes catalog keyword from validated input', function () {
    expect(CatalogSearchData::fromValidated([])->keyword)->toBeNull()
        ->and(CatalogSearchData::fromValidated(['q' => null])->keyword)->toBeNull()
        ->and(CatalogSearchData::fromValidated(['q' => '   '])->keyword)->toBeNull()
        ->and(CatalogSearchData::fromValidated(['q' => '  Bayam Segar  '])->keyword)->toBe('Bayam Segar');
});

test('builds a literal like pattern from the keyword', function () {
    expect((new CatalogSearchData('Bayam'))->likePattern())->toBe('%Bayam%')
        ->and((new CatalogSearchData('50% off'))->likePattern())->toBe('%50\% off%')
        ->and((new CatalogSearchData('say_ur'))->likePattern())->toBe('%say\_ur%')
        ->and((new CatalogSearchData('a\\b'))->likePattern())->toBe('%a\\\\b%')
        ->and((new CatalogSearchData(null))->likePattern())->toBeNull();
});
