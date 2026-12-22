<?php

declare(strict_types=1);

use App\Data\ReviewData;
use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ReviewStatus;

test('review status exposes indonesian labels and visibility check', function () {
    expect(ReviewStatus::Visible->label())->toBe('Tampil')
        ->and(ReviewStatus::Hidden->label())->toBe('Disembunyikan')
        ->and(ReviewStatus::Visible->isVisible())->toBeTrue()
        ->and(ReviewStatus::Hidden->isVisible())->toBeFalse();
});

test('review data parses validated rating and trims body', function () {
    $data = ReviewData::fromValidated([
        'rating' => '4',
        'body' => '  Sayuran segar dan pengiriman rapi  ',
    ]);

    expect($data->rating)->toBe(4)
        ->and($data->body)->toBe('Sayuran segar dan pengiriman rapi');
});

test('review data treats blank body as null and accepts missing body', function () {
    $blank = ReviewData::fromValidated([
        'rating' => 5,
        'body' => '   ',
    ]);
    $missing = ReviewData::fromValidated([
        'rating' => 3,
    ]);

    expect($blank->rating)->toBe(5)
        ->and($blank->body)->toBeNull()
        ->and($missing->rating)->toBe(3)
        ->and($missing->body)->toBeNull();
});

test('review audit action and subject are available', function () {
    expect(AuditAction::ReviewTakenDown->value)->toBe('review_taken_down')
        ->and(AuditSubject::Review->value)->toBe('review');
});
