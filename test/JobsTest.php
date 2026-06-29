<?php

namespace AdaLiszk\Laravel\Surreal\Test;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class JobsTest implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function handle(): void
    {
        // Nothing to do
    }
}

it('jobs logging into the database', function () {
    JobsTest::dispatchSync();
})->only();
