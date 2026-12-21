<?php

declare(strict_types=1);

use App\Data\ReportData;
use App\Data\ReportHandlingData;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;

test('parses and normalizes validated report data', function () {
    $data = ReportData::fromValidated([
        'reason' => 'not_as_described',
        'details' => '  Harga tidak sesuai  ',
    ]);

    expect($data->reason)->toBe(ReportReason::NotAsDescribed)
        ->and($data->details)->toBe('Harga tidak sesuai');
});

test('converts blank report details to null', function () {
    $data = ReportData::fromValidated([
        'reason' => ReportReason::Other,
        'details' => '   ',
    ]);

    expect($data->reason)->toBe(ReportReason::Other)
        ->and($data->details)->toBeNull();
});

test('parses and normalizes validated report handling data', function () {
    $data = ReportHandlingData::fromValidated([
        'status' => 'resolved',
        'admin_note' => '  Produk sudah diperbaiki  ',
    ]);

    expect($data->status)->toBe(ReportStatus::Resolved)
        ->and($data->note)->toBe('Produk sudah diperbaiki');
});

test('converts blank handling note to null and accepts enum instance', function () {
    $data = ReportHandlingData::fromValidated([
        'status' => ReportStatus::Dismissed,
        'admin_note' => '   ',
    ]);

    expect($data->status)->toBe(ReportStatus::Dismissed)
        ->and($data->note)->toBeNull();
});
