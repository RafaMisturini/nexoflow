<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // Executa antes dos traits de migrations/RefreshDatabase.
        if (! $app->environment('testing')
            || $app['config']->get('database.default') !== 'sqlite'
            || $app['config']->get('database.connections.sqlite.database') !== ':memory:'
            || ! empty($app['config']->get('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Os testes exigem ambiente testing e SQLite em memória. O banco do projeto não pode ser utilizado.');
        }

        return $app;
    }
}
