<?php

declare(strict_types=1);

namespace AdaLiszk\Laravel\Surreal;

use Exception;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Surreal\Cbor\Types\None;
use Surreal\Cbor\Types\Record\RecordId;
use Surreal\Cbor\Types\Record\StringRecordId;
use Surreal\Surreal;

class SurrealConnection extends Connection implements ConnectionInterface
{
    /** @var SurrealGrammar */
    protected $queryGrammar;

    private Surreal $db;

    /**
     * @noinspection PhpMissingParentConstructorInspection intentionally skipping this
     *
     * @throws Exception when the connection or authorization fails
     */
    public function __construct(SurrealConfig $config)
    {
        $this->db = new Surreal();
        $this->db->connect($config->uri, [
            'namespace' => $config->namespace,
            'database' => $config->database,
            'versionCheck' => true,
        ]);

        if (!empty($config->password)) {
            $jwt = $this->db->signIn([
                'namespace' => $config->namespace,
                'database' => $config->database,
                'user' => $config->username,
                'pass' => $config->password,
            ]);
            $this->db->authenticate($jwt);
        }

        $this->queryGrammar = new SurrealQueryGrammar($this);
        $this->schemaGrammar = new SurrealSchemaGrammar($this);
        $this->postProcessor = new SurrealPostProcessor();
    }

    public function getDriverName(): string
    {
        return 'surreal';
    }

    /** @throws Exception when the connection has been broken */
    public function getServerVersion(): string
    {
        return $this->db->version();
    }

    public function getRawReadPdo(): null
    {
        return null;
    }

    public function getRawPdo(): null
    {
        return null;
    }

    public function getReadPdo(): null
    {
        return null;
    }

    public function getPdo(): null
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $bindings
     * @return array<int, mixed>
     */
    public function execute(
        RecordId|StringRecordId|string $query,
        array $bindings = [],
        string $method = 'query',
    ): array {
        $this->queryGrammar->resetParameters();
        $parsedParams = collect($bindings)->mapWithKeys(fn($value, $key) => [
            is_numeric($key) ? 'p' . $key : $key => match (true) {
                $value instanceof RecordId => $value->toString(),
                default => $value,
            },
        ])->toArray();

        $result = $this->run($query, $parsedParams, function ($query, $bindings) use ($method) {
            return match (true) {
                default => $this->db->$method($query, $bindings),
                $this->pretending() => [],
            };
        });

        //        echo implode('', [
        //                $method, '(' . $query . ') with ',
        //                json_encode($parsedParams),
        //                ' yields ',
        //                json_encode($result),
        //            ]) . PHP_EOL;

        return match (true) {
            $result instanceof None => [],
            default => $result,
        };
    }

    /**
     * @param  array<string, mixed>  $bindings
     */
    public function statement($query, $bindings = [], string $method = 'query'): bool
    {
        return count($this->execute($query, $bindings, $method)) > 0;
    }

    /**
     * @param  array<string, mixed>  $bindings
     */
    public function affectingStatement($query, $bindings = [], string $method = 'query'): int
    {
        $result = $this->execute($query, $bindings, $method);
        $this->recordsHaveBeenModified(count($result) > 0);

        return count($result);
    }

    /**
     * @param  RecordId|StringRecordId|string  $query
     * @param  array<string, mixed>  $bindings
     * @return array<int, mixed>
     */
    public function select($query, $bindings = [], $useReadPdo = false): array
    {
        return match (true) {
            Str::startsWith((string) $query, 'select') => $this->execute($query, $bindings),
            default => $this->execute($query, $bindings, 'select'),
        };
    }

    /**
     * @param  RecordId|StringRecordId|string  $query
     * @param  array<string, mixed>  $bindings
     */
    public function insert($query, $bindings = []): bool
    {
        return match (true) {
            Str::startsWith((string) $query, 'insert') => $this->affectingStatement($query, $bindings),
            default => $this->affectingStatement($query, $bindings, 'create'),
        } !== 0;
    }

    /**
     * @param  RecordId|StringRecordId|string  $query
     * @param  array<string, mixed>  $bindings
     */
    public function update($query, $bindings = []): int
    {
        return match (true) {
            Str::startsWith((string) $query, 'update') => $this->affectingStatement($query, $bindings),
            default => $this->affectingStatement($query, $bindings, 'merge'),
        };
    }

    /**
     * @param  RecordId|StringRecordId|string  $query
     * @param  array<string, mixed>  $bindings
     */
    public function delete($query, $bindings = []): int
    {
        return match (true) {
            Str::startsWith((string) $query, 'delete') => $this->affectingStatement($query, $bindings),
            default => $this->affectingStatement($query, $bindings, 'delete'),
        };
    }
}
