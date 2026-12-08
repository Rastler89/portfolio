import { Card } from '@/components/panel/ui';
import { RequestBadge, TaskBadge } from '@/components/portal/badges';
import Thread from '@/components/portal/thread';
import type { RequestSummary, ThreadComment } from '@/components/portal/types';
import { formatDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

type Props = {
    request: RequestSummary & {
        description: string;
        author: string | null;
        tasks: { id: number; title: string; status: string; status_label: string; due_on: string | null }[];
        comments: ThreadComment[];
    };
};

export default function RequestShow({ request }: Props) {
    return (
        <>
            <Head title={`${request.number} · Rastler`} />
            <Link href="/clientes/solicitudes" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Solicitudes
            </Link>
            <div className="mb-2 flex flex-wrap items-center gap-3">
                <h1 className="text-3xl font-bold">{request.title}</h1>
                <RequestBadge status={request.status} label={request.status_label} />
            </div>
            <p className="mb-6 text-sm text-slate-400">
                {request.number} · enviada el {formatDate(request.created_at)}
                {request.author ? ` por ${request.author}` : ''} · prioridad {request.priority.toLowerCase()}
                {request.desired_due_on ? ` · para el ${formatDate(request.desired_due_on)}` : ''}
                {request.project ? ` · ${request.project}` : ''}
            </p>

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card title="Lo que nos pediste">
                        <p className="text-sm whitespace-pre-line text-slate-200">{request.description}</p>
                    </Card>
                    <Card title="Conversación">
                        <Thread comments={request.comments} action={`/clientes/solicitudes/${request.uuid}/mensajes`} mine="client" placeholder="Escribe un mensaje o añade detalles…" />
                    </Card>
                </div>

                <Card title="Tareas">
                    {request.tasks.length === 0 ? (
                        <p className="text-sm text-slate-400">Cuando revisemos la solicitud, aquí verás las tareas en las que la dividimos y su estado.</p>
                    ) : (
                        <ul className="divide-y divide-white/5">
                            {request.tasks.map((t) => (
                                <li key={t.id} className="flex items-start justify-between gap-3 py-2 text-sm">
                                    <span>
                                        {t.title}
                                        {t.due_on && <span className="block text-xs text-slate-400">para {formatDate(t.due_on)}</span>}
                                    </span>
                                    <TaskBadge status={t.status} label={t.status_label} />
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>
        </>
    );
}
