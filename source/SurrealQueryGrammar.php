<?php

declare(strict_types=1);

namespace AdaLiszk\Laravel\Surreal;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\Grammar;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Surreal\Cbor\Types\Record\RecordId;
use Surreal\Cbor\Types\Record\StringRecordId;

final class SurrealQueryGrammar extends Grammar
{
    protected $operators = ['=', '<', '>', '<=', '>=', '<>', '!=', '~'];

    protected function wrapValue($value): string
    {
        return '`' . $value . '`';
    }

    public function supportsSavepoints(): bool
    {
        return false;
    }

    // region: Parameter parsing

    private int $paramIndex = 0;

    public function resetParameters(): void
    {
        $this->paramIndex = 0;
    }

    public function parameter($value): string
    {
        return '$p' . $this->paramIndex++;
    }

    // endregion

    //    public function compileDelete(Builder $query): string
    //    {
    //        $table = $this->wrapTable($query->from);
    //        $where = $this->compileWheres($query);
    //
    //        return match (true) {
    //            isset($query->joins) => $this->compileDeleteWithJoins($query, $table, $where),
    //            default => $this->compileDeleteWithoutJoins($query, $table, $where),
    //        };
    //    }

    //    public function compileWheres(Builder $query): string
    //    {
    //        return match (true) {
    //            count($query->wheres) > 0 => $this->concatenateWhereClauses(
    //                sql: $this->compileWheresToArray($query),
    //                query: $query,
    //            ),
    //            default => '',
    //        };
    //    }

    //    /**
    //     * @param Builder $query
    //     * @param  array<int, string>  $sql
    //     */
    //    protected function concatenateWhereClauses($query, $sql): string
    //    {
    //        $conjunction = $query instanceof JoinClause ? 'on' : 'where';
    //
    //        return $conjunction.' '.$this->removeLeadingBoolean(implode(' ', $sql));
    //    }

    /**
     * @param  Builder  $query
     * @return array<int, string>
     */
    protected function compileWheresToArray($query): array
    {
        return new Collection($query->wheres)->map(fn($where) => match (true) {
            !isset($where['value']) => $where,
            $where['value'] instanceof RecordId, $where['value'] instanceof StringRecordId => [
                ...$where,
                'type' => 'FromRecordId',
            ],
            Str::endsWith($where['column'], 'id') => [
                ...$where,
                'type' => 'ToRecordId',
            ],
            default => $where,
        })->map(fn($where) => $where['boolean'] . ' ' . $this->{"where{$where['type']}"}($query, $where))->all();
    }

    /**
     * @param array{
     *     column: string,
     *     operator: string,
     *     value: StringRecordId|RecordId,
     * } $where
     *
     * @noinspection PhpUnused ->compileWheresToArray() does use it
     */
    protected function whereFromRecordId(Builder $query, array $where): string
    {
        $column = match (true) {
            Str::contains($where['column'], '.') => explode('.', $where['column'])[1],
            default => $where['column'],
        };

        return (
            $this->wrap($column)
            . ' '
            . implode(' ', [
                $where['operator'],
                'type::record('
                . $this->parameter($where['value'])
                . ')',
            ])
        );
    }

    /**
     * @param array{
     *     column: string,
     *     operator: string,
     *     value: string,
     * } $where
     *
     * @noinspection PhpUnused ->compileWheresToArray() does use it
     */
    protected function whereToRecordId(Builder $query, array $where): string
    {
        $table = match (true) {
            Str::contains($where['column'], '.') => explode('.', $where['column'])[0],
            default => $query->from,
        };

        $column = match (true) {
            Str::contains($where['column'], '.') => explode('.', $where['column'])[1],
            default => $where['column'],
        };

        return (
            $this->wrap($column)
            . ' '
            . implode(' ', [
                $where['operator'],
                'type::thing("'
                . $table
                . '", '
                . $this->parameter($where['value'])
                . ')',
            ])
        );
    }

    protected function compileDeleteWithoutJoins(Builder $query, $table, $where): string
    {
        return "delete $table $where";
    }
}
