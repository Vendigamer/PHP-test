<?php

namespace Tests\Feature;

use App\Http\Controllers\TaskController;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_index_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'index'),
            'TaskController::index should exist for listing tasks.'
        );
    }

    public function test_tasks_index_returns_ok_and_json_structure(): void
    {
        Task::factory()->count(2)->create();

        $response = $this->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['id', 'title', 'description', 'created_at', 'updated_at'],
                ],
            ]);
    }

    public function test_tasks_index_returns_all_tasks_from_database(): void
    {
        $tasks = Task::factory()->count(3)->create();

        $response = $this->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertJsonCount($tasks->count(), 'data')
            ->assertJsonFragment([
                'id' => $tasks->first()->id,
                'title' => $tasks->first()->title,
                'description' => $tasks->first()->description,
            ]);
    }

    public function test_tasks_index_returns_empty_array_when_no_records_exist(): void
    {
        $response = $this->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_tasks_show_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'show'),
            'TaskController::show should exist for retrieving a single task.'
        );
    }

    public function test_tasks_show_returns_task_by_id(): void
    {
        $task = Task::factory()->create();

        $response = $this->getJson('/api/tasks/' . $task->id);

        $response
            ->assertOk()
            ->assertJsonFragment([
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
            ]);
    }

    public function test_tasks_show_returns_correct_task_when_multiple_exist(): void
    {
        Task::factory()->create();
        $target = Task::factory()->create();

        $response = $this->getJson('/api/tasks/' . $target->id);

        $response
            ->assertOk()
            ->assertJsonFragment([
                'id' => $target->id,
                'title' => $target->title,
            ])
            ->assertJsonMissing(['id' => $target->id + 1]);
    }

    public function test_tasks_show_returns_json_structure(): void
    {
        $task = Task::factory()->create();

        $response = $this->getJson('/api/tasks/' . $task->id);

        $response->assertOk()->assertJsonStructure([
            'data' => ['id', 'title', 'description', 'created_at', 'updated_at'],
        ]);
    }

    public function test_tasks_show_returns_404_when_task_not_found(): void
    {
        $response = $this->getJson('/api/tasks/999999');

        $response
            ->assertNotFound()
            ->assertJson(['message' => 'Not found!']);
    }
}
