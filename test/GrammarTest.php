<?php

namespace AdaLiszk\Laravel\Surreal\Test;

use Illuminate\Support\Facades\DB;
use Surreal\Cbor\Types\Record\RecordId;
use Surreal\Cbor\Types\Record\StringRecordId;

it('compileWhere without filters', function () {
    expect(DB::getQueryGrammar()->compileWheres(DB::query()))->toBe('');
});

it('compileWhere into type::thing', function ($field, $input, $output) {
    $query = DB::query()->from('grammar_test')->where($field, '=', $input);
    expect(DB::getQueryGrammar()->compileWheres($query))->toBe($output);
})->with([
    ['id',              'foo',                                      'where id = type::thing("grammar_test", $p0)'],
    ['grammar_test.id', 'foo',                                      'where id = type::thing("grammar_test", $p0)'],
    ['id',              StringRecordId::create('grammar_test:foo'), 'where id = type::record($p0)'],
    ['id',              RecordId::create('grammar_test', 'foo'), 'where id = type::record($p0)'],
    ['grammar_test.id', StringRecordId::create('grammar_test:foo'), 'where id = type::record($p0)'],
    ['grammar_test.id', RecordId::create('grammar_test', 'foo'), 'where id = type::record($p0)'],
]);
