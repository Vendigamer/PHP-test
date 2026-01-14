<?php

namespace Tests\Feature;

use App\Http\Controllers\TaskController;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskEndpointsTest extends TestCase
{
    use RefreshDatabase;

    // ==================== GET /api/tasks ====================
    // Ellenőrzi, hogy létezik-e az index metódus
    public function test_tasks_index_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'index'),
            'TaskController::index should exist for listing tasks.'
        );
    }

    // Ellenőrzi az OK státuszt és JSON struktúrát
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

    // Ellenőrzi, hogy minden task visszajön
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

    // Ellenőrzi az üres tömb visszaadását
    public function test_tasks_index_returns_empty_array_when_no_records_exist(): void
    {
        $response = $this->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    // Ellenőrzi, hogy a visszaadott adatok típusai helyesek
    public function test_tasks_index_returns_tasks_with_correct_data_types(): void
    {
        Task::factory()->create();

        $response = $this->getJson('/api/tasks');

        $response->assertOk();
        $data = $response->json('data.0');
        $this->assertIsInt($data['id']);
        $this->assertIsString($data['title']);
    }

    // ==================== POST /api/tasks ====================
    // Ellenőrzi, hogy létezik-e a store metódus
    public function test_tasks_store_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'store'),
            'TaskController::store should exist for creating tasks.'
        );
    }

    // Ellenőrzi, hogy sikeresen létrehozható egy task
    public function test_tasks_store_creates_task_successfully(): void
    {
        $taskData = [
            'title' => 'Test Task',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response
            ->assertStatus(201)
            ->assertJsonFragment([
                'title' => 'Test Task',
                'description' => 'Test Description'
            ]);

        $this->assertDatabaseHas('tasks', $taskData);
    }

    // Ellenőrzi a JSON struktúrát POST után
    public function test_tasks_store_returns_correct_json_structure(): void
    {
        $taskData = [
            'title' => 'Test Task',
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response
            ->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id', 'title', 'description', 'created_at', 'updated_at']
            ]);
    }

    // Ellenőrzi, hogy title nélkül nem lehet létrehozni taskot
    public function test_tasks_store_fails_without_title(): void
    {
        $taskData = [
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    // Ellenőrzi, hogy túl hosszú title esetén hibát kapunk
    public function test_tasks_store_fails_with_title_exceeding_max_length(): void
    {
        $taskData = [
            'title' => str_repeat('a', 256),
            'description' => 'Test Description'
        ];

        $response = $this->postJson('/api/tasks', $taskData);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    // ==================== GET /api/tasks/{id} ====================
    // Ellenőrzi, hogy létezik-e a show metódus
    public function test_tasks_show_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'show'),
            'TaskController::show should exist for retrieving a single task.'
        );
    }

    // Ellenőrzi, hogy a helyes task jön vissza ID alapján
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

    // Ellenőrzi, hogy a helyes task jön vissza, ha több is létezik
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

    // Ellenőrzi a JSON struktúrát a show metódusnál
    public function test_tasks_show_returns_json_structure(): void
    {
        $task = Task::factory()->create();

        $response = $this->getJson('/api/tasks/' . $task->id);

        $response->assertOk()->assertJsonStructure([
            'data' => ['id', 'title', 'description', 'created_at', 'updated_at'],
        ]);
    }

    // Ellenőrzi a 404 választ, ha nem található a task
    public function test_tasks_show_returns_404_when_task_not_found(): void
    {
        $response = $this->getJson('/api/tasks/999999');

        $response
            ->assertNotFound()
            ->assertJson(['message' => 'Not found!']);
    }

    // ==================== DELETE /api/tasks/{id} ====================
    // Ellenőrzi, hogy létezik-e a destroy metódus
    public function test_tasks_destroy_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'destroy'),
            'TaskController::destroy should exist for deleting tasks.'
        );
    }

    // Ellenőrzi, hogy sikeresen törölhető egy task
    public function test_tasks_destroy_deletes_task_successfully(): void
    {
        $task = Task::factory()->create();

        $response = $this->deleteJson('/api/tasks/' . $task->id);

        $response->assertNoContent();
    }

    // Ellenőrzi, hogy a task eltűnik az adatbázisból törlés után
    public function test_tasks_destroy_removes_task_from_database(): void
    {
        $task = Task::factory()->create();

        $this->deleteJson('/api/tasks/' . $task->id);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    // Ellenőrzi, hogy csak a megadott task törlődik
    public function test_tasks_destroy_only_deletes_specified_task(): void
    {
        $task1 = Task::factory()->create();
        $task2 = Task::factory()->create();

        $this->deleteJson('/api/tasks/' . $task1->id);

        $this->assertDatabaseMissing('tasks', ['id' => $task1->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task2->id]);
    }

    // Ellenőrzi a 404 választ, ha nem található a task
    public function test_tasks_destroy_returns_404_when_task_not_found(): void
    {
        $response = $this->deleteJson('/api/tasks/999999');

        $response
            ->assertNotFound()
            ->assertJson(['message' => 'Not found!']);
    }

    // ==================== PATCH /api/tasks/{id} ====================
    // Ellenőrzi, hogy létezik-e az update metódus
    public function test_tasks_update_controller_method_exists(): void
    {
        $this->assertTrue(
            method_exists(TaskController::class, 'update'),
            'TaskController::update should exist for updating tasks.'
        );
    }

    // Ellenőrzi, hogy sikeresen frissíthető egy task
    public function test_tasks_update_updates_task_successfully(): void
    {
        $task = Task::factory()->create();
        $updateData = [
            'title' => 'Updated Title',
            'description' => 'Updated Description'
        ];

        $response = $this->patchJson('/api/tasks/' . $task->id, $updateData);

        $response
            ->assertOk()
            ->assertJsonFragment([
                'title' => 'Updated Title',
                'description' => 'Updated Description'
            ]);

        $this->assertDatabaseHas('tasks', $updateData);
    }

    // Ellenőrzi a JSON struktúrát PATCH után
    public function test_tasks_update_returns_correct_json_structure(): void
    {
        $task = Task::factory()->create();
        $updateData = [
            'title' => 'Updated Title'
        ];

        $response = $this->patchJson('/api/tasks/' . $task->id, $updateData);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['id', 'title', 'description', 'created_at', 'updated_at']
            ]);
    }

    // Ellenőrzi, hogy túl hosszú title esetén hibát kapunk
    public function test_tasks_update_fails_with_title_exceeding_max_length(): void
    {
        $task = Task::factory()->create();
        $updateData = [
            'title' => str_repeat('a', 256)
        ];

        $response = $this->patchJson('/api/tasks/' . $task->id, $updateData);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    // Ellenőrzi a 404 választ, ha nem található a task
    public function test_tasks_update_returns_404_when_task_not_found(): void
    {
        $updateData = [
            'title' => 'Updated Title'
        ];

        $response = $this->patchJson('/api/tasks/999999', $updateData);

        $response
            ->assertNotFound()
            ->assertJson(['message' => 'Not found!']);
    }

    //--------------------------------------------------------------------------


}
