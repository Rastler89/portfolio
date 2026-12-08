<?php

namespace App\Http\Controllers\Portal\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use App\Services\Portal\PortalNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Elegir contraseña con un enlace firmado: lo usan tanto la invitación que
 * envías desde el panel como «He olvidado mi contraseña».
 */
class PasswordController extends Controller
{
    public function __construct(private readonly PortalNotifier $notifier) {}

    public function forgot(): Response
    {
        return Inertia::render('Portal/Auth/ForgotPassword');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $key = 'portal-forgot|'.$request->ip();

        if (! RateLimiter::tooManyAttempts($key, 5)) {
            RateLimiter::hit($key, 600);

            $user = ClientUser::where('email', $data['email'])->where('is_active', true)->first();

            if ($user) {
                $this->notifier->passwordReset($user, $user->passwordLink(1));
            }
        }

        // Mismo mensaje exista o no el email, para no revelar quién es cliente.
        return to_route('portal.login')->with('status', 'Si el email tiene acceso, te hemos enviado un enlace para elegir contraseña.');
    }

    public function edit(Request $request, ClientUser $clientUser): Response|RedirectResponse
    {
        if (! $this->linkIsValid($request, $clientUser)) {
            return to_route('portal.login')->with('status', 'El enlace ya no es válido. Pide uno nuevo con «He olvidado mi contraseña».');
        }

        return Inertia::render('Portal/Auth/SetPassword', [
            'name' => $clientUser->name,
            'email' => $clientUser->email,
            'is_new' => $clientUser->password === null,
            'action' => $request->fullUrl(),
        ]);
    }

    public function update(Request $request, ClientUser $clientUser): RedirectResponse
    {
        if (! $this->linkIsValid($request, $clientUser)) {
            return to_route('portal.login')->with('status', 'El enlace ya no es válido. Pide uno nuevo con «He olvidado mi contraseña».');
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)],
        ], [], ['password' => 'contraseña']);

        $clientUser->forceFill(['password' => $data['password'], 'last_login_at' => now()])->save();

        Auth::guard('client')->login($clientUser);
        $request->session()->regenerate();

        return to_route('portal.dashboard')->with('success', 'Contraseña guardada. ¡Bienvenido!');
    }

    private function linkIsValid(Request $request, ClientUser $clientUser): bool
    {
        return $request->hasValidSignature()
            && $clientUser->is_active
            && hash_equals($clientUser->passwordFingerprint(), (string) $request->query('v'));
    }
}
