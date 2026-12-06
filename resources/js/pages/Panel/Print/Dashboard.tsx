import Stat from '@/components/panel/stat';
import { Card } from '@/components/panel/ui';
import { formatDate, money, num } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { Calculator, ClipboardList, Plus, Receipt } from 'lucide-react';

type Props = {
    totals: { income: number; expenses: number; profit: number; pending: number; margin: number; filament_kg: number };
    pipeline: { status: string; label: string; count: number }[];
    upcoming: { id: number; number: string; title: string; client: string | null; status: string; due_on: string | null; total: number }[];
    low_stock: { id: number; name: string; color_hex: string | null; stock_grams: number }[];
    monthly: { month: string; income: number; expenses: number }[];
};

function MonthlyChart({ data }: { data: Props['monthly'] }) {
    const max = Math.max(1, ...data.flatMap((d) => [d.income, d.expenses]));

    return (
        <div>
            <div className="flex h-48 items-end gap-2" role="img" aria-label="Cobrado y gastos de los últimos 12 meses">
                {data.map((d) => (
                    <div key={d.month} className="flex h-full flex-1 flex-col justify-end gap-1">
                        <div className="flex flex-1 items-end justify-center gap-0.5">
                            <div className="w-1/2 rounded-t bg-emerald-400/80" style={{ height: `${(d.income / max) * 100}%` }} title={`Cobrado ${money(d.income)}`} />
                            <div className="w-1/2 rounded-t bg-red-400/70" style={{ height: `${(d.expenses / max) * 100}%` }} title={`Gastos ${money(d.expenses)}`} />
                        </div>
                        <span className="text-center text-[10px] text-slate-500">{d.month}</span>
                    </div>
                ))}
            </div>
            <div className="mt-3 flex gap-4 text-xs text-slate-400">
                <span className="flex items-center gap-1.5">
                    <i className="h-2.5 w-2.5 rounded-sm bg-emerald-400/80" /> Cobrado
                </span>
                <span className="flex items-center gap-1.5">
                    <i className="h-2.5 w-2.5 rounded-sm bg-red-400/70" /> Gastos
                </span>
            </div>
        </div>
    );
}

export default function PrintDashboard({ totals, pipeline, upcoming, low_stock, monthly }: Props) {
    return (
        <>
            <Head title="Impresora 3D · Rastler" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Impresora 3D</h1>
                    <p className="text-slate-400">Costes, precios y caja del taller.</p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Link href="/panel/print/calculator" className="inline-flex items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium hover:bg-secondary/85">
                        <Calculator size={16} /> Calcular una pieza
                    </Link>
                    <Link href="/panel/print/orders/create" className="inline-flex items-center gap-2 rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/10">
                        <Plus size={16} /> Pedido
                    </Link>
                    <Link href="/panel/expenses/create?area=print3d" className="inline-flex items-center gap-2 rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/10">
                        <Receipt size={16} /> Gasto
                    </Link>
                </div>
            </div>

            <div className="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
                <Stat label="Cobrado" value={money(totals.income)} tone="green" />
                <Stat label="Gastos" value={money(totals.expenses)} tone="red" />
                <Stat label="Beneficio" value={money(totals.profit)} tone={totals.profit >= 0 ? 'blue' : 'red'} hint="Cobrado − gastos" />
                <Stat label="Por cobrar" value={money(totals.pending)} tone="amber" />
                <Stat label="Margen sobre coste" value={money(totals.margin)} hint="Cobrado − coste estimado" />
                <Stat label="Filamento" value={`${num(totals.filament_kg)} kg`} />
            </div>

            <div className="grid gap-6 xl:grid-cols-3">
                <Card title="Últimos 12 meses" className="xl:col-span-2">
                    <MonthlyChart data={monthly} />
                </Card>

                <Card
                    title="Pedidos en marcha"
                    actions={
                        <Link href="/panel/print/orders" className="text-sm text-secondary hover:underline">
                            Ver tablero
                        </Link>
                    }
                >
                    <div className="mb-4 grid grid-cols-2 gap-2">
                        {pipeline.map((p) => (
                            <div key={p.status} className="rounded-lg bg-white/5 px-3 py-2">
                                <p className="text-xs text-slate-400">{p.label}</p>
                                <p className="text-xl font-bold">{p.count}</p>
                            </div>
                        ))}
                    </div>
                    {upcoming.length === 0 ? (
                        <p className="text-sm text-slate-400">No hay pedidos pendientes.</p>
                    ) : (
                        <ul className="divide-y divide-white/5">
                            {upcoming.map((o) => (
                                <li key={o.id}>
                                    <Link href={`/panel/print/orders/${o.id}/edit`} className="flex items-center justify-between gap-2 py-2 text-sm hover:text-secondary">
                                        <span className="min-w-0">
                                            <span className="block truncate font-medium">{o.title}</span>
                                            <span className="text-xs text-slate-400">
                                                {o.status}
                                                {o.client ? ` · ${o.client}` : ''}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-right text-xs text-slate-400">{o.due_on ? formatDate(o.due_on) : 'sin fecha'}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>

            {low_stock.length > 0 && (
                <Card title="Bobinas a punto de acabarse" className="mt-6">
                    <div className="flex flex-wrap gap-3">
                        {low_stock.map((m) => (
                            <Link key={m.id} href={`/panel/print/materials/${m.id}/edit`} className="flex items-center gap-2 rounded-lg bg-red-500/10 px-3 py-2 text-sm hover:bg-red-500/20">
                                <span className="h-3 w-3 rounded-full" style={{ background: m.color_hex ?? '#888' }} />
                                {m.name} · <b>{m.stock_grams} g</b>
                            </Link>
                        ))}
                    </div>
                </Card>
            )}

            <p className="mt-6 flex items-center gap-2 text-xs text-slate-500">
                <ClipboardList size={14} /> Un pedido cuenta como cobrado al marcarlo «Cobrado»; el filamento se descuenta al marcarlo «Entregado».
            </p>
        </>
    );
}
