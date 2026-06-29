<?php

declare(strict_types=1);

namespace AdaLiszk\Laravel\Surreal;

use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

final class SurrealServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Connection::resolverFor('surreal', function ($connection, $database, $prefix, $config) {
            return new SurrealConnection(SurrealConfig::from($config));
        });
    }
}
