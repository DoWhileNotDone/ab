<?php

namespace Tests\Integration;

use Tests\TestCase;

class ApiHealthTest extends TestCase
{
    public function testRootDoesNotServeALaravelWelcomePage(): void
    {
        $this->get('/')
            ->assertNotFound();
    }

    public function testApiHealthEndpointReturnsJson(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }
}
