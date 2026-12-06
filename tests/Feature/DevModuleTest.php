<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DevProject;
use App\Models\DevTask;
use App\Models\DevTimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DevModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function project(): DevProject
    {
        $this->post('/panel/dev/projects', [
            'name' => 'Web de Laura', 'client_id' => Client::create(['name' => 'Laura'])->id, 'status' => 'in_progress',
            'billing_type' => 'hourly', 'hourly_rate' => 35,
        ])->assertSessionHasNoErrors();

        return DevProject::firstOrFail();
    }

    public function test_create_project_with_code_and_slug(): void
    {
        $project = $this->project();

        $this->assertSame('WEB-0001', $project->code);
        $this->assertSame('web-de-laura', $project->slug);
        $this->get('/panel/dev/projects')->assertOk()->assertInertia(fn (Assert $p) => $p->has('rows', 1));
        $this->get('/panel/clients')->assertOk()->assertInertia(fn (Assert $p) => $p->where('rows.0.work', '1 webs'));
    }

    public function test_tasks_board_move_and_complete(): void
    {
        $project = $this->project();

        foreach (['Maquetar home', 'Formulario de contacto'] as $title) {
            $this->post('/panel/dev/tasks', ['dev_project_id' => $project->id, 'title' => $title, 'type' => 'feature', 'status' => 'todo', 'priority' => 'medium', 'is_billable' => true])
                ->assertSessionHasNoErrors();
        }

        [$a, $b] = DevTask::orderBy('id')->get();

        $this->patch("/panel/dev/tasks/{$b->id}/move", ['status' => 'done', 'order' => [$b->id]])->assertSessionHasNoErrors();
        $this->assertNotNull($b->fresh()->completed_at);

        $this->patch("/panel/dev/tasks/{$b->id}/move", ['status' => 'todo', 'order' => [$b->id, $a->id]]);
        $this->assertNull($b->fresh()->completed_at);
        $this->assertSame(1, $b->fresh()->sort_order);
        $this->assertSame(2, $a->fresh()->sort_order);

        $this->get("/panel/dev/tasks?project={$project->id}")->assertInertia(fn (Assert $p) => $p->component('Panel/Dev/Tasks')->has('tasks', 2));
    }

    public function test_timer_tracks_time_and_only_one_runs(): void
    {
        $project = $this->project();
        $a = DevTask::create(['dev_project_id' => $project->id, 'title' => 'A', 'status' => 'todo']);
        $b = DevTask::create(['dev_project_id' => $project->id, 'title' => 'B', 'status' => 'todo']);

        $this->travelTo(now()->setTime(10, 0));
        $this->post("/panel/dev/tasks/{$a->id}/timer");
        $this->assertSame('in_progress', $a->fresh()->status);

        $this->travelTo(now()->setTime(10, 45));
        $this->post("/panel/dev/tasks/{$b->id}/timer");

        $this->assertSame(45, DevTimeEntry::where('dev_task_id', $a->id)->value('minutes'));
        $this->assertSame(1, DevTimeEntry::whereNull('ended_at')->count());

        $this->travelTo(now()->setTime(11, 15));
        $this->post('/panel/dev/timer/stop');
        $this->assertSame(30, DevTimeEntry::where('dev_task_id', $b->id)->value('minutes'));

        $this->post("/panel/dev/tasks/{$a->id}/time", ['minutes' => 15]);
        $this->get('/panel/dev/tasks')->assertInertia(fn (Assert $p) => $p->where('tasks.0.minutes', 60)->where('running', null));
    }
}
