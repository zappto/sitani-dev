<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;

test('order status exposes indonesian labels', function () {
    expect(OrderStatus::Pending->label())->toBe('Menunggu Konfirmasi')
        ->and(OrderStatus::Accepted->label())->toBe('Diterima')
        ->and(OrderStatus::Processing->label())->toBe('Diproses')
        ->and(OrderStatus::ReadyForPickup->label())->toBe('Siap Diambil')
        ->and(OrderStatus::Completed->label())->toBe('Selesai')
        ->and(OrderStatus::Rejected->label())->toBe('Ditolak')
        ->and(OrderStatus::Cancelled->label())->toBe('Dibatalkan')
        ->and(PaymentStatus::Unpaid->label())->toBe('Belum dibayar')
        ->and(PaymentStatus::Paid->label())->toBe('Sudah dibayar');
});

test('seller transitions follow the approved order state machine', function () {
    expect(OrderStatus::Pending->sellerTargets())->toBe([
        OrderStatus::Accepted,
        OrderStatus::Rejected,
        OrderStatus::Cancelled,
    ])
        ->and(OrderStatus::Accepted->sellerTargets())->toBe([
            OrderStatus::Processing,
            OrderStatus::Cancelled,
        ])
        ->and(OrderStatus::Processing->sellerTargets())->toBe([
            OrderStatus::ReadyForPickup,
            OrderStatus::Completed,
        ])
        ->and(OrderStatus::ReadyForPickup->sellerTargets())->toBe([
            OrderStatus::Completed,
        ])
        ->and(OrderStatus::Completed->sellerTargets())->toBe([])
        ->and(OrderStatus::Rejected->sellerTargets())->toBe([])
        ->and(OrderStatus::Cancelled->sellerTargets())->toBe([]);
});

test('buyer can cancel only pending or accepted orders', function () {
    expect(OrderStatus::Pending->buyerCanCancel())->toBeTrue()
        ->and(OrderStatus::Accepted->buyerCanCancel())->toBeTrue()
        ->and(OrderStatus::Processing->buyerCanCancel())->toBeFalse()
        ->and(OrderStatus::ReadyForPickup->buyerCanCancel())->toBeFalse()
        ->and(OrderStatus::Completed->buyerCanCancel())->toBeFalse()
        ->and(OrderStatus::Rejected->buyerCanCancel())->toBeFalse()
        ->and(OrderStatus::Cancelled->buyerCanCancel())->toBeFalse();
});

test('terminal statuses are identified and options cover all statuses', function () {
    expect(OrderStatus::Completed->isTerminal())->toBeTrue()
        ->and(OrderStatus::Rejected->isTerminal())->toBeTrue()
        ->and(OrderStatus::Cancelled->isTerminal())->toBeTrue()
        ->and(OrderStatus::Pending->isTerminal())->toBeFalse()
        ->and(OrderStatus::Accepted->isTerminal())->toBeFalse()
        ->and(OrderStatus::Processing->isTerminal())->toBeFalse()
        ->and(OrderStatus::ReadyForPickup->isTerminal())->toBeFalse();

    $options = OrderStatus::options();

    expect($options)->toHaveCount(7)
        ->and($options[0])->toBe(['value' => 'pending', 'label' => 'Menunggu Konfirmasi'])
        ->and($options[6])->toBe(['value' => 'cancelled', 'label' => 'Dibatalkan']);
});
