<?php

namespace App\Listeners;

use App\Events\ExampleClassCreated;
use App\Events\ExampleClassDeleted;
use App\Events\ExampleClassUpdated;
use App\Mail\ExampleClassChangeNotification;
use Illuminate\Support\Facades\Mail;

class ExampleClassChangeMailer
{
    public function created(ExampleClassCreated $event): void
    {
        $this->notifyAdmin('created', $event->exampleClass);
    }

    public function updated(ExampleClassUpdated $event): void
    {
        $this->notifyAdmin('updated', $event->exampleClass);
    }

    public function deleted(ExampleClassDeleted $event): void
    {
        $this->notifyAdmin('deleted', $event->exampleClass);
    }

    /**
     * @param array<string, mixed> $exampleClass
     */
    private function notifyAdmin(string $action, array $exampleClass): void
    {
        Mail::to(config('mail.admin_address'))
            ->send(new ExampleClassChangeNotification($action, $exampleClass));
    }
}
