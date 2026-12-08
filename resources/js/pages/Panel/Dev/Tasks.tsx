import { Button, Field, Input, Textarea } from '@/components/panel/ui';
import { formatDate, formatMinutes } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Clock, ExternalLink, Pause, Play, Plus, Trash2, X } from 'lucide-react';
import { useEffect, useState, type DragEvent, type FormEvent } from 'react';

type Task = {
    id: number;
    dev_project_id: number;
    title: string;
    description: string | null;
    type: string;
    status: string;
    priority: string;
    estimate_minutes: number | null;
    is_billable: boolean;
    is_client_visible: boolean;
    client_request_id: number | null;
    request_number: string | null;
    external_url: string | null;
    sort_order: number;
    due_on: string | null;
    project: string | null;
    minutes: number;
};

type Props = {
    tasks: Task[];
    projects: { id: number; code: string; name: string }[];
    project_id: number | null;
    statuses: Record<string, string>;
    types: Record<string, string>;
    priorities: Record<string, string>;
    running: { id: number; task_id: number | null; label: string; started_at: string } | null;
    week_minutes: number;
};

const priorityStyle: Record<string, string> = {
    low: 'bg-slate-500/20 text-slate-300',
    medium: 'bg-sky-500/15 text-sky-300',
    high: 'bg-amber-500/15 text-amber-300',
    urgent: 'bg-red-500/20 text-red-300',
};

const selectClass = 'w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white focus:border-secondary focus:outline-none';

function Elapsed({ since }: { since: string }) {
    const [now, setNow] = useState(() => Date.now());
    useEffect(() => {
        const t = setInterval(() => setNow(Date.now()), 1000);
        return () => clearInterval(t);
    }, []);
    const s = Math.max(0, Math.floor((now - new Date(since).getTime()) / 1000));
    const hh = String(Math.floor(s / 3600)).padStart(2, '0');
    const mm = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
    const ss = String(s % 60).padStart(2, '0');

    return <span className="font-mono tabular-nums">{`${hh}:${mm}:${ss}`}</span>;
}

function TaskDialog({ task, defaults, props, onClose }: { task: Task | null; defaults: { status: string; project: string }; props: Props; onClose: () => void }) {
    const form = useForm({
        dev_project_id: task ? String(task.dev_project_id) : defaults.project,
        title: task?.title ?? '',
        description: task?.description ?? '',
        type: task?.type ?? 'feature',
        status: task?.status ?? defaults.status,
        priority: task?.priority ?? 'medium',
        estimate_minutes: task?.estimate_minutes ?? '',
        due_on: task?.due_on ?? '',
        is_billable: task?.is_billable ?? true,
        is_client_visible: task?.is_client_visible ?? true,
        external_url: task?.external_url ?? '',
    });
    const [manual, setManual] = useState('');

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (task) form.put(`/panel/dev/tasks/${task.id}`, options);
        else form.post('/panel/dev/tasks', options);
    };

    const select = (key: 'type' | 'status' | 'priority', options: Record<string, string>) => (
        <select id={key} value={form.data[key]} onChange={(e) => form.setData(key, e.target.value)} className={selectClass}>
            {Object.entries(options).map(([v, l]) => (
                <option key={v} value={v}>
                    {l}
                </option>
            ))}
        </select>
    );

    return (
        <div className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/60 p-4" role="dialog" aria-modal="true" aria-label={task ? 'Editar tarea' : 'Nueva tarea'} onClick={onClose}>
            <form onSubmit={submit} onClick={(e) => e.stopPropagation()} className="mt-10 w-full max-w-2xl space-y-4 rounded-2xl border border-white/10 bg-darkBg p-6 shadow-2xl">
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold">{task ? 'Editar tarea' : 'Nueva tarea'}</h2>
                    <button type="button" aria-label="Cerrar" onClick={onClose} className="rounded p-1 text-slate-400 hover:bg-white/10">
                        <X size={18} />
                    </button>
                </div>
                <Field label="Título" htmlFor="title" error={form.errors.title}>
                    <Input id="title" autoFocus value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} />
                </Field>
                <Field label="Proyecto" htmlFor="dev_project_id" error={form.errors.dev_project_id}>
                    <select id="dev_project_id" value={form.data.dev_project_id} onChange={(e) => form.setData('dev_project_id', e.target.value)} className={selectClass}>
                        <option value="">Elige un proyecto</option>
                        {props.projects.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.code} · {p.name}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Descripción" htmlFor="description" hint="Markdown permitido.">
                    <Textarea id="description" rows={5} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                </Field>
                <div className="grid grid-cols-2 gap-4 md:grid-cols-3">
                    <Field label="Tipo" htmlFor="type">
                        {select('type', props.types)}
                    </Field>
                    <Field label="Columna" htmlFor="status">
                        {select('status', props.statuses)}
                    </Field>
                    <Field label="Prioridad" htmlFor="priority">
                        {select('priority', props.priorities)}
                    </Field>
                    <Field label="Estimación (min)" htmlFor="estimate_minutes" error={form.errors.estimate_minutes}>
                        <Input id="estimate_minutes" type="number" min={0} value={form.data.estimate_minutes} onChange={(e) => form.setData('estimate_minutes', e.target.value)} />
                    </Field>
                    <Field label="Fecha límite" htmlFor="due_on">
                        <Input id="due_on" type="date" value={form.data.due_on} onChange={(e) => form.setData('due_on', e.target.value)} />
                    </Field>
                    <Field label="Issue / enlace" htmlFor="external_url" error={form.errors.external_url}>
                        <Input id="external_url" type="url" value={form.data.external_url} onChange={(e) => form.setData('external_url', e.target.value)} />
                    </Field>
                </div>
                <label className="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" checked={form.data.is_billable} onChange={(e) => form.setData('is_billable', e.target.checked)} className="accent-secondary" />
                    Facturable al cliente
                </label>
                <label className="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" checked={form.data.is_client_visible} onChange={(e) => form.setData('is_client_visible', e.target.checked)} className="accent-secondary" />
                    Visible para el cliente en su área
                </label>
                {task?.client_request_id && (
                    <Link href={`/panel/requests/${task.client_request_id}`} className="block text-sm text-secondary hover:underline">
                        Viene de la solicitud {task.request_number}
                    </Link>
                )}

                {task && (
                    <div className="flex flex-wrap items-end gap-2 rounded-lg bg-white/5 p-3 text-sm">
                        <span className="mr-auto text-slate-300">
                            Tiempo dedicado: <b>{formatMinutes(task.minutes)}</b>
                        </span>
                        <Input type="number" min={1} placeholder="Minutos" value={manual} onChange={(e) => setManual(e.target.value)} className="w-28" aria-label="Minutos a añadir" />
                        <Button
                            type="button"
                            variant="ghost"
                            disabled={!manual}
                            onClick={() => router.post(`/panel/dev/tasks/${task.id}/time`, { minutes: Number(manual) }, { preserveScroll: true, onSuccess: onClose })}
                        >
                            Añadir tiempo
                        </Button>
                    </div>
                )}

                <div className="flex justify-between gap-2 pt-2">
                    {task ? (
                        <Button type="button" variant="danger" onClick={() => confirm('¿Borrar la tarea?') && router.delete(`/panel/dev/tasks/${task.id}`, { preserveScroll: true, onSuccess: onClose })}>
                            <Trash2 size={16} /> Borrar
                        </Button>
                    ) : (
                        <span />
                    )}
                    <Button type="submit" disabled={form.processing}>
                        {form.processing ? 'Guardando…' : 'Guardar'}
                    </Button>
                </div>
            </form>
        </div>
    );
}

