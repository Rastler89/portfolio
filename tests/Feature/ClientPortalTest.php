<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\ClientUser;
use App\Models\DevProject;
use App\Models\DevTask;
use App\Models\PrintOrder;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->create();
        $this->client = Client::create(['name' => 'Panadería Laura', 'email' => 'laura@example.com']);
    }

    private function portalUser(?Client $client = null): ClientUser
    {
        return ($client ?? $this->client)->portalUsers()->create(['name' => 'Laura', 'email' => 'laura'.uniqid().'@example.com', 'password' => 'secreto-largo-1']);
    }

    public function test_invitation_lets_the_client_choose_a_password_once(): void
    {
        $this->actingAs($this->admin, 'web')
            ->post("/panel/clients/{$this->client->id}/portal", ['name' => 'Laura', 'email' => 'laura@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('invite_link');

        $user = ClientUser::firstOrFail();
        $this->assertNull($user->password);
        Notification::assertSentTo($user, PortalNotification::class);

        $link = session('invite_link')['url'];
        $this->post('/panel/logout');

        $this->get($link)->assertOk()->assertInertia(fn (Assert $p) => $p->component('Portal/Auth/SetPassword')->where('is_new', true));
        $this->post($link, ['password' => 'una-clave-larga', 'password_confirmation' => 'una-clave-larga'])
            ->assertRedirect('/clientes');

        $this->assertAuthenticatedAs($user->fresh(), 'client');
        $this->assertGuest('web');

        // El enlace deja de valer en cuanto se ha usado.
        $this->post('/clientes/logout');
        $this->get($link)->assertRedirect('/clientes/login');
    }

    public function test_login_and_panel_separation(): void
    {
        $user = $this->portalUser();

        $this->post('/clientes/login', ['email' => $user->email, 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post('/clientes/login', ['email' => $user->email, 'password' => 'secreto-largo-1'])->assertRedirect('/clientes');

        $this->get('/clientes')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Portal/Dashboard')->where('portal.client', 'Panadería Laura'));
        $this->get('/panel')->assertRedirect('/panel/login');
    }

    public function test_guests_go_to_portal_login_and_blocked_users_cannot_enter(): void
    {
        $this->get('/clientes/pedidos')->assertRedirect('/clientes/login');

        $user = $this->portalUser();
        $user->update(['is_active' => false]);

        $this->post('/clientes/login', ['email' => $user->email, 'password' => 'secreto-largo-1'])->assertSessionHasErrors('email');
        $this->assertGuest('client');
    }

    public function test_order_flow_from_request_to_accepted_quote(): void
    {
        $user = $this->portalUser();

        $this->actingAs($user, 'client')->post('/clientes/pedidos', [
            'title' => '20 llaveros', 'client_brief' => 'Con el logo, en azul', 'quantity' => 20,
            'reference_url' => 'https://www.printables.com/model/1',
        ])->assertSessionHasNoErrors();

        $order = PrintOrder::firstOrFail();
        $this->assertSame(['quote', 'portal', $this->client->id, $user->id], [$order->status, $order->channel, $order->client_id, $order->client_user_id]);
        Notification::assertSentTo($this->admin, PortalNotification::class);

        // Sin presupuesto enviado no se ve el precio ni se puede aceptar.
        $this->get("/clientes/pedidos/{$order->uuid}")->assertInertia(fn (Assert $p) => $p
            ->where('order.quote_visible', false)->where('order.can_answer', false)->where('order.status_label', 'Preparando presupuesto'));
        $this->post("/clientes/pedidos/{$order->uuid}/aceptar")->assertSessionHas('error');

        // Rastler pone precio y lo envía.
        $this->actingAs($this->admin, 'web')->put("/panel/print/orders/{$order->id}", [
            'title' => '20 llaveros', 'client_id' => $this->client->id, 'channel' => 'portal', 'status' => 'quote',
            'billing_status' => 'pending', 'ordered_at' => now()->toDateString(),
            'items' => [['description' => 'Llavero', 'quantity' => 20, 'unit_price' => 2, 'tax_rate' => 21]],
        ])->assertSessionHasNoErrors();
        $this->post("/panel/print/orders/{$order->id}/send-quote")->assertSessionHas('success');
        Notification::assertSentTo($user, PortalNotification::class);

        $this->actingAs($user, 'client')->get("/clientes/pedidos/{$order->uuid}")->assertInertia(fn (Assert $p) => $p
            ->where('order.can_answer', true)->where('order.total', 48.4)->has('order.items', 1));

        $this->post("/clientes/pedidos/{$order->uuid}/aceptar")->assertSessionHas('success');
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->quote_answered_at);
    }

    public function test_clients_only_see_their_own_data(): void
    {
        $other = Client::create(['name' => 'Otro']);
        $foreignOrder = PrintOrder::create(['number' => 'PED-X', 'title' => 'Ajeno', 'client_id' => $other->id, 'ordered_at' => now()]);
        $foreignRequest = ClientRequest::create(['client_id' => $other->id, 'title' => 'Ajena', 'description' => 'x']);
        $foreignProject = DevProject::create(['code' => 'WEB-9', 'name' => 'Ajeno', 'slug' => 'ajeno', 'client_id' => $other->id, 'status' => 'in_progress']);

        $this->actingAs($this->portalUser(), 'client');

        $this->get("/clientes/pedidos/{$foreignOrder->uuid}")->assertNotFound();
        $this->get("/clientes/solicitudes/{$foreignRequest->uuid}")->assertNotFound();
        $this->post("/clientes/solicitudes/{$foreignRequest->uuid}/mensajes", ['body' => 'hola'])->assertNotFound();
        $this->get('/clientes/pedidos')->assertInertia(fn (Assert $p) => $p->has('orders', 0));
        $this->get('/clientes/proyectos')->assertInertia(fn (Assert $p) => $p->has('projects', 0));

        // Tampoco puede colgar una solicitud de un proyecto de otro cliente.
        $this->post('/clientes/solicitudes', ['title' => 'x', 'description' => 'y', 'priority' => 'medium', 'dev_project_id' => $foreignProject->id])
            ->assertSessionHasErrors('dev_project_id');
    }

    public function test_request_is_split_into_tasks_and_completes_with_them(): void
    {
        $user = $this->portalUser();
        $project = DevProject::create(['code' => 'WEB-0001', 'name' => 'Web panadería', 'slug' => 'web-panaderia', 'client_id' => $this->client->id, 'status' => 'in_progress']);

        $this->actingAs($user, 'client')->post('/clientes/solicitudes', [
            'title' => 'Reservas online', 'description' => 'Quiero que la gente reserve tartas.', 'priority' => 'high', 'dev_project_id' => $project->id,
        ])->assertSessionHasNoErrors();

        $request = ClientRequest::firstOrFail();
        $this->assertSame(['new', 'SOL-'.now()->year.'-0001'], [$request->status, $request->number]);

        $this->actingAs($this->admin, 'web')->get('/panel/requests')->assertOk()->assertInertia(fn (Assert $p) => $p->has('requests', 1));
        $this->post("/panel/requests/{$request->id}/comments", ['body' => '¿Con pago por adelantado?'])->assertSessionHasNoErrors();
        $this->assertSame('reviewing', $request->fresh()->status);

        foreach (['Formulario de reserva', 'Aviso por email'] as $title) {
            $this->post("/panel/requests/{$request->id}/tasks", [
                'dev_project_id' => $project->id, 'title' => $title, 'type' => 'feature', 'priority' => 'high', 'is_client_visible' => true,
            ])->assertSessionHasNoErrors();
        }
        $this->post("/panel/requests/{$request->id}/tasks", [
            'dev_project_id' => $project->id, 'title' => 'Refactor interno', 'type' => 'chore', 'priority' => 'low', 'is_client_visible' => false,
        ])->assertSessionHasNoErrors();

        $this->assertSame('accepted', $request->fresh()->status);
        $this->get('/panel/dev/tasks')->assertInertia(fn (Assert $p) => $p->where('tasks.0.request_number', $request->number));

        // El cliente ve las tareas visibles, sin horas ni la interna.
        $this->actingAs($user, 'client')->get("/clientes/solicitudes/{$request->uuid}")->assertInertia(fn (Assert $p) => $p
            ->has('request.tasks', 2)->where('request.status_label', 'En curso')->has('request.comments', 1));
        $this->get('/clientes/proyectos')->assertInertia(fn (Assert $p) => $p
            ->has('projects.0.tasks', 2)->missing('projects.0.tasks.0.estimate_minutes')->where('projects.0.progress.total', 2));

        // Al terminar todas las tareas, la solicitud se completa sola.
        $this->actingAs($this->admin, 'web');
        foreach (DevTask::all() as $task) {
            $this->patch("/panel/dev/tasks/{$task->id}/move", ['status' => 'done', 'order' => [$task->id]])->assertSessionHasNoErrors();
        }
        $this->assertSame('done', $request->fresh()->status);

        // Si se reabre una, vuelve a estar en curso.
        $this->patch('/panel/dev/tasks/'.DevTask::first()->id.'/move', ['status' => 'in_progress', 'order' => [DevTask::first()->id]]);
        $this->assertSame('accepted', $request->fresh()->status);
    }

    public function test_forgot_password_sends_a_link_without_revealing_emails(): void
    {
        $user = $this->portalUser();

        $this->post('/clientes/recuperar', ['email' => 'nadie@example.com'])->assertRedirect('/clientes/login')->assertSessionHas('status');
        Notification::assertNothingSent();

        $this->post('/clientes/recuperar', ['email' => $user->email])->assertRedirect('/clientes/login');
        Notification::assertSentTo($user, PortalNotification::class);
    }

    public function test_panel_manages_portal_access(): void
    {
        $user = $this->portalUser();
        $this->actingAs($this->admin, 'web');

        $this->get("/panel/clients/{$this->client->id}/portal")->assertOk()->assertInertia(fn (Assert $p) => $p->has('users', 1));
        $this->get('/panel/clients')->assertInertia(fn (Assert $p) => $p->where('rows.0.portal.label', '1 con acceso'));

        $this->patch("/panel/clients/{$this->client->id}/portal/{$user->id}/toggle");
        $this->assertFalse($user->fresh()->is_active);

        $other = Client::create(['name' => 'Otro']);
        $this->delete("/panel/clients/{$other->id}/portal/{$user->id}")->assertNotFound();

        $this->post("/panel/clients/{$other->id}/portal", ['name' => 'X', 'email' => $user->email])->assertSessionHasErrors('email');
    }
}
