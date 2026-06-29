<?php

declare(strict_types=1);

namespace AdaLiszk\Laravel\Surreal;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Processors\Processor;
use Surreal\Cbor\Types\Record\RecordId;
use Surreal\Cbor\Types\Record\StringRecordId;

final class SurrealPostProcessor extends Processor
{
    public function processInsertGetId(Builder $query, $sql, $values, $sequence = null): RecordId|StringRecordId|null
    {
        /** @var SurrealConnection $db */
        $db = $query->getConnection();
        $result = $db->execute($sql, $values, 'delete');

        return $result[0]['id'] ?? null;
    }
}
