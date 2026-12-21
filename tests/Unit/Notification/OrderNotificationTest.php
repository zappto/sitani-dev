<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Support\NotificationContent;

test('new order notification builds allowlisted seller payload', function () {
    $notification = new NewOrderNotification(
        '0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f',
        'STN-ABC123',
        'Bayam Segar',
        15000,
    );

    expect($notification->via(new stdClass))->toBe(['database'])
        ->and($notification->toDatabase(new stdClass))->toBe([
            'kind' => 'new_order',
            'order_id' => '0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f',
            'order_number' => 'STN-ABC123',
            'product_name' => 'Bayam Segar',
            'total_amount' => 15000,
            'url' => '/seller/orders/0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f',
        ]);
});

test('order status notification builds buyer and seller urls', function () {
    $orderId = '0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f';

    $buyerNotification = OrderStatusChangedNotification::forBuyer(
        $orderId,
        'STN-ABC123',
        OrderStatus::Accepted,
    );
    $sellerNotification = OrderStatusChangedNotification::forSeller(
        $orderId,
        'STN-ABC123',
        OrderStatus::Cancelled,
    );

    expect($buyerNotification->via(new stdClass))->toBe(['database'])
        ->and($buyerNotification->toDatabase(new stdClass))->toBe([
            'kind' => 'order_status_changed',
            'order_id' => $orderId,
            'order_number' => 'STN-ABC123',
            'status' => 'accepted',
            'status_label' => 'Diterima',
            'url' => '/orders/'.$orderId,
        ])
        ->and($sellerNotification->toDatabase(new stdClass))->toBe([
            'kind' => 'order_status_changed',
            'order_id' => $orderId,
            'order_number' => 'STN-ABC123',
            'status' => 'cancelled',
            'status_label' => 'Dibatalkan',
            'url' => '/seller/orders/'.$orderId,
        ]);
});

test('notification content renders new order and status messages', function () {
    $orderId = '0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f';

    expect(NotificationContent::fromData([
        'kind' => 'new_order',
        'order_id' => $orderId,
        'order_number' => 'STN-ABC123',
        'product_name' => 'Bayam Segar',
        'total_amount' => 15000,
        'url' => '/seller/orders/'.$orderId,
    ]))->toBe([
        'kind' => 'new_order',
        'title' => 'Pesanan Baru',
        'message' => 'Pesanan STN-ABC123 untuk Bayam Segar menunggu konfirmasi Anda.',
        'url' => '/seller/orders/'.$orderId,
    ])->and(NotificationContent::fromData([
        'kind' => 'order_status_changed',
        'order_id' => $orderId,
        'order_number' => 'STN-ABC123',
        'status' => 'accepted',
        'status_label' => 'Diterima',
        'url' => '/orders/'.$orderId,
    ]))->toBe([
        'kind' => 'order_status_changed',
        'title' => 'Status Pesanan Diperbarui',
        'message' => 'Pesanan STN-ABC123 kini berstatus Diterima.',
        'url' => '/orders/'.$orderId,
    ]);
});

test('notification content falls back for malformed data and rejects external urls', function () {
    expect(NotificationContent::fromData([]))->toBe([
        'kind' => 'unknown',
        'title' => 'Notifikasi',
        'message' => 'Anda memiliki pembaruan aktivitas.',
        'url' => null,
    ])->and(NotificationContent::fromData([
        'kind' => 'new_order',
        'order_number' => '',
        'product_name' => 123,
        'url' => 'https://evil.example/orders/0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f',
    ]))->toBe([
        'kind' => 'unknown',
        'title' => 'Notifikasi',
        'message' => 'Anda memiliki pembaruan aktivitas.',
        'url' => null,
    ])->and(NotificationContent::fromData([
        'kind' => 'order_status_changed',
        'order_number' => 'STN-ABC123',
        'status_label' => 'Diterima',
        'url' => '//evil.example/orders/0197f3e2-8d4a-7b6c-9e1f-2a3b4c5d6e7f',
    ]))->toBe([
        'kind' => 'order_status_changed',
        'title' => 'Status Pesanan Diperbarui',
        'message' => 'Pesanan STN-ABC123 kini berstatus Diterima.',
        'url' => null,
    ]);
});
