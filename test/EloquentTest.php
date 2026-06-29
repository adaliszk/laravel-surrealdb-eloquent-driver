<?php

namespace AdaLiszk\Laravel\Surreal\Test;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin Builder<EloquentTest>
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $text
 */
class EloquentTest extends Model
{
    public $connection = 'surreal';

    public $table = 'eloquent_test';

    public $fillable = [
        'name',
        'email',
        'text',
    ];
}

it('support eloquent builder', function () {
    expect(EloquentTest::create([
        'id' => 'one',
        'name' => fake()->name(),
        'email' => fake()->email(),
        'text' => fake()->text(),
    ])->save())
        ->toBeTrue()
        ->and(EloquentTest::find('one'))
        ->toBeInstanceOf(EloquentTest::class)
        ->and(EloquentTest::destroy('one'))
        ->toBe(1);
});
