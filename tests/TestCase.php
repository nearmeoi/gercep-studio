<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->guardAgainstProductionConfigCache();

        parent::setUp();
    }

    /**
     * Saat config:cache aktif, phpunit.xml tidak bisa mengganti database.
     * Hentikan test sebelum RefreshDatabase menyentuh database produksi.
     */
    private function guardAgainstProductionConfigCache(): void
    {
        $cachedConfig = dirname(__DIR__).'/bootstrap/cache/config.php';

        if (! is_file($cachedConfig)) {
            return;
        }

        $config = require $cachedConfig;
        $environment = $config['app']['env'] ?? null;

        if ($environment !== 'testing') {
            throw new RuntimeException(
                'Config cache aktif (APP_ENV='.($environment ?? 'unknown').'). '.
                'Jalankan `php artisan config:clear` sebelum test agar tidak memakai database produksi.'
            );
        }
    }
}
