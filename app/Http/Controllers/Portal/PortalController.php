<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Base de los controladores del portal: todo se filtra por el cliente de la
 * persona que ha entrado. Lo que no es suyo responde 404.
 */
abstract class PortalController extends Controller
{
    protected function user(Request $request): ClientUser
    {
        /** @var ClientUser */
        return $request->user('client');
    }

    protected function clientId(Request $request): int
    {
        return $this->user($request)->client_id;
    }

    protected function ensureOwned(Request $request, Model $record): void
    {
        abort_unless((int) $record->getAttribute('client_id') === $this->clientId($request), 404);
    }
}
