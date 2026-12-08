<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientUser;
use App\Services\Portal\PortalNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Quién de cada cliente puede entrar en el portal (/clientes). No hay
 * registro abierto: aquí das el acceso y se envía la invitación.
 */
class PortalAccessController extends Controller
{
    public function __construct(private readonly PortalNotifier $notifier) {}

    public function index(Client $client): Response
    {
        return Inertia::render('Panel/Clients/Portal', [
            'client' => $client->only(['id', 'name', 'email']),
            'users' => $client->portalUsers()->orderBy('name')->get()->map(fn (ClientUser $u) => [
                ...$u->only(['id', 'name', 'email', 'is_active']),
                'has_password' => $u->password !== null,
                'invited_at' => $u->invited_at?->toIso8601String(),
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ]),
            'invite_link' => session('invite_link'),
            'portal_url' => route('portal.login'),
        ]);
    }

    public function store(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_users', 'email')],
        ], ['email.unique' => 'Este email ya tiene acceso al portal (puede ser de otro cliente).'], ['name' => 'nombre']);

        $user = $client->portalUsers()->create($data);

        return $this->invite($user, "Acceso creado para {$user->name}. Le hemos enviado la invitación.");
    }

    public function resend(Client $client, ClientUser $user): RedirectResponse
    {
        abort_unless($user->client_id === $client->id, 404);

        return $this->invite($user, "Invitación reenviada a {$user->email}.");
    }

    public function toggle(Client $client, ClientUser $user): RedirectResponse
    {
        abort_unless($user->client_id === $client->id, 404);

        $user->forceFill(['is_active' => ! $user->is_active, 'remember_token' => null])->save();

        return back()->with('success', $user->is_active ? "{$user->name} puede volver a entrar." : "{$user->name} ya no puede entrar.");
    }

    public function destroy(Client $client, ClientUser $user): RedirectResponse
    {
        abort_unless($user->client_id === $client->id, 404);

        $user->delete();

        return back()->with('success', "Acceso de {$user->name} eliminado.");
    }

    private function invite(ClientUser $user, string $message): RedirectResponse
    {
        $user->forceFill(['invited_at' => now()])->save();
        $link = $user->passwordLink();

        $this->notifier->invitation($user, $link);

        // También se muestra en el panel, por si prefieres mandarlo tú.
        return back()->with('success', $message)->with('invite_link', ['name' => $user->name, 'url' => $link]);
    }
}
