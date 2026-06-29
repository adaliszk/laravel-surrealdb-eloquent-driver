<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use AdaLiszk\Laravel\Surreal\SurrealServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Testing\Concerns\InteractsWithDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use PhpStaticAnalysis\Attributes\Throws;

abstract class PestContext extends TestCase
{
    use InteractsWithDatabase, RefreshDatabase;

    #[Override]
    #[Throws(Illuminate\Contracts\Container\BindingResolutionException::class)]
    public function createApplication(): Application
    {
        if (getenv('WORKDIR') !== false) {
            chdir(getenv('WORKDIR'));
        }

        if (!file_exists('.env')) {
            file_put_contents('.env', '');
        }

        $app = Application::configure(basePath: dirname(__DIR__))
            ->withExceptions(function (Exceptions $exceptions) {})
            ->create();

        $app->make(Kernel::class)->bootstrap();

        // Mimic Discovery
        $app->register(SurrealServiceProvider::class);

        // Configure for Local Mode
        $config = $app->make('config');
        $config->set(['logging.default' => 'null']);
        $config->set(['database.default' => 'surreal']);
        $config->set(['database.connections.surreal' => [
            'driver' => 'surreal',
            'uri' => 'ws://database:8000/rpc',
            'namespace' => 'dev',
            'database' => 'testing',
        ]]);
        $config->set(['queue.default' => 'sync']);
        $config->set(['queue.batching' => 'sync']);
        $config->set(['cache.default' => 'array']);

        return $app;
    }
}

/**
 * Closure that will bound to test cases provided in the path. This is useful
 * to pass dependencies and methods for each test through `$this->`.
 *
 * See: https://pestphp.com/docs/custom-helpers
 */
pest()->extends(PestContext::class)->in(__DIR__);
