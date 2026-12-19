<?php

declare(strict_types=1);

use Laravel\Passkeys\Passkeys;

test('passkeys configuration comes from the dedicated config file', function () {
    $appUrl = (string) config('app.url');
    $relyingPartyId = parse_url($appUrl, PHP_URL_HOST);

    expect(config('fortify.passkeys.relying_party_id'))->toBe($relyingPartyId)
        ->and(config('fortify.passkeys.allowed_origins'))->toBe([$appUrl])
        ->and(config('fortify.passkeys.user_handle_secret'))->toBe(config('app.key'))
        ->and(config('fortify.passkeys.timeout'))->toBe(60000)
        ->and(config('passkeys.relying_party_id'))->toBe($relyingPartyId)
        ->and(config('passkeys.allowed_origins'))->toBe([$appUrl])
        ->and(config('passkeys.user_handle_secret'))->toBe(config('app.key'))
        ->and(config('passkeys.timeout'))->toBe(60000)
        ->and(Passkeys::relyingPartyId())->toBe($relyingPartyId)
        ->and(Passkeys::allowedOrigins())->toBe([$appUrl])
        ->and(Passkeys::timeout())->toBe(60000);
});

test('example environment documents production-safe overrides', function () {
    $example = (string) file_get_contents(base_path('.env.example'));

    expect($example)
        ->not->toContain('APP_DEBUG=true')
        ->not->toContain('SESSION_ENCRYPT=false')
        ->toContain('APP_DEBUG=false')
        ->toContain('LOG_LEVEL=warning')
        ->toContain('SESSION_ENCRYPT=true')
        ->toContain('SESSION_SECURE_COOKIE=')
        ->toContain('APP_ENV=production')
        ->toContain('SESSION_SECURE_COOKIE=true');
});
