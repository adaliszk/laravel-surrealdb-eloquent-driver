# Laravel SurrealDB Eloquent Driver

[![Latest Version](https://img.shields.io/packagist/v/adaliszk/laravel-surrealdb.svg?style=flat-square)](https://packagist.org/packages/adaliszk/laravel-surrealdb)
[![License](https://img.shields.io/packagist/l/adaliszk/laravel-surrealdb.svg?style=flat-square)](LICENSE.md)

A first-class [SurrealDB](https://surrealdb.com) database driver for [Laravel](https://laravel.com).
It plugs SurrealDB into Laravel's native database layer, so you can talk to it through the
`DB` facade, the Query Builder, and Eloquent — just like you would with MySQL, PostgreSQL,
or SQLite.

## Requirements

- PHP 8.3+
- Laravel 12+
- SurrealDB 3+

## Installation

```bash
composer require adaliszk/laravel-surrealdb
```

Normally, `SurrealServiceProvider` is auto-discovered through Laravel's package discovery, but you can add it manually:

```php
# bootstrap/providers.php
return [
    AdaLiszk\Laravel\Surreal\SurrealServiceProvider::class,
];
```

Add a SurrealDB connection for Laravel databases:

```php
# config/database.php
'connections' => [
    # ...
    'surreal' => [
        'driver'    => 'surreal',
        'uri'       => env('SURREAL_URI', 'ws://127.0.0.1:8000/rpc'), // you can also use: http://127.0.0.1:8000
        'namespace' => env('SURREAL_NAMESPACE', 'app'),
        'database'  => env('SURREAL_DATABASE', 'app'),
        'username'  => env('SURREAL_USERNAME'),
        'password'  => env('SURREAL_PASSWORD'),
    ],
    # ...
],
```

## Connection options

| Key         | Required | Description                                                                |
| ----------- | -------- | -------------------------------------------------------------------------- |
| `driver`    | yes      | Must be `surreal`.                                                         |
| `uri`       | yes      | Endpoint URL. Use `http(s)://host:8000` or `ws(s)://host:8000/rpc`.        |
| `namespace` | yes      | SurrealDB namespace to select on connect.                                  |
| `database`  | yes      | SurrealDB database to select on connect.                                   |
| `username`  | no       | Sign-in user. Omit for an unauthenticated/guest connection.                |
| `password`  | no       | Sign-in password. When set, the driver signs in and authenticates the JWT. |

## Additions for Surreal Support

While everything works as expected with the regular Eloquent and DB usage in Laravel, SurrealDB has a few extra features
that the driver exposes for ease of use.

### Record IDs

SurrealDB identifies records with typed `RecordId`s (`table:id`). The driver understands them
directly, and the query grammar transparently converts between `RecordId` values and `id`-suffixed
columns:

```php
use Illuminate\Support\Str;
use Surreal\Cbor\Types\Record\RecordId;

$db = DB::connection('surreal');
$id = new RecordId(table: 'user', id: Str::ulid());

$db->insert($id);
$db->update($id, ['email' => 'ada@example.com']);
$db->select($id);
$db->delete($id);
```

### Raw SurrealQL with bindings

Named and positional bindings are both supported and are passed to SurrealDB as parameters:

```php
$db = DB::connection('surreal');

$db->statement('INSERT INTO user { text: $text }', ['text' => 'hello']);
$db->statement('INSERT INTO user (text) VALUES (?)', ['hello']);
```

### Other Laravel features

Because the driver registers a real database connection, the framework features that are backed by
the `database` driver can point at SurrealDB by setting their connection to `surreal`. No extra
provider or store is needed — just reuse the connection you configured above.

```php
# config/cache.php
'stores' => [
    'surreal' => [
        'driver'     => 'database',
        'connection' => 'surreal',
        'table'      => 'cache',
    ],
],
```

```php
# config/queue.php
'connections' => [
    'surreal' => [
        'driver'      => 'database',
        'connection'  => 'surreal',
        'table'       => 'jobs',
        'queue'       => 'default',
        'retry_after' => 90,
    ],
],
```

The same applies to the `database` session and the job batching / failed-jobs tables
(`jobs`, `job_batches`, `failed_jobs`).

> [!WARNING]\
> These features lean on schema, locking, and aggregate query support that the driver is still completing
> (see [Status](#status)). Dispatching jobs onto the `jobs` table is exercised by the test suite, but cache locks,
> batching, and the schema migrations that create these tables are not fully wired up yet.
> Treat cache/queue/session support as experimental!

## Development

This repository ships a [Nix](https://nixos.org) flake that provisions PHP, Composer, Pest,
SurrealDB, and the formatting tooling:

```bash
nix develop
```

The test suite runs with [Pest](https://pestphp.com) and expects a reachable SurrealDB instance
(the tests target a `127.0.0.1:8000` host:

```bash
pest
```

## Status

This is an early-stage driver focused on the common CRUD surface of Laravel's database layer. Primarily driven
by the in-house usage at [Cyan-Group](https://cyan-group.de), but I do intend to complete the full solution.

The list below tracks what a full Laravel database driver provides and where this implementation currently
stands. Anything unchecked either works partially or not at all:

**Connection & queries**

- [x] Connection resolver registered as the `surreal` driver
- [x] Basic CRUD (`select` / `insert` / `update` / `delete`)
- [x] Named and positional query bindings
- [x] `RecordId` handling and `id`-column conversion in `where` clauses
- [ ] Transactions, `commit` / `rollBack`, and savepoints
- [ ] Read/write connection splitting and automatic reconnection
- [ ] Query event logging, `pretend()` mode, and full bind-parameter logging

**Query builder**

- [ ] Joins (graph traversal / `RELATE` edges)
- [ ] Unions and subqueries
- [ ] Aggregates (`count` / `sum` / `avg` / `min` / `max`)
- [ ] `groupBy` / `having` / `distinct`
- [ ] `orderBy` / `limit` / `offset` and pagination
- [ ] `upsert`, `increment` / `decrement`, and bulk operations

**Schema & migrations**

- [x] Listing existing tables (`compileTables`)
- [ ] `Schema::create` / `table` / `drop` (`DEFINE` / `REMOVE TABLE`)
- [ ] Column and field definitions (`DEFINE FIELD`, types, defaults, assertions)
- [ ] Indexes and unique constraints (`DEFINE INDEX`)
- [ ] Migration column introspection (types, nullability, defaults)

**Eloquent**

- [x] Models backed by the `surreal` connection
- [x] `create` / `find` / `destroy` with explicit or generated record ids
- [ ] Relationships mapped to SurrealDB record links and graph edges
- [ ] Casting of SurrealDB native types (`datetime`, `duration`, `geometry`, record links)

## Contributions

The project is under [MIT License](LICENSE.md), so feel free to modify or fork it. My hope is that if you do,
you also open Pull Requests so that we may improve this over-time with everyone.

Note that there is an [AGENTS](AGENTS.md) with rules on how to use LLMs. Un a nutshell as long as a human
is in the driver-seat with actual knowledge on how the code should look like, then generating the grunt work is
fine. Do take the time to review the changes!
