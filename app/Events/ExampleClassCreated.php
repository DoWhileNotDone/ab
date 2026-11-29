<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class ExampleClassCreated
{
    use Dispatchable;

    /**
     * @param array<string, mixed> $exampleClass
     */
    public function __construct(public array $exampleClass)
    {
    }
}
