<?php

namespace App\Http\Controllers\Portal;

use App\Models\PrintOrder;
use App\Models\PrintOrderItem;
use App\Services\Portal\PortalNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pedidos de impresión 3D del cliente. Un pedido nuevo entra como
 * «Presupuesto» en el panel; Rastler pone el precio y lo envía, y el
 * cliente lo acepta (pasa a «Pendiente») o lo rechaza (se cancela).
 */
class OrderController extends PortalController
{
    public function __construct(private readonly PortalNotifier $notifier) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Portal/Orders/Index', [
            'orders' => PrintOrder::where('client_id', $this->clientId($request))
                ->latest('ordered_at')->latest('id')->get()
                ->map(fn (PrintOrder $o) => self::summary($o)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Portal/Orders/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_brief' => ['required', 'string', 'max:5000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'reference_url' => ['nullable', 'url', 'max:500'],
            'due_on' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'title' => 'qué necesitas', 'client_brief' => 'descripción', 'quantity' => 'cantidad',
            'reference_url' => 'enlace al modelo', 'due_on' => 'fecha deseada',
        ]);

        $user = $this->user($request);

        $order = PrintOrder::create([
            'number' => PrintOrder::nextNumber(),
            'title' => $data['title'],
            'client_id' => $user->client_id,
            'client_user_id' => $user->id,
            'channel' => 'portal',
            'status' => 'quote',
            'billing_status' => 'pending',
            'ordered_at' => now()->toDateString(),
            'due_on' => $data['due_on'] ?? null,
            'client_brief' => "Cantidad: {$data['quantity']}\n\n{$data['client_brief']}",
            'reference_url' => $data['reference_url'] ?? null,
        ]);

        $this->notifier->newOrder($order);

        return to_route('portal.orders.show', ['order' => $order->uuid])->with('success', 'Pedido enviado. Te avisaremos cuando el presupuesto esté listo.');
    }

    public function show(Request $request, string $order): Response
    {
        $model = $this->find($request, $order)->load('items');
        $quoteVisible = $model->quote_sent_at !== null || $model->status !== 'quote';

        return Inertia::render('Portal/Orders/Show', [
            'order' => [
                ...self::summary($model),
                'client_brief' => $model->client_brief,
                'reference_url' => $model->reference_url,
                'delivered_at' => $model->delivered_at?->toDateString(),
                'quote_visible' => $quoteVisible,
                'can_answer' => $model->awaitsClientAnswer(),
                'items' => $quoteVisible ? $model->items->map(fn (PrintOrderItem $i) => [
                    'description' => $i->description,
                    'quantity' => (float) $i->quantity,
                    'unit_price' => (float) $i->unit_price,
                    'tax_rate' => (float) $i->tax_rate,
                    'line_total' => (float) $i->line_total,
                ]) : [],
                'subtotal' => $quoteVisible ? (float) $model->subtotal : null,
                'tax_total' => $quoteVisible ? (float) $model->tax_total : null,
                'shipping_amount' => $quoteVisible ? (float) $model->shipping_amount : null,
            ],
            'steps' => array_slice(PrintOrder::STATUSES, 0, 5, true),
        ]);
    }

    public function accept(Request $request, string $order): RedirectResponse
    {
        return $this->answer($request, $order, true);
    }

    public function reject(Request $request, string $order): RedirectResponse
    {
        return $this->answer($request, $order, false);
    }

    private function answer(Request $request, string $uuid, bool $accepted): RedirectResponse
    {
        $order = $this->find($request, $uuid);

        if (! $order->awaitsClientAnswer()) {
            return back()->with('error', 'Este presupuesto ya no se puede responder.');
        }

        $order->forceFill([
            'status' => $accepted ? 'confirmed' : 'cancelled',
            'quote_answered_at' => now(),
        ])->save();

        $this->notifier->quoteAnswered($order, $accepted);

        return back()->with('success', $accepted ? 'Presupuesto aceptado. Nos ponemos con ello.' : 'Presupuesto rechazado.');
    }

    private function find(Request $request, string $uuid): PrintOrder
    {
        return PrintOrder::where('client_id', $this->clientId($request))->where('uuid', $uuid)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public static function summary(PrintOrder $o): array
    {
        $priced = $o->quote_sent_at !== null || $o->status !== 'quote';

        return [
            'uuid' => $o->uuid,
            'number' => $o->number,
            'title' => $o->title,
            'status' => $o->status,
            'status_label' => match (true) {
                $o->status === 'quote' && $o->quote_sent_at === null => 'Preparando presupuesto',
                $o->awaitsClientAnswer() => 'Presupuesto por aceptar',
                default => PrintOrder::STATUSES[$o->status] ?? $o->status,
            },
            'awaits_answer' => $o->awaitsClientAnswer(),
            'is_paid' => $o->billing_status === 'paid',
            'total' => $priced ? (float) $o->total : null,
            'ordered_at' => $o->ordered_at?->toDateString(),
            'due_on' => $o->due_on?->toDateString(),
        ];
    }
}
