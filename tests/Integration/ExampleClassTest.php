<?php

namespace Tests\Integration;

use App\Events\ExampleClassCreated;
use App\Events\ExampleClassDeleted;
use App\Events\ExampleClassUpdated;
use App\Mail\ExampleClassChangeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExampleClassTest extends TestCase
{
    use RefreshDatabase;

    public function testExampleClassesCanBeCreatedListedReadUpdatedAndDeleted(): void
    {
        $created = $this->postJson('/api/example-classes', [
            'name' => 'Example 123',
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'Example 123')
            ->assertJsonStructure(['id', 'name'])
            ->json();

        $this->assertIsInt($created['id']);
        $this->assertEqualsCanonicalizing(['id', 'name'], array_keys($created));

        $another = $this->postJson('/api/example-classes', [
            'name' => 'Another Example',
        ])->assertCreated()->json();

        $this->assertNotSame($created['id'], $another['id']);

        $this->getJson('/api/example-classes')
            ->assertOk()
            ->assertJsonCount(2);

        $this->getJson('/api/example-classes/' . $created['id'])
            ->assertOk()
            ->assertJsonPath('id', $created['id'])
            ->assertJsonPath('name', 'Example 123');

        $this->putJson('/api/example-classes/' . $created['id'], [
            'name' => 'Updated Name 456',
        ])->assertOk()
            ->assertJsonPath('name', 'Updated Name 456');

        $this->deleteJson('/api/example-classes/' . $created['id'])
            ->assertNoContent();

        $this->getJson('/api/example-classes/' . $created['id'])
            ->assertNotFound();
    }

    public function testExampleClassChangesDispatchEventsWithTheChangedModel(): void
    {
        Event::fake([
            ExampleClassCreated::class,
            ExampleClassUpdated::class,
            ExampleClassDeleted::class,
        ]);

        $created = $this->postJson('/api/example-classes', [
            'name' => 'Created Example',
        ])->assertCreated()->json();

        Event::assertDispatched(
            ExampleClassCreated::class,
            fn (ExampleClassCreated $event): bool => $event->exampleClass['name'] === 'Created Example',
        );

        $this->putJson('/api/example-classes/' . $created['id'], [
            'name' => 'Updated Example',
        ])->assertOk();

        Event::assertDispatched(
            ExampleClassUpdated::class,
            fn (ExampleClassUpdated $event): bool => $event->exampleClass['name'] === 'Updated Example',
        );

        $this->deleteJson('/api/example-classes/' . $created['id'])->assertNoContent();

        Event::assertDispatched(
            ExampleClassDeleted::class,
            fn (ExampleClassDeleted $event): bool => $event->exampleClass['name'] === 'Updated Example',
        );
    }

    public function testExampleClassChangesEmailAdmin(): void
    {
        Mail::fake();

        $created = $this->postJson('/api/example-classes', [
            'name' => 'Created Example',
        ])->assertCreated()->json();

        $this->putJson('/api/example-classes/' . $created['id'], [
            'name' => 'Updated Example',
        ])->assertOk();

        $this->deleteJson('/api/example-classes/' . $created['id'])->assertNoContent();

        Mail::assertSent(ExampleClassChangeNotification::class, 3);
        Mail::assertSent(
            ExampleClassChangeNotification::class,
            fn (ExampleClassChangeNotification $mail): bool => $mail->action === 'created'
                && $mail->exampleClass['name'] === 'Created Example'
                && $mail->hasTo('admin@example.com'),
        );
        Mail::assertSent(
            ExampleClassChangeNotification::class,
            fn (ExampleClassChangeNotification $mail): bool => $mail->action === 'updated'
                && $mail->exampleClass['name'] === 'Updated Example'
                && $mail->hasTo('admin@example.com'),
        );
        Mail::assertSent(
            ExampleClassChangeNotification::class,
            fn (ExampleClassChangeNotification $mail): bool => $mail->action === 'deleted'
                && $mail->exampleClass['name'] === 'Updated Example'
                && $mail->hasTo('admin@example.com'),
        );
    }

    public function testNameMustBeAtMostFiftyAlphanumericOrWhitespaceCharacters(): void
    {
        foreach (
            [
            'Not-valid',
            str_repeat('a', 51),
            ] as $name
        ) {
            $this->postJson('/api/example-classes', ['name' => $name])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('name');
        }

        $this->postJson('/api/example-classes', [
            'name' => str_repeat('a', 50),
        ])->assertCreated();
    }

    public function testMissingExampleClassReturnsJsonNotFound(): void
    {
        $this->get('/api/example-classes/999')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json');
    }

    public function testExampleClassRequestsAreLogged(): void
    {
        $this->assertSame(
            base_path('.tmp/requests.log'),
            config('logging.channels.requests.path'),
        );

        $logPath = base_path('.tmp/test-requests-' . uniqid('', true) . '.log');
        config(['logging.channels.requests.path' => $logPath]);
        Log::forgetChannel('requests');

        try {
            $this->getJson('/api/example-classes')
                ->assertOk();

            $this->assertFileExists($logPath);
            $contents = file_get_contents($logPath);
            $this->assertNotFalse($contents);
            $this->assertStringContainsString('API request', $contents);
            $this->assertStringContainsString('GET', $contents);
            $this->assertStringContainsString('api/example-classes', $contents);
        } finally {
            if (file_exists($logPath)) {
                unlink($logPath);
            }
        }
    }
}
