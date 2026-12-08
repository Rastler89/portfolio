import { Button, Card, Field, Input, Textarea } from '@/components/panel/ui';
import { RequestBadge, TaskBadge } from '@/components/portal/badges';
import Thread from '@/components/portal/thread';
import type { ThreadComment } from '@/components/portal/types';
import { formatDate, formatMinutes } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, EyeOff, Plus } from 'lucide-react';
import type { FormEvent } from 'react';

type Task = { id: number; title: string; status: string; type: string; priority: string; estimate_minutes: number | null; is_client_visible: boolean };

type Props = {
    request: {
        id: number;
        number: string;
        title: string;
        description: string;
        status: string;
        priority: string;
        dev_project_id: number | null;
        client: { id: number; name: string } | null;
        author: { name: string; email: string } | null;
        desired_due_on: string | null;
        created_at: string;
        tasks: Task[];
        comments: ThreadComment[];
    };
    projects: { id: number; code: string; name: string }[];
    statuses: Record<string, string>;
    priorities: Record<string, string>;
    task_statuses: Record<string, string>;
    task_types: Record<string, string>;
    task_priorities: Record<string, string>;
};

const selectClass = 'w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white focus:border-secondary focus:outline-none';

function Options({ options }: { options: Record<string, string> }) {
    return (
        <>
            {Object.entries(options).map(([v, l]) => (
                <option key={v} value={v}>
                    {l}
                </option>
            ))}
        </>
    );
}

