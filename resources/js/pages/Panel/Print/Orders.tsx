import { formatDate, money } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ChevronLeft, ChevronRight, Plus } from 'lucide-react';

type OrderCard = {
    id: number;
    number: string;
    title: string;
    client: string | null;
    status: string;
    billing_status: string;
    total: number;
    estimated_cost: number;
    due_on: string | null;
    is_late: boolean;
    items_count: number;
    from_portal: boolean;
    awaits_client: boolean;
};

type Props = {
    orders: OrderCard[];
    statuses: Record<string, string>;
    billing_statuses: Record<string, string>;
    showing_all: boolean;
};

const columns = ['quote', 'confirmed', 'in_production', 'ready', 'delivered'];

const billingStyle: Record<string, string> = {
    pending: 'bg-amber-500/15 text-amber-300',
    paid: 'bg-emerald-500/15 text-emerald-300',
    not_billable: 'bg-slate-500/20 text-slate-300',
};

export default function Orders({ orders, statuses, billing_statuses, showing_all }: Props) {
    const patch = (order: OrderCard, data: Record<string, string>) => router.patch(`/panel/print/orders/${order.id}/state`, data, { preserveScroll: true });
    const move = (order: OrderCard, delta: number) => {
        const next = columns[columns.indexOf(order.status) + delta];
        if (next) patch(order, { status: next });
    };

    const pending = orders.filter((o) => o.billing_status === 'pending' && o.status !== 'quote' && o.status !== 'cancelled').reduce((s, o) => s + o.total, 0);

    return (
        <>
            <Head title="Pedidos · Rastler" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Pedidos</h1>
                    <p className="text-slate-400">
                        Por cobrar: <b className="text-amber-300">{money(pending)}</b> · Mueve cada pedido con las flechas; pulsa la etiqueta de cobro para marcarlo cobrado.
                    </p>
                </div>
                <div className="flex gap-2">
                    <Link href={showing_all ? '/panel/print/orders' : '/panel/print/orders?all=1'} className="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/10">
                        {showing_all ? 'Solo recientes' : 'Ver histórico completo'}
                    </Link>
                    <Link href="/panel/print/orders/create" className="inline-flex items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium hover:bg-secondary/85">
                        <Plus size={16} /> Nuevo pedido
                    </Link>
                </div>
            </div>

            <div className="flex gap-4 overflow-x-auto pb-4">
                {columns.map((status, colIndex) => {
                    const list = orders.filter((o) => o.status === status);

                    return (
                        <section key={status} className="w-64 shrink-0 rounded-xl 2xl:w-auto 2xl:flex-1 border border-white/10 bg-darkBg/60 p-3">
                            <h2 className="mb-3 flex items-center justify-between px-1 text-sm font-semibold">
                                {statuses[status]}
                                <span className="rounded-full bg-white/10 px-2 text-xs text-slate-300">{list.length}</span>
                            </h2>
                            <div className="space-y-2">
                                {list.map((o) => (
                                    <article key={o.id} className="rounded-lg border border-white/10 bg-[#1a1530] p-3 text-sm">
                                        <Link href={`/panel/print/orders/${o.id}/edit`} className="block font-medium hover:text-secondary">
                                            {o.title}
                                        </Link>
                                        <p className="text-xs text-slate-400">
                                            {o.number}
                                            {o.client ? ` · ${o.client}` : ''}
                                        </p>
                                        {(o.from_portal || o.awaits_client) && (
                                            <p className="mt-1 flex flex-wrap gap-1 text-[11px]">
                                                {o.from_portal && <span className="rounded-full bg-secondary/20 px-2 py-0.5 text-sky-300">Portal</span>}
                                                {o.awaits_client && <span className="rounded-full bg-amber-500/15 px-2 py-0.5 text-amber-300">Esperando al cliente</span>}
                                            </p>
                                        )}
                                        <div className="mt-2 flex items-center justify-between">
                                            <span className="font-semibold tabular-nums">{money(o.total)}</span>
                                            <button
                                                type="button"
                                                title="Cambiar estado de cobro"
                                                onClick={() => patch(o, { billing_status: o.billing_status === 'paid' ? 'pending' : 'paid' })}
                                                className={`rounded-full px-2 py-0.5 text-xs ${billingStyle[o.billing_status]}`}
                                            >
                                                {billing_statuses[o.billing_status]}
                                            </button>
                                        </div>
                                        {o.due_on && (
                                            <p className={`mt-1 flex items-center gap-1 text-xs ${o.is_late ? 'text-red-300' : 'text-slate-400'}`}>
                                                {o.is_late && <AlertTriangle size={12} />} Entrega {formatDate(o.due_on)}
                                            </p>
                                        )}
                                        <div className="mt-2 flex justify-between">
                                            <button type="button" aria-label="Mover a la columna anterior" disabled={colIndex === 0} onClick={() => move(o, -1)} className="rounded p-1 text-slate-400 hover:bg-white/10 disabled:opacity-20">
                                                <ChevronLeft size={16} />
                                            </button>
                                            <button type="button" aria-label="Mover a la columna siguiente" disabled={colIndex === columns.length - 1} onClick={() => move(o, 1)} className="rounded p-1 text-slate-400 hover:bg-white/10 disabled:opacity-20">
                                                <ChevronRight size={16} />
                                            </button>
                                        </div>
                                    </article>
                                ))}
                                {list.length === 0 && <p className="px-1 py-4 text-center text-xs text-slate-500">Vacío</p>}
                            </div>
                        </section>
                    );
                })}
            </div>
        </>
    );
}
