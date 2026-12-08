<?php

namespace App\Http\Controllers\Panel\Print;

use App\Http\Controllers\Controller;
use App\Models\PrintOrder;
use App\Models\PrintOrderItem;
use App\Services\Portal\PortalNotifier;
use App\Services\Print\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pedidos de impresión: tablero por estados, formulario con líneas y
 * cambios rápidos de estado y cobro.
 */
class OrderController extends Controller
{
    use PrintData;

    public function __construct(private readonly OrderService $orders, private readonly PortalNotifier $notifier) {}

    public function index(Request $request): Response
    {
        $orders = PrintOrder::query()
            ->with('client:id,name')
            ->withCount('items')
            ->when(! $request->boolean('all'), fn ($q) => $q->where(fn ($q) => $q
                ->whereNotIn('status', ['delivered', 'cancelled'])
                ->orWhere('billing_status', 'pending')
                ->orWhere('updated_at', '>=', now()->subDays(30))))
            ->orderBy('due_on')
            ->latest('ordered_at')
            ->get()
            ->map(fn (PrintOrder $o) => $this->card($o));

        return Inertia::render('Panel/Print/Orders', [
            'orders' => $orders,
            'statuses' => PrintOrder::STATUSES,
            'billing_statuses' => PrintOrder::BILLING_STATUSES,
            'showing_all' => $request->boolean('all'),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Panel/Print/OrderForm', [
            ...$this->catalogs(),
            'order' => null,
            'statuses' => PrintOrder::STATUSES,
            'billing_statuses' => PrintOrder::BILLING_STATUSES,
            'channels' => PrintOrder::CHANNELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $items] = $this->validated($request);
        $order = $this->orders->save(new PrintOrder, $data, $items);

        return to_route('panel.print.orders.edit', $order)->with('success', "Pedido {$order->number} creado.");
    }

    public function edit(PrintOrder $order): Response
    {
        $order->load('items', 'clientUser:id,name,email');

        return Inertia::render('Panel/Print/OrderForm', [
            ...$this->catalogs(),
            'order' => [
                ...$order->only(['id', 'number', 'title', 'channel', 'status', 'billing_status', 'payment_method', 'notes', 'client_brief', 'reference_url']),
                'portal' => [
                    'requested_by' => $order->clientUser?->only(['name', 'email']),
                    'quote_sent_at' => $order->quote_sent_at?->toIso8601String(),
                    'quote_answered_at' => $order->quote_answered_at?->toIso8601String(),
                    'can_send_quote' => $order->status === 'quote' && $order->client_id !== null && $order->quote_answered_at === null,
                ],
                'client_id' => $order->client_id ? (string) $order->client_id : '',
                'ordered_at' => $order->ordered_at->toDateString(),
                'due_on' => $order->due_on?->toDateString() ?? '',
                'shipping_amount' => (float) $order->shipping_amount,
                'total' => (float) $order->total,
                'estimated_cost' => (float) $order->estimated_cost,
                'items' => $order->items->map(fn (PrintOrderItem $i) => [
                    'description' => $i->description,
                    'quantity' => (float) $i->quantity,
                    'unit_price' => (float) $i->unit_price,
                    'tax_rate' => (float) $i->tax_rate,
                    'printer_id' => $i->printer_id ? (string) $i->printer_id : '',
                    'material_id' => $i->material_id ? (string) $i->material_id : '',
                    'print_project_id' => $i->print_project_id ? (string) $i->print_project_id : '',
                    'print_minutes' => $i->print_minutes ?? 0,
                    'grams_used' => $i->grams_used ?? 0,
                    'consumables_cost' => (float) $i->consumables_cost,
                ]),
            ],
            'statuses' => PrintOrder::STATUSES,
            'billing_statuses' => PrintOrder::BILLING_STATUSES,
            'channels' => PrintOrder::CHANNELS,
        ]);
    }

    public function update(Request $request, PrintOrder $order): RedirectResponse
    {
        [$data, $items] = $this->validated($request);
        $this->orders->save($order, $data, $items);

        return back()->with('success', 'Pedido guardado.');
    }

    /**
     * Cambios rápidos desde el tablero (estado de producción o de cobro).
     */
    public function patch(Request $request, PrintOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(array_keys(PrintOrder::STATUSES))],
            'billing_status' => ['sometimes', Rule::in(array_keys(PrintOrder::BILLING_STATUSES))],
        ]);

        if (isset($data['status'])) {
            $this->orders->setStatus($order, $data['status']);
        }

        if (isset($data['billing_status'])) {
            $this->orders->setBillingStatus($order, $data['billing_status']);
        }

        return back();
    }

    /**
     * Enviar (o reenviar) el presupuesto al cliente para que lo acepte en el portal.
     */
    public function sendQuote(PrintOrder $order): RedirectResponse
    {
        if ($order->status !== 'quote' || ! $order->client_id || $order->quote_answered_at) {
            return back()->with('error', 'Solo se puede enviar un presupuesto pendiente de un cliente.');
        }

        if ((float) $order->total <= 0) {
            return back()->with('error', 'Pon las piezas y el precio antes de enviar el presupuesto.');
        }

        $order->forceFill(['quote_sent_at' => now()])->save();
        $this->notifier->quoteSent($order);

        return back()->with('success', 'Presupuesto enviado. El cliente lo verá en su área.');
    }

    public function destroy(PrintOrder $order): RedirectResponse
    {
        $order->delete();

        return to_route('panel.print.orders.index')->with('success', "Pedido {$order->number} borrado.");
    }

    /** @return array{0: array<string, mixed>, 1: list<array<string, mixed>>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'channel' => ['required', Rule::in(array_keys(PrintOrder::CHANNELS))],
            'status' => ['required', Rule::in(array_keys(PrintOrder::STATUSES))],
            'billing_status' => ['required', Rule::in(array_keys(PrintOrder::BILLING_STATUSES))],
            'payment_method' => ['nullable', 'string', 'max:20'],
            'ordered_at' => ['required', 'date'],
            'due_on' => ['nullable', 'date'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'in:0,4,10,21'],
            'items.*.printer_id' => ['nullable', 'exists:printers,id'],
            'items.*.material_id' => ['nullable', 'exists:materials,id'],
            'items.*.print_project_id' => ['nullable', 'exists:print_projects,id'],
            'items.*.print_minutes' => ['nullable', 'integer', 'min:0'],
            'items.*.grams_used' => ['nullable', 'integer', 'min:0'],
            'items.*.consumables_cost' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'title' => 'descripción', 'items' => 'piezas', 'items.*.description' => 'nombre de la pieza',
            'items.*.unit_price' => 'precio', 'items.*.quantity' => 'cantidad', 'ordered_at' => 'fecha',
        ]);

        $items = $data['items'];
        unset($data['items']);
        $data['shipping_amount'] ??= 0;

        if ($data['billing_status'] === 'paid') {
            $data['paid_at'] = now()->toDateString();
        }

        return [$data, $items];
    }

    /** @return array<string, mixed> */
    private function card(PrintOrder $o): array
    {
        return [
            'id' => $o->id,
            'number' => $o->number,
            'title' => $o->title,
            'client' => $o->client?->name,
            'status' => $o->status,
            'billing_status' => $o->billing_status,
            'total' => (float) $o->total,
            'estimated_cost' => (float) $o->estimated_cost,
            'due_on' => $o->due_on?->toDateString(),
            'is_late' => $o->due_on && $o->due_on->isPast() && ! in_array($o->status, ['delivered', 'cancelled'], true),
            'items_count' => $o->items_count,
            'from_portal' => $o->channel === 'portal',
            'awaits_client' => $o->awaitsClientAnswer(),
        ];
    }
}