export default function RequestShow({ request, projects, statuses, priorities, task_statuses, task_types, task_priorities }: Props) {
    const base = `/panel/requests/${request.id}`;
    const defaultPriority = request.priority in task_priorities ? request.priority : 'medium';
    const task = useForm({
        dev_project_id: request.dev_project_id ? String(request.dev_project_id) : projects.length === 1 ? String(projects[0].id) : '',
        title: request.tasks.length ? '' : request.title,
        description: '',
        type: 'feature',
        priority: defaultPriority,
        estimate_minutes: '' as number | '',
        due_on: request.desired_due_on ?? '',
        is_client_visible: true,
    });

    const addTask = (e: FormEvent) => {
        e.preventDefault();
        task.transform((d) => ({ ...d, estimate_minutes: d.estimate_minutes === '' ? null : d.estimate_minutes, due_on: d.due_on || null }));
        task.post(`${base}/tasks`, { preserveScroll: true, onSuccess: () => task.reset('title', 'description', 'estimate_minutes') });
    };

    const patch = (data: Record<string, string | null>) => router.patch(base, data, { preserveScroll: true });

    return (
        <>
            <Head title={`${request.number} · Rastler`} />
            <Link href="/panel/requests" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Solicitudes
            </Link>
            <div className="mb-2 flex flex-wrap items-center gap-3">
                <h1 className="text-3xl font-bold">{request.title}</h1>
                <RequestBadge status={request.status} label={statuses[request.status]} />
            </div>
            <p className="mb-6 text-sm text-slate-400">
                {request.number} · {request.client?.name}
                {request.author ? ` · ${request.author.name} (${request.author.email})` : ''} · {formatDate(request.created_at)} · prioridad {priorities[request.priority]?.toLowerCase()}
                {request.desired_due_on ? ` · para el ${formatDate(request.desired_due_on)}` : ''}
            </p>

            <div className="grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <Card title="Lo que pide el cliente">
                        <p className="text-sm whitespace-pre-line text-slate-200">{request.description}</p>
                    </Card>

                    <Card title={`Tareas (${request.tasks.length})`} actions={request.tasks.length > 0 && <Link href="/panel/dev/tasks" className="text-sm text-secondary hover:underline">Abrir kanban</Link>}>
                        {request.tasks.length > 0 && (
                            <ul className="mb-6 divide-y divide-white/5">
                                {request.tasks.map((t) => (
                                    <li key={t.id} className="flex items-center justify-between gap-3 py-2 text-sm">
                                        <span className="flex items-center gap-2">
                                            {t.title}
                                            {!t.is_client_visible && <EyeOff size={14} className="text-slate-500" aria-label="Oculta al cliente" />}
                                            <span className="text-xs text-slate-500">
                                                {task_types[t.type]}
                                                {t.estimate_minutes ? ` · ${formatMinutes(t.estimate_minutes)}` : ''}
                                            </span>
                                        </span>
                                        <TaskBadge status={t.status} label={task_statuses[t.status]} />
                                    </li>
                                ))}
                            </ul>
                        )}

                        {projects.length === 0 ? (
                            <p className="text-sm text-amber-300">
                                {request.client?.name} no tiene proyectos web abiertos.{' '}
                                <Link href="/panel/dev/projects/create" className="text-secondary hover:underline">
                                    Crea uno
                                </Link>{' '}
                                para poder añadir tareas.
                            </p>
                        ) : (
                            <form onSubmit={addTask} className="space-y-4 rounded-lg border border-white/10 p-4">
                                <h3 className="font-medium">Añadir tarea</h3>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <Field label="Título" htmlFor="title" error={task.errors.title}>
                                        <Input id="title" value={task.data.title} onChange={(e) => task.setData('title', e.target.value)} />
                                    </Field>
                                    <Field label="Proyecto" htmlFor="dev_project_id" error={task.errors.dev_project_id}>
                                        <select id="dev_project_id" value={task.data.dev_project_id} onChange={(e) => task.setData('dev_project_id', e.target.value)} className={selectClass}>
                                            <option value="">Elige un proyecto</option>
                                            {projects.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.code} · {p.name}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                </div>
                                <Field label="Detalle (interno)" htmlFor="description">
                                    <Textarea id="description" rows={2} value={task.data.description} onChange={(e) => task.setData('description', e.target.value)} />
                                </Field>
                                <div className="grid gap-4 md:grid-cols-4">
                                    <Field label="Tipo" htmlFor="type">
                                        <select id="type" value={task.data.type} onChange={(e) => task.setData('type', e.target.value)} className={selectClass}>
                                            <Options options={task_types} />
                                        </select>
                                    </Field>
                                    <Field label="Prioridad" htmlFor="priority">
                                        <select id="priority" value={task.data.priority} onChange={(e) => task.setData('priority', e.target.value)} className={selectClass}>
                                            <Options options={task_priorities} />
                                        </select>
                                    </Field>
                                    <Field label="Estimación (min)" htmlFor="estimate_minutes" error={task.errors.estimate_minutes}>
                                        <Input id="estimate_minutes" type="number" min={0} step={15} value={task.data.estimate_minutes} onChange={(e) => task.setData('estimate_minutes', e.target.value === '' ? '' : Number(e.target.value))} />
                                    </Field>
                                    <Field label="Fecha límite" htmlFor="due_on">
                                        <Input id="due_on" type="date" value={task.data.due_on} onChange={(e) => task.setData('due_on', e.target.value)} />
                                    </Field>
                                </div>
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <label className="flex items-center gap-2 text-sm text-slate-300">
                                        <input type="checkbox" checked={task.data.is_client_visible} onChange={(e) => task.setData('is_client_visible', e.target.checked)} className="accent-secondary" />
                                        Visible para el cliente
                                    </label>
                                    <Button type="submit" disabled={task.processing}>
                                        <Plus size={16} /> Añadir al kanban
                                    </Button>
                                </div>
                            </form>
                        )}
                    </Card>

                    <Card title="Conversación con el cliente">
                        <Thread comments={request.comments} action={`${base}/comments`} mine="staff" placeholder="Pregunta dudas o explica cómo lo vas a hacer. El cliente recibe un email." />
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card title="Estado">
                        <div className="space-y-4">
                            <Field label="Estado de la solicitud" htmlFor="status" hint="Pasa sola a «En curso» al crear tareas y a «Completada» cuando todas están hechas.">
                                <select id="status" value={request.status} onChange={(e) => patch({ status: e.target.value })} className={selectClass}>
                                    <Options options={statuses} />
                                </select>
                            </Field>
                            <Field label="Proyecto" htmlFor="request_project">
                                <select id="request_project" value={request.dev_project_id ?? ''} onChange={(e) => patch({ dev_project_id: e.target.value || null })} className={selectClass}>
                                    <option value="">Sin proyecto</option>
                                    {projects.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.code} · {p.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                    </Card>
                    {request.client && (
                        <Link href={`/panel/clients/${request.client.id}/edit`} className="block text-sm text-secondary hover:underline">
                            Ficha de {request.client.name}
                        </Link>
                    )}
                </div>
            </div>
        </>
    );
}
