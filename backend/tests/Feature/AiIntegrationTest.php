<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use App\Models\User;

class AiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_ai_parses_complaint_correctly()
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'category' => 'plumbing',
                                        'priority' => 'high',
                                        'suggested_worker_type' => 'plumber',
                                        'cleaned_description' => 'Water leakage in bathroom.',
                                        'confidence' => 0.95
                                    ])
                                ]
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $user = User::role('resident')->first();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/ai/parse-complaint', [
                'transcript' => 'There is water leakage in my bathroom'
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.category', 'plumbing')
            ->assertJsonPath('data.priority', 'high');
    }

    public function test_ai_parses_visitor_correctly()
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'platform' => 'blinkit',
                                        'flat_number' => 'B-402',
                                        'visitor_name' => null
                                    ])
                                ]
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $user = User::role('security')->first();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/ai/parse-visitor', [
                'transcript' => 'Blinkit delivery for Flat B-402'
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.platform', 'blinkit')
            ->assertJsonPath('data.flat_number', 'B-402');
    }
}
