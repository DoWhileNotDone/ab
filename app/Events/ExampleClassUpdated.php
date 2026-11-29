<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class ExampleClassUpdated
{
    use Dispatchable;

    /**
     * @param array<string, mixed> $exampleClass
     */
    public function __construct(public array $exampleClass)
    {
    }
}
