<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ProductStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;

test('report reasons expose indonesian labels and options', function () {
    expect(ReportReason::NotAsDescribed->label())->toBe('Tidak sesuai deskripsi')
        ->and(ReportReason::Prohibited->label())->toBe('Melanggar ketentuan')
        ->and(ReportReason::Other->label())->toBe('Lainnya')
        ->and(ReportReason::options())->toBe([
            ['value' => 'not_as_described', 'label' => 'Tidak sesuai deskripsi'],
            ['value' => 'prohibited', 'label' => 'Melanggar ketentuan'],
            ['value' => 'other', 'label' => 'Lainnya'],
        ]);
});

test('report status exposes labels, admin targets, and open check', function () {
    expect(ReportStatus::Open->label())->toBe('Menunggu')
        ->and(ReportStatus::Resolved->label())->toBe('Selesai')
        ->and(ReportStatus::Dismissed->label())->toBe('Ditolak')
        ->and(ReportStatus::Open->isOpen())->toBeTrue()
        ->and(ReportStatus::Resolved->isOpen())->toBeFalse()
        ->and(ReportStatus::Dismissed->isOpen())->toBeFalse()
        ->and(ReportStatus::adminTargets())->toBe([
            ReportStatus::Resolved,
            ReportStatus::Dismissed,
        ])
        ->and(ReportStatus::options())->toBe([
            ['value' => 'open', 'label' => 'Menunggu'],
            ['value' => 'resolved', 'label' => 'Selesai'],
            ['value' => 'dismissed', 'label' => 'Ditolak'],
        ]);
});

test('audit enums expose stable persisted values', function () {
    expect(array_map(static fn (AuditAction $action): string => $action->value, AuditAction::cases()))->toBe([
        'user_suspended',
        'user_activated',
        'seller_suspended',
        'seller_activated',
        'product_taken_down',
        'report_resolved',
        'report_dismissed',
        'review_taken_down',
    ])->and(array_map(static fn (AuditSubject $subject): string => $subject->value, AuditSubject::cases()))->toBe([
        'user',
        'seller_profile',
        'product',
        'report',
        'review',
    ]);
});

test('account, seller, role, and product statuses expose indonesian labels', function () {
    expect(UserStatus::Active->label())->toBe('Aktif')
        ->and(UserStatus::Suspended->label())->toBe('Ditangguhkan')
        ->and(SellerStatus::Active->label())->toBe('Aktif')
        ->and(SellerStatus::Suspended->label())->toBe('Ditangguhkan')
        ->and(UserRole::Buyer->label())->toBe('Pembeli')
        ->and(UserRole::Admin->label())->toBe('Admin')
        ->and(ProductStatus::Active->label())->toBe('Aktif')
        ->and(ProductStatus::Inactive->label())->toBe('Nonaktif');
});
