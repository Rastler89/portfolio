import { Card } from '@/components/panel/ui';
import { OrderBadge } from '@/components/portal/badges';
import type { OrderSummary } from '@/components/portal/types';
import { formatDate, money } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

export default function OrdersIndex({ orders }: { orders: OrderSummary[] }) {
    return (
        <>
            <Head title="Pedidos 3D · Rastler" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Pedidos de impresión 3D</h1>
                    <p className="text-slate-400">Pide piezas, acepta presupuestos y sigue cada pedido hasta la entrega.</p>
                </div>
                <Link href="/clientes/pedidos/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium hover:bg-secondary/85">
                    <Plus size={16} /> Nuevo pedido
                </Link>
            </div>

            <Card className="overflow-x-auto p-0!">
                {orders.length === 0 ? (
                    <p className="p-8 text-center text-slate-400">Todavía no has hecho ningún pedido.</p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                            <tr>
                                <th className="px-6 py-3 font-medium">Pedido</th>
                                <th className="px-6 py-3 font-medium">Fecha</th>
                                <th className="px-6 py-3 font-medium">Entrega</th>
                                <th className="px-6 py-3 font-medium">Importe</th>
                                <th className="px-6 py-3 font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-white/5">
                            {orders.map((o) => (
                                <tr key={o.uuid} className="hover:bg-white/5">
                                    <td className="px-6 py-3">
                                        <Link href={`/clientes/pedidos/${o.uuid}`} className="font-medium hover:text-secondary">
                                            {o.title}
                                        </Link>
                                        <p className="text-xs text-slate-400">{o.number}</p>
                                    </td>
                                    <td className="px-6 py-3 whitespace-nowrap text-slate-300">{formatDate(o.ordered_at)}</td>
                                    <td className="px-6 py-3 whitespace-nowrap text-slate-300">{formatDate(o.due_on)}</td>
                                    <td className="px-6 py-3 whitespace-nowrap tabular-nums">{o.total !== null ? money(o.total) : '—'}</td>
                                    <td className="px-6 py-3">
                                        <OrderBadge status={o.status} label={o.status_label} awaits={o.awaits_answer} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </Card>
        </>
    );
}
