import { Button, Card } from '@/components/panel/ui';
import { OrderBadge } from '@/components/portal/badges';
import type { OrderSummary } from '@/components/portal/types';
import { formatDate, money } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Check, ExternalLink, X } from 'lucide-react';

type Item = { description: string; quantity: number; unit_price: number; tax_rate: number; line_total: number };

type Props = {
    order: OrderSummary & {
        client_brief: string | null;
        reference_url: string | null;
        delivered_at: string | null;
        quote_visible: boolean;
        can_answer: boolean;
        items: Item[];
        subtotal: number | null;
        tax_total: number | null;
        shipping_amount: number | null;
    };
    steps: Record<string, string>;
};

export default function OrderShow({ order, steps }: Props) {
    const keys = Object.keys(steps);
    const current = keys.indexOf(order.status);
    const post = (action: 'aceptar' | 'rechazar') => router.post(`/clientes/pedidos/${order.uuid}/${action}`, {}, { preserveScroll: true });

    return (
        <>
            <Head title={`${order.number} · Rastler`} />
            <Link href="/clientes/pedidos" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Pedidos
            </Link>
            <div className="mb-6 flex flex-wrap items-center gap-3">
                <h1 className="text-3xl font-bold">{order.title}</h1>
                <OrderBadge status={order.status} label={order.status_label} awaits={order.awaits_answer} />
            </div>
            <p className="mb-6 text-sm text-slate-400">
                {order.number} · pedido el {formatDate(order.ordered_at)}
                {order.due_on ? ` · entrega prevista ${formatDate(order.due_on)}` : ''}
            </p>

            {order.status !== 'cancelled' && (
                <ol className="mb-8 grid grid-cols-5 gap-2" aria-label="Avance del pedido">
                    {keys.map((key, i) => (
                        <li key={key} className="text-center text-xs">
                            <div className={`mb-2 h-1.5 rounded-full ${i <= current ? 'bg-secondary' : 'bg-white/10'}`} />
                            <span className={i === current ? 'font-semibold text-white' : 'text-slate-400'}>{steps[key]}</span>
                        </li>
                    ))}
                </ol>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card title="Presupuesto">
                        {!order.quote_visible ? (
                            <p className="text-sm text-slate-400">Estamos preparando el presupuesto. Te avisaremos por email cuando esté listo.</p>
                        ) : (
                            <>
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                                        <tr>
                                            <th className="py-2 font-medium">Pieza</th>
                                            <th className="py-2 text-right font-medium">Cant.</th>
                                            <th className="py-2 text-right font-medium">Precio</th>
                                            <th className="py-2 text-right font-medium">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-white/5">
                                        {order.items.map((i, n) => (
                                            <tr key={n}>
                                                <td className="py-2">{i.description}</td>
                                                <td className="py-2 text-right tabular-nums">{i.quantity}</td>
                                                <td className="py-2 text-right tabular-nums">{money(i.unit_price)}</td>
                                                <td className="py-2 text-right tabular-nums">{money(i.line_total)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                                <dl className="mt-4 ml-auto max-w-xs space-y-1 text-sm">
                                    <div className="flex justify-between text-slate-300">
                                        <dt>Base</dt>
                                        <dd className="tabular-nums">{money(order.subtotal)}</dd>
                                    </div>
                                    <div className="flex justify-between text-slate-300">
                                        <dt>IVA</dt>
                                        <dd className="tabular-nums">{money(order.tax_total)}</dd>
                                    </div>
                                    {!!order.shipping_amount && (
                                        <div className="flex justify-between text-slate-300">
                                            <dt>Envío</dt>
                                            <dd className="tabular-nums">{money(order.shipping_amount)}</dd>
                                        </div>
                                    )}
                                    <div className="flex justify-between border-t border-white/10 pt-1 text-lg font-bold">
                                        <dt>Total</dt>
                                        <dd className="tabular-nums">{money(order.total)}</dd>
                                    </div>
                                </dl>
                            </>
                        )}

                        {order.can_answer && (
                            <div className="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/10 pt-4">
                                <Button type="button" variant="ghost" onClick={() => confirm('¿Rechazar este presupuesto? El pedido se cancelará.') && post('rechazar')}>
                                    <X size={16} /> Rechazar
                                </Button>
                                <Button type="button" onClick={() => post('aceptar')}>
                                    <Check size={16} /> Aceptar presupuesto
                                </Button>
                            </div>
                        )}
                    </Card>
                </div>

                <Card title="Lo que nos pediste">
                    {order.client_brief ? <p className="text-sm whitespace-pre-line text-slate-300">{order.client_brief}</p> : <p className="text-sm text-slate-400">—</p>}
                    {order.reference_url && (
                        <a href={order.reference_url} target="_blank" rel="noreferrer" className="mt-3 inline-flex items-center gap-1 text-sm text-secondary hover:underline">
                            Modelo de referencia <ExternalLink size={12} />
                        </a>
                    )}
                    {order.is_paid && <p className="mt-4 text-sm text-emerald-300">Pagado</p>}
                </Card>
            </div>
        </>
    );
}
