import Stat from '@/components/panel/stat';
import { Card } from '@/components/panel/ui';
import { OrderBadge, RequestBadge } from '@/components/portal/badges';
import type { OrderSummary, RequestSummary } from '@/components/portal/types';
import { formatDate, money } from '@/lib/format';
import { Head, Link, usePage } from '@inertiajs/react';
import { ClipboardList, MessageSquarePlus } from 'lucide-react';

type Props = {
    stats: { orders_open: number; quotes_waiting: number; requests_open: number; tasks_in_progress: number };
    orders: OrderSummary[];
    requests: RequestSummary[];
};

export default function Dashboard({ stats, orders, requests }: Props) {
    const { portal } = usePage().props;

    return (
        <>
            <Head title="Área de clientes · Rastler" />
            <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Hola, {portal?.name.split(' ')[0]}</h1>
                    <p className="text-slate-400">Aquí tienes tus pedidos, tus proyectos y lo que nos has pedido.</p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Link href="/clientes/pedidos/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium hover:bg-secondary/85">
                        <ClipboardList size={16} /> Hacer un pedido 3D
                    </Link>
                    <Link href="/clientes/solicitudes/nueva" className="inline-flex items-center gap-2 rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/10">
                        <MessageSquarePlus size={16} /> Pedir un trabajo web
                    </Link>
                </div>
            </div>

            <div className="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <Stat label="Pedidos en curso" value={stats.orders_open} />
                <Stat label="Presupuestos por aceptar" value={stats.quotes_waiting} tone={stats.quotes_waiting ? 'amber' : 'default'} />
                <Stat label="Solicitudes abiertas" value={stats.requests_open} />
                <Stat label="Tareas en marcha" value={stats.tasks_in_progress} tone="blue" />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card title="Pedidos en curso" actions={<Link href="/clientes/pedidos" className="text-sm text-secondary hover:underline">Ver todos</Link>}>
                    {orders.length === 0 ? (
                        <p className="text-sm text-slate-400">No tienes pedidos en curso.</p>
                    ) : (
                        <ul className="divide-y divide-white/5">
                            {orders.map((o) => (
                                <li key={o.uuid}>
                                    <Link href={`/clientes/pedidos/${o.uuid}`} className="flex items-center justify-between gap-4 py-3 hover:text-secondary">
                                        <span>
                                            <span className="block font-medium">{o.title}</span>
                                            <span className="text-xs text-slate-400">
                                                {o.number} · {formatDate(o.ordered_at)}
                                                {o.total !== null ? ` · ${money(o.total)}` : ''}
                                            </span>
                                        </span>
                                        <OrderBadge status={o.status} label={o.status_label} awaits={o.awaits_answer} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>

                <Card title="Solicitudes abiertas" actions={<Link href="/clientes/solicitudes" className="text-sm text-secondary hover:underline">Ver todas</Link>}>
                    {requests.length === 0 ? (
                        <p className="text-sm text-slate-400">No tienes solicitudes abiertas.</p>
                    ) : (
                        <ul className="divide-y divide-white/5">
                            {requests.map((r) => (
                                <li key={r.uuid}>
                                    <Link href={`/clientes/solicitudes/${r.uuid}`} className="flex items-center justify-between gap-4 py-3 hover:text-secondary">
                                        <span>
                                            <span className="block font-medium">{r.title}</span>
                                            <span className="text-xs text-slate-400">
                                                {r.number} · {formatDate(r.created_at)}
                                            </span>
                                        </span>
                                        <RequestBadge status={r.status} label={r.status_label} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>
        </>
    );
}
