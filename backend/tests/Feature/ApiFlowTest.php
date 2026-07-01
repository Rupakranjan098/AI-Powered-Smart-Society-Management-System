<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Complaint;

class ApiFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }
    public function test_auth_login()
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'resident1@society.com',
            'password' => 'password'
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'data' => ['user', 'token']]);
    }

    public function test_complaint_creation()
    {
        $user = User::where('email', 'resident1@society.com')->first();
        $this->actingAs($user);

        $response = $this->postJson('/api/complaints', [
            'category' => 'electrical',
            'priority' => 'high',
            'description' => 'Power outage in living room'
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.category', 'electrical');
    }

    public function test_complaint_assignment_by_admin()
    {
        $admin = User::where('email', 'admin@society.com')->first();
        $worker = User::where('email', 'plumber@society.com')->first();
        $complaint = Complaint::first();
        
        $this->actingAs($admin);

        $response = $this->postJson("/api/admin/complaints/{$complaint->id}/assign", [
            'worker_id' => $worker->id
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('data.assigned_worker_id', $worker->id)
                 ->assertJsonPath('data.status', 'assigned');
    }

    public function test_visitor_approval_flow()
    {
        $guard = User::where('email', 'security1@society.com')->first();
        $resident = User::where('email', 'resident1@society.com')->first();
        $flat = $resident->flat;
        
        $this->actingAs($guard);
        
        $logResp = $this->postJson('/api/security/visitors', [
            'flat_id' => $flat->id,
            'visitor_name' => 'Pizza Guy',
            'type' => 'delivery'
        ]);
        
        $logResp->assertStatus(201);
        $visitorId = $logResp->json('data.id');

        $this->actingAs($resident);
        $approveResp = $this->postJson("/api/visitors/{$visitorId}/approve");
        $approveResp->assertStatus(200)
                    ->assertJsonPath('data.status', 'approved');
    }

    public function test_worker_status_transition_validation()
    {
        $admin = User::where('email', 'admin@society.com')->first();
        $worker = User::where('email', 'electrician@society.com')->first();
        $complaint = Complaint::first();

        $this->actingAs($admin);
        $this->postJson("/api/admin/complaints/{$complaint->id}/assign", ['worker_id' => $worker->id]);

        $this->actingAs($worker);

        $response = $this->postJson("/api/worker/tasks/{$complaint->id}/status", [
            'status' => 'completed'
        ]);
        $response->assertStatus(400)
                 ->assertJsonPath('message', 'Invalid status transition');
                 
        $response2 = $this->postJson("/api/worker/tasks/{$complaint->id}/status", [
            'status' => 'accepted'
        ]);
        $response2->assertStatus(200);
    }
}
