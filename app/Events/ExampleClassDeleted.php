<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class ExampleClassDeleted
{
    use Dispatchable;

    /**
     * @param array<string, mixed> $exampleClass
     */
    public function __construct(public array $exampleClass)
    {
    }
}
