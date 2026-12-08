<?php

namespace App\Services\Portal;

use App\Models\ClientRequest;
use App\Models\ClientUser;
use App\Models\PrintOrder;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Avisos por email del portal de clientes, en un solo sitio.
 */
final class PortalNotifier
{
    public function invitation(ClientUser $user, string $link): void
    {
        $user->notify(new PortalNotification(
            'Tu acceso al área de clientes de Rastler',
            [
                'Ya tienes acceso al área de clientes de Rastler. Desde ahí puedes hacer pedidos de impresión 3D, ver el estado de tus proyectos web y pedir trabajos nuevos.',
                'Pulsa el botón para elegir tu contraseña. El enlace caduca en 3 días.',
            ],
            'Elegir contraseña',
            $link,
        ));
    }

    public function passwordReset(ClientUser $user, string $link): void
    {
        $user->notify(new PortalNotification(
            'Cambia tu contraseña de Rastler',
            ['Has pedido cambiar la contraseña del área de clientes. Si no has sido tú, ignora este email.', 'El enlace caduca en 1 hora.'],
            'Elegir contraseña nueva',
            $link,
        ));
    }

    public function newOrder(PrintOrder $order): void
    {
        $this->staff(new PortalNotification(
            "Pedido nuevo del portal: {$order->number}",
            ["{$order->client?->name} ha pedido «{$order->title}».", 'Prepara el presupuesto y envíaselo desde el panel.'],
            'Abrir pedido',
            route('panel.print.orders.edit', $order),
        ));
    }

    public function quoteAnswered(PrintOrder $order, bool $accepted): void
    {
        $this->staff(new PortalNotification(
            ($accepted ? 'Presupuesto aceptado: ' : 'Presupuesto rechazado: ').$order->number,
            ["{$order->client?->name} ha ".($accepted ? 'aceptado' : 'rechazado')." el presupuesto de «{$order->title}»."],
            'Abrir pedido',
            route('panel.print.orders.edit', $order),
        ));
    }

    public function quoteSent(PrintOrder $order): void
    {
        $this->clientUsers($order->clientUser, $order->client_id, new PortalNotification(
            "Presupuesto listo: {$order->number}",
            ["Ya tienes el presupuesto de «{$order->title}». Puedes revisarlo y aceptarlo desde el área de clientes."],
            'Ver presupuesto',
            route('portal.orders.show', ['order' => $order->uuid]),
        ));
    }

    public function newRequest(ClientRequest $request): void
    {
        $this->staff(new PortalNotification(
            "Solicitud nueva: {$request->number}",
            ["{$request->client?->name} ha enviado «{$request->title}»."],
            'Revisar solicitud',
            route('panel.requests.show', $request),
        ));
    }

    public function clientComment(ClientRequest $request): void
    {
        $this->staff(new PortalNotification(
            "Mensaje nuevo en {$request->number}",
            ["{$request->client?->name} ha escrito en «{$request->title}»."],
            'Abrir solicitud',
            route('panel.requests.show', $request),
        ));
    }

    public function staffUpdate(ClientRequest $request, string $what): void
    {
        $this->clientUsers($request->author, $request->client_id, new PortalNotification(
            "Novedades en tu solicitud {$request->number}",
            ["{$what} en «{$request->title}»."],
            'Ver solicitud',
            route('portal.requests.show', ['uuid' => $request->uuid]),
        ));
    }

    private function staff(PortalNotification $notification): void
    {
        Notification::send(User::all(), $notification);
    }

    /**
     * Al autor si sigue activo; si no, a todas las personas activas del cliente.
     */
    private function clientUsers(?ClientUser $author, ?int $clientId, PortalNotification $notification): void
    {
        $recipients = $author?->is_active
            ? collect([$author])
            : ClientUser::where('client_id', $clientId)->where('is_active', true)->whereNotNull('password')->get();

        Notification::send($recipients, $notification);
    }
}
