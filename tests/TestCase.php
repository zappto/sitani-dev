<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    #[\Override]
    public function createApplication(): Application
    {
        $environment = [
            'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => 'sitani_test',
            'DB_URL' => '',
        ];

        foreach ($environment as $key => $value) {
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }

        $app = parent::createApplication();

        if (
            config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.database') !== 'sitani_test'
        ) {
            throw new RuntimeException('Tests must use the isolated PostgreSQL sitani_test database.');
        }

        return $app;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