export default function Tasks(props: Props) {
    const { tasks, projects, project_id, statuses, running, week_minutes } = props;
    const [editing, setEditing] = useState<{ task: Task | null; status: string } | null>(null);
    const [dragging, setDragging] = useState<number | null>(null);
    const [over, setOver] = useState<string | null>(null);

    const columns = Object.keys(statuses);

    const drop = (event: DragEvent, status: string) => {
        event.preventDefault();
        setOver(null);
        const id = Number(event.dataTransfer.getData('text/plain'));
        const task = tasks.find((t) => t.id === id);
        if (!task) return;

        // Posición: antes de la tarjeta sobre la que se suelta, o al final.
        const target = (event.target as HTMLElement).closest('[data-task-id]') as HTMLElement | null;
        const ids = tasks.filter((t) => t.status === status && t.id !== id).map((t) => t.id);
        const beforeId = target ? Number(target.dataset.taskId) : null;
        const index = beforeId && beforeId !== id ? ids.indexOf(beforeId) : ids.length;
        ids.splice(index < 0 ? ids.length : index, 0, id);

        router.patch(`/panel/dev/tasks/${id}/move`, { status, order: ids }, { preserveScroll: true, preserveState: true });
    };

    return (
        <>
            <Head title="Tareas · Rastler" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Tareas</h1>
                    <p className="text-slate-400">
                        Arrastra las tarjetas entre columnas. Esta semana: <b>{formatMinutes(week_minutes)}</b>
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <select
                        aria-label="Filtrar por proyecto"
                        value={project_id ?? ''}
                        onChange={(e) => router.get('/panel/dev/tasks', e.target.value ? { project: e.target.value } : {}, { preserveState: false })}
                        className="rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-sm text-white"
                    >
                        <option value="">Todos los proyectos</option>
                        {projects.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.code} · {p.name}
                            </option>
                        ))}
                    </select>
                    <Button type="button" onClick={() => setEditing({ task: null, status: 'todo' })} disabled={!projects.length}>
                        <Plus size={16} /> Nueva tarea
                    </Button>
                </div>
            </div>

            {!projects.length && (
                <p className="mb-6 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                    Crea primero un <Link href="/panel/dev/projects/create" className="underline">proyecto</Link> para poder añadirle tareas.
                </p>
            )}

            {running && (
                <div className="mb-6 flex items-center justify-between gap-4 rounded-xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3">
                    <span className="flex items-center gap-2 text-sm">
                        <Clock size={16} className="animate-pulse text-emerald-300" /> Trabajando en <b>{running.label}</b> · <Elapsed since={running.started_at} />
                    </span>
                    <Button type="button" variant="ghost" onClick={() => router.post('/panel/dev/timer/stop', {}, { preserveScroll: true })}>
                        <Pause size={16} /> Parar
                    </Button>
                </div>
            )}

            <div className="flex gap-4 overflow-x-auto pb-4">
                {columns.map((status) => {
                    const list = tasks.filter((t) => t.status === status);

                    return (
                        <section
                            key={status}
                            onDragOver={(e) => {
                                e.preventDefault();
                                setOver(status);
                            }}
                            onDragLeave={() => setOver(null)}
                            onDrop={(e) => drop(e, status)}
                            className={`min-h-48 w-64 shrink-0 rounded-xl border p-3 transition 2xl:w-auto 2xl:flex-1 ${over === status ? 'border-secondary bg-secondary/10' : 'border-white/10 bg-darkBg/60'}`}
                        >
                            <h2 className="mb-3 flex items-center justify-between px-1 text-sm font-semibold">
                                {statuses[status]}
                                <span className="flex items-center gap-1">
                                    <span className="rounded-full bg-white/10 px-2 text-xs text-slate-300">{list.length}</span>
                                    <button type="button" aria-label={`Añadir tarea en ${statuses[status]}`} onClick={() => setEditing({ task: null, status })} className="rounded p-0.5 text-slate-400 hover:bg-white/10">
                                        <Plus size={14} />
                                    </button>
                                </span>
                            </h2>
                            <div className="space-y-2">
                                {list.map((t) => {
                                    const isRunning = running?.task_id === t.id;

                                    return (
                                        <article
                                            key={t.id}
                                            data-task-id={t.id}
                                            draggable
                                            onDragStart={(e) => {
                                                e.dataTransfer.setData('text/plain', String(t.id));
                                                setDragging(t.id);
                                            }}
                                            onDragEnd={() => setDragging(null)}
                                            className={`cursor-grab rounded-lg border bg-[#1a1530] p-3 text-sm active:cursor-grabbing ${dragging === t.id ? 'opacity-40' : ''} ${isRunning ? 'border-emerald-400/50' : 'border-white/10'}`}
                                        >
                                            <button type="button" onClick={() => setEditing({ task: t, status })} className="block w-full text-left font-medium hover:text-secondary">
                                                {t.title}
                                            </button>
                                            {!project_id && t.project && <p className="mt-0.5 truncate text-xs text-slate-400">{t.project}</p>}
                                            <div className="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                                <span className={`rounded-full px-2 py-0.5 ${priorityStyle[t.priority]}`}>{props.priorities[t.priority]}</span>
                                                <span className="rounded-full bg-white/5 px-2 py-0.5 text-slate-300">{props.types[t.type]}</span>
                                                {t.due_on && <span className="text-slate-400">{formatDate(t.due_on)}</span>}
                                                {t.request_number && <span className="rounded-full bg-secondary/20 px-2 py-0.5 text-sky-300">{t.request_number}</span>}
                                                {t.external_url && (
                                                    <a href={t.external_url} target="_blank" rel="noopener noreferrer" aria-label="Abrir enlace" className="text-slate-400 hover:text-white">
                                                        <ExternalLink size={12} />
                                                    </a>
                                                )}
                                            </div>
                                            <div className="mt-2 flex items-center justify-between text-xs text-slate-400">
                                                <span>
                                                    {formatMinutes(t.minutes)}
                                                    {t.estimate_minutes ? ` / ${formatMinutes(t.estimate_minutes)}` : ''}
                                                </span>
                                                {status !== 'done' &&
                                                    (isRunning ? (
                                                        <button type="button" aria-label="Parar cronómetro" onClick={() => router.post('/panel/dev/timer/stop', {}, { preserveScroll: true })} className="rounded p-1 text-emerald-300 hover:bg-white/10">
                                                            <Pause size={14} />
                                                        </button>
                                                    ) : (
                                                        <button type="button" aria-label="Empezar cronómetro" onClick={() => router.post(`/panel/dev/tasks/${t.id}/timer`, {}, { preserveScroll: true })} className="rounded p-1 hover:bg-white/10 hover:text-emerald-300">
                                                            <Play size={14} />
                                                        </button>
                                                    ))}
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        </section>
                    );
                })}
            </div>

            {editing && (
                <TaskDialog
                    task={editing.task}
                    defaults={{ status: editing.status, project: project_id ? String(project_id) : projects[0] ? String(projects[0].id) : '' }}
                    props={props}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}
