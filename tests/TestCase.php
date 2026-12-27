<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $expected = getenv('VS024_EXPECT_DATABASE');
        if (! $app->environment('testing')) {
            throw new \RuntimeException('Pengujian hanya boleh memakai lingkungan testing.');
        }
        if (($expected === false || $expected === '')
            && ($app->make('db')->connection()->getDatabaseName() !== 'nayanikanet_testing'
                || $app->make('db')->connection()->selectOne('SELECT current_database() AS name')->name !== 'nayanikanet_testing')) {
            throw new \RuntimeException('Database pengujian tidak cocok; tes dibatalkan sebelum penyiapan data.');
        }
        if ($expected !== false && $expected !== '') {
            $root = realpath(dirname($app->storagePath()));
            $allowed = realpath($app->basePath('storage/app/private/vs024'));
            $owner = $root && is_file($root.'/owner.json') ? json_decode(file_get_contents($root.'/owner.json'), true) : [];
            if (! preg_match('/^nusanet_vs024_regression_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}$/D', $expected)
                || ! $app->environment('testing') || ! $root || ! $allowed || ! str_starts_with($root, $allowed.DIRECTORY_SEPARATOR)
                || is_link($root) || ($owner['task'] ?? null) !== 'TASK-NN-024' || ($owner['database'] ?? null) !== $expected
                || ($owner['active_database_excluded'] ?? $expected) === $expected
                || $app->make('db')->connection()->selectOne('SELECT current_database() AS name')->name !== $expected) {
                throw new \RuntimeException('Target pengujian terisolasi tidak cocok; tes dibatalkan sebelum penyiapan data.');
            }
        }

        return $app;
    }
}
