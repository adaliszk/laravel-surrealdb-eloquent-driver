<?php

namespace AdaLiszk\Laravel\Surreal\Test;

use Illuminate\Support\Str;
use Surreal\Cbor\Types\Record\RecordId;
use Illuminate\Support\Facades\DB;

it('support simple lifecycle', function () {
    $recordId = new RecordId(table: 'query_test', id: Str::ulid());
    DB::insert($recordId);
    expect(DB::select($recordId))
        ->not->toBeEmpty();

    $thingData = [
        'text' => fake()->sentence(),
        'email' => fake()->email(),
    ];
    DB::update($recordId, $thingData);
    $thingHasData = DB::select($recordId);
    expect($thingHasData)
        ->toMatchArray(['id' => $recordId, ...$thingData]);

    DB::delete($recordId);
    expect(DB::select($recordId))
        ->toBeEmpty();
});

it('support bindings', function ($query, $bindings) {
    $rowsChanged = DB::affectingStatement($query, $bindings);
    expect($rowsChanged)->toBe(1);
})->with([
    ['INSERT INTO query_test { text: $p0 }', ['foo']],
    ['INSERT INTO query_test { text: $text }', ['text' => 'foo']],
    ['INSERT INTO query_test (text) VALUES ($p0)', ['bar']],
    ['INSERT INTO query_test (text) VALUES ($text)', ['text' => 'bar']],
]);
