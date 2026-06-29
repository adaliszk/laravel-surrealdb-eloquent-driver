<?php

namespace AdaLiszk\Laravel\Surreal\Test;

use AdaLiszk\Laravel\Surreal\SurrealConfig;
use AdaLiszk\Laravel\Surreal\SurrealConnection;
use Illuminate\Support\Facades\DB;

it('can connect to the database', function () {
    $db = new SurrealConnection(new SurrealConfig(
        uri: 'http://database:8000',
        namespace: 'testing',
        database: 'connection_test',
        username: '',
        password: '',
    ));
    expect($db)->not->toBeNull()->and($db->getServerVersion())->not->toBeNull();
});

it('resolves as http database driver', function () {
    $db = DB::build([
        'driver' => 'surreal',
        'uri' => 'http://database:8000',
        'namespace' => 'dev',
        'database' => 'testing',
    ]);
    expect($db)->not->toBeNull()->and($db->getServerVersion())->not->toBeNull();
});

it('resolves as ws database driver', function () {
    $db = DB::build([
        'driver' => 'surreal',
        'uri' => 'ws://database:8000/rpc',
        'namespace' => 'dev',
        'database' => 'testing',
    ]);
    expect($db)->not->toBeNull()->and($db->getServerVersion())->not->toBeNull();
})->only();
