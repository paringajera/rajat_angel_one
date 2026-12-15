<?php

namespace Tests\Feature;

use Tests\TestCase;

class StaticUserApiTest extends TestCase
{
    public function test_returns_static_user_details_without_token_via_post(): void
    {
        $response = $this->postJson('/api/user-details', [
            'mobile_number' => '9876543210',
        ]);

        $response->assertStatus(200)
            ->assertExactJson([
                'name' => 'Parin Gajera',
                'number' => '1800221945',
            ]);
    }

    public function test_returns_static_user_details_without_token_via_get(): void
    {
        $response = $this->get('/api/user-details?mobile_number=9876543210');

        $response->assertStatus(200)
            ->assertExactJson([
                'name' => 'Parin Gajera',
                'number' => '8511355303',
            ]);
    }

    public function test_requires_mobile_number(): void
    {
        $response = $this->post('/api/user-details', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['mobile_number']]);
    }
}
