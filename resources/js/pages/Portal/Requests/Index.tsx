import { Card } from '@/components/panel/ui';
import { RequestBadge } from '@/components/portal/badges';
import type { RequestSummary } from '@/components/portal/types';
import { formatDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

export default function RequestsIndex({ requests }: { requests: RequestSummary[] }) {
    return (
        <>
            <Head title="Solicitudes · Rastler" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Solicitudes</h1>
                    <p className="text-slate-400">Pídenos cambios, mejoras o trabajos nuevos. Los revisamos y los convertimos en tareas.</p>
                </div>
                <Link href="/clientes/solicitudes/nueva" className="inline-flex items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium hover:bg-secondary/85">
                    <Plus size={16} /> Nueva solicitud
                </Link>
            </div>

            <Card className="overflow-x-auto p-0!">
                {requests.length === 0 ? (
                    <p className="p-8 text-center text-slate-400">Todavía no has enviado ninguna solicitud.</p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                            <tr>
                                <th className="px-6 py-3 font-medium">Solicitud</th>
                                <th className="px-6 py-3 font-medium">Proyecto</th>
                                <th className="px-6 py-3 font-medium">Enviada</th>
                                <th className="px-6 py-3 font-medium">Tareas</th>
                                <th className="px-6 py-3 font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-white/5">
                            {requests.map((r) => (
                                <tr key={r.uuid} className="hover:bg-white/5">
                                    <td className="px-6 py-3">
                                        <Link href={`/clientes/solicitudes/${r.uuid}`} className="font-medium hover:text-secondary">
                                            {r.title}
                                        </Link>
                                        <p className="text-xs text-slate-400">{r.number}</p>
                                    </td>
                                    <td className="px-6 py-3 text-slate-300">{r.project ?? '—'}</td>
                                    <td className="px-6 py-3 whitespace-nowrap text-slate-300">{formatDate(r.created_at)}</td>
                                    <td className="px-6 py-3 text-slate-300">{r.tasks_count || '—'}</td>
                                    <td className="px-6 py-3">
                                        <RequestBadge status={r.status} label={r.status_label} />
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
