<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\ConfigurationUrlParser;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app->make('config');
        $connection = $config->get('database.connections.'.$config->get('database.default'), []);
        $database = (new ConfigurationUrlParser)->parseConfiguration($connection);
        $driver = $database['driver'] ?? null;
        $name = $database['database'] ?? '';
        $inMemory = $driver === 'sqlite' && $name === ':memory:';
        $isolatedMysql = env('DOMPIS_ALLOW_TEST_MYSQL') === '1'
            && in_array($driver, ['mysql', 'mariadb'], true)
            && is_string($name) && preg_match('/\A[A-Za-z0-9_]+_(?:test|testing)\z/', $name);

        if (! $app->environment('testing') || (! $inMemory && ! $isolatedMysql)) {
            throw new RuntimeException('Tes dihentikan sebelum migrasi. Gunakan SQLite :memory: atau database khusus berakhiran _test/_testing dengan DOMPIS_ALLOW_TEST_MYSQL=1 dalam APP_ENV=testing.');
        }

        return $app;
    }
}
