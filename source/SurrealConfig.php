<?php

declare(strict_types=1);

namespace AdaLiszk\Laravel\Surreal;

final readonly class SurrealConfig
{
    public function __construct(
        public string $uri,
        public string $namespace,
        public string $database,
        public ?string $username,
        public ?string $password,
    ) {}

    /** @param array<string, mixed> $config */
    public static function from(array $config): self
    {
        return new self(
            uri: $config['uri'],
            namespace: $config['namespace'],
            database: $config['database'],
            username: $config['username'] ?? null,
            password: $config['password'] ?? null,
        );
    }
}
