<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_requires_a_local_authenticated_session(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
