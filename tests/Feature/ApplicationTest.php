<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    public function test_the_api_documentation_responds(): void
    {
        $response = $this->get('/api/docs');

        $response->assertStatus(200);
    }
}
