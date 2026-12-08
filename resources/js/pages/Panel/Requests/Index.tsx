import { Card } from '@/components/panel/ui';
import { RequestBadge } from '@/components/portal/badges';
import { formatDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';

type Row = {
    id: number;
    number: string;
    title: string;
    status: string;
    priority: string;
    client: string | null;
    project: string | null;
    desired_due_on: string | null;
    created_at: string;
    tasks: { done: number; total: number };
};

type Props = {
    requests: Row[];
    filter: string;
    statuses: Record<string, string>;
    priorities: Record<string, string>;
    counts: Record<string, number>;
};

export default function RequestsIndex({ requests, filter, statuses, priorities, counts }: Props) {
    const open = (counts.new ?? 0) + (counts.reviewing ?? 0) + (counts.accepted ?? 0);
    const tabs: [string, string, number | null][] = [['open', 'Abiertas', open], ...Object.entries(statuses).map(([k, l]) => [k, l, counts[k] ?? 0] as [string, string, number]), ['all', 'Todas', null]];

    return (
        <>
            <Head title="Solicitudes · Rastler" />
            <h1 className="text-3xl font-bold">Solicitudes de clientes</h1>
            <p className="mb-6 text-slate-400">Lo que piden los clientes desde su área. Revísalas, respóndeles y divídelas en tareas del kanban.</p>

            <nav className="mb-4 flex flex-wrap gap-1">
                {tabs.map(([key, label, n]) => (
                    <Link
                        key={key}
                        href={`/panel/requests?status=${key}`}
                        preserveState
                        className={`rounded-lg px-3 py-1.5 text-sm ${filter === key ? 'bg-secondary text-white' : 'text-slate-300 hover:bg-white/10'}`}
                    >
                        {label}
                        {n !== null && <span className="ml-1.5 text-xs opacity-70">{n}</span>}
                    </Link>
                ))}
            </nav>

            <Card className="overflow-x-auto p-0!">
                {requests.length === 0 ? (
                    <p className="p-8 text-center text-slate-400">No hay solicitudes aquí.</p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                            <tr>
                                <th className="px-6 py-3 font-medium">Solicitud</th>
                                <th className="px-6 py-3 font-medium">Cliente</th>
                                <th className="px-6 py-3 font-medium">Proyecto</th>
                                <th className="px-6 py-3 font-medium">Prioridad</th>
                                <th className="px-6 py-3 font-medium">Recibida</th>
                                <th className="px-6 py-3 font-medium">Tareas</th>
                                <th className="px-6 py-3 font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-white/5">
                            {requests.map((r) => (
                                <tr key={r.id} className="hover:bg-white/5">
                                    <td className="px-6 py-3">
                                        <Link href={`/panel/requests/${r.id}`} className="font-medium hover:text-secondary">
                                            {r.title}
                                        </Link>
                                        <p className="text-xs text-slate-400">
                                            {r.number}
                                            {r.desired_due_on ? ` · para ${formatDate(r.desired_due_on)}` : ''}
                                        </p>
                                    </td>
                                    <td className="px-6 py-3 text-slate-300">{r.client}</td>
                                    <td className="px-6 py-3 text-slate-300">{r.project ?? '—'}</td>
                                    <td className="px-6 py-3 text-slate-300">{priorities[r.priority]}</td>
                                    <td className="px-6 py-3 whitespace-nowrap text-slate-300">{formatDate(r.created_at)}</td>
                                    <td className="px-6 py-3 text-slate-300 tabular-nums">{r.tasks.total ? `${r.tasks.done}/${r.tasks.total}` : '—'}</td>
                                    <td className="px-6 py-3">
                                        <RequestBadge status={r.status} label={statuses[r.status]} />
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
