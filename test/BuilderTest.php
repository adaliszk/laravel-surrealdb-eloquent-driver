<?php

namespace AdaLiszk\Laravel\Surreal\Test;

use Illuminate\Support\Facades\DB;
use Surreal\Cbor\Types\Record\RecordId;

it('support select query', function () {
    $result =DB::query()->select('time::now()');
    expect($result)->not->toBeNull();
});

it('supports builder lifecycle', function () {
    DB::delete('builder_test');

    DB::table('builder_test')->insert([
        ['id' => 'fiz', 'text' => fake()->sentence()],
        ['id' => 'baz', 'text' => fake()->sentence()],
        ['id' => 'fizbuz', 'text' => fake()->sentence()],
    ]);

    $existOnce = DB::query()->select()->from('builder_test')->where('id', '=', 'fiz')->get();
    expect(count($existOnce->first()))->toBe(1);

    DB::table('builder_test')->delete(RecordId::create('builder_test', 'fiz'));
    DB::table('builder_test')->where('id', '=', 'baz')->delete();
    DB::table('builder_test')->delete('fizbuz');

    $cleanupDone = DB::query()->select()->from('builder_test')->get();
    expect(count($cleanupDone->first()))->toBe(0);
});
