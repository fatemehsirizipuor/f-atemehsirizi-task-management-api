<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_create_task(): void
    {
        $response = $this->postJson('/api/v1/register', ['name'=>'Sara','email'=>'sara@example.com','password'=>'password123','password_confirmation'=>'password123']);
        $response->assertCreated()->assertJsonPath('message','Registration successful.');
        $token = $response->json('data.token');
        $this->withToken($token)->postJson('/api/v1/tasks', ['title'=>'Prepare assignment','status'=>'pending'])->assertCreated()->assertJsonPath('data.title','Prepare assignment');
    }

    public function test_user_cannot_access_an_unrelated_task(): void
    {
        $owner = User::create(['name'=>'Owner','email'=>'owner@example.com','password'=>'password123']);
        $outsider = User::create(['name'=>'Other','email'=>'other@example.com','password'=>'password123']);
        $task = Task::create(['title'=>'Private task','created_by'=>$owner->id]);
        $this->actingAs($outsider)->getJson('/api/v1/tasks/'.$task->id)->assertForbidden();
    }

    public function test_user_can_filter_tasks_by_status(): void
    {
        $user = User::create(['name'=>'Test','email'=>'test@example.com','password'=>'password123']);
        Task::create(['title'=>'Open','status'=>'pending','created_by'=>$user->id]);
        Task::create(['title'=>'Done','status'=>'completed','created_by'=>$user->id]);
        $this->actingAs($user)->getJson('/api/v1/tasks?status=completed')->assertOk()->assertJsonPath('data.0.title','Done');
    }
}
