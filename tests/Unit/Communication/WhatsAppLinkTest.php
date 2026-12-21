<?php

declare(strict_types=1);

use App\Support\WhatsAppLink;

test('builds a WhatsApp link from seller contact numbers in local and international formats', function () {
    expect(WhatsAppLink::build('081234567890', 'Halo'))
        ->toBe('https://wa.me/6281234567890?text=Halo')
        ->and(WhatsAppLink::build('+6281234567890', 'Halo'))
        ->toBe('https://wa.me/6281234567890?text=Halo')
        ->and(WhatsAppLink::build('+081234567890', 'Halo'))
        ->toBe('https://wa.me/6281234567890?text=Halo')
        ->and(WhatsAppLink::build(' 081234567890 ', 'Halo'))
        ->toBe('https://wa.me/6281234567890?text=Halo');
});

test('accepts seller contact numbers within the eight to fifteen digit boundary', function () {
    expect(WhatsAppLink::build('08123456', 'Halo'))
        ->toBe('https://wa.me/628123456?text=Halo')
        ->and(WhatsAppLink::build('081234567890123', 'Halo'))
        ->toBe('https://wa.me/6281234567890123?text=Halo')
        ->and(WhatsAppLink::build('62812345678', 'Halo'))
        ->toBe('https://wa.me/62812345678?text=Halo');
});

test('rejects invalid or unsafe seller contact formats', function (string $contact) {
    expect(WhatsAppLink::build($contact, 'Halo'))->toBeNull();
})->with([
    'empty' => '',
    'whitespace' => '   ',
    'letters' => 'abc',
    'too short' => '1234567',
    'too long' => '1234567890123456',
    'dashes' => '0812-3456-7890',
    'inner space' => '08123456789 0',
    'country code with space' => '+62 81234567890',
    'double plus' => '++6281234567890',
    'letters suffix' => '081234567890abc',
    'embedded query' => '081234567890?text=evil',
    'scheme injection' => 'javascript:alert(1)',
]);

test('encodes the initial message and keeps the fixed wa.me host', function () {
    $url = WhatsAppLink::build('081234567890', 'Halo & tanya? #1 "uji" 😀');

    expect($url)->toBe(
        'https://wa.me/6281234567890?text=Halo%20%26%20tanya%3F%20%231%20%22uji%22%20%F0%9F%98%80',
    );

    $parts = parse_url((string) $url);

    expect($parts)->toMatchArray([
        'scheme' => 'https',
        'host' => 'wa.me',
        'path' => '/6281234567890',
    ]);
});
