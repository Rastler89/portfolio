import { Card } from '@/components/panel/ui';
import { taskStyles } from '@/components/portal/badges';
import { formatDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';

type Task = { id: number; title: string; type: string; status: string; due_on: string | null; completed_at: string | null; request: { uuid: string; number: string } | null };

type Project = {
    uuid: string;
    code: string;
    name: string;
    status: string;
    is_closed: boolean;
    due_on: string | null;
    production_url: string | null;
    staging_url: string | null;
    progress: { done: number; total: number };
    tasks: Task[];
};

export default function ProjectsIndex({ projects, statuses }: { projects: Project[]; statuses: Record<string, string> }) {
    return (
        <>
            <Head title="Proyectos web · Rastler" />
            <div className="mb-6">
                <h1 className="text-3xl font-bold">Proyectos web</h1>
                <p className="text-slate-400">El estado de cada tarea, tal y como la tenemos en nuestro tablero.</p>
            </div>

            {projects.length === 0 && (
                <Card>
                    <p className="text-center text-slate-400">
                        Todavía no tienes proyectos web. Si necesitas algo,{' '}
                        <Link href="/clientes/solicitudes/nueva" className="text-secondary hover:underline">
                            envíanos una solicitud
                        </Link>
                        .
                    </p>
                </Card>
            )}

            <div className="space-y-6">
                {projects.map((p) => {
                    const pct = p.progress.total ? Math.round((p.progress.done / p.progress.total) * 100) : 0;

                    return (
                        <Card key={p.uuid} className={p.is_closed ? 'opacity-70' : ''}>
                            <header className="mb-4 flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <h2 className="text-xl font-semibold">{p.name}</h2>
                                    <p className="text-sm text-slate-400">
                                        {p.code} · {p.status}
                                        {p.due_on ? ` · entrega ${formatDate(p.due_on)}` : ''}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-3 text-sm">
                                    {p.staging_url && (
                                        <a href={p.staging_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-secondary hover:underline">
                                            Versión de pruebas <ExternalLink size={12} />
                                        </a>
                                    )}
                                    {p.production_url && (
                                        <a href={p.production_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-secondary hover:underline">
                                            Web publicada <ExternalLink size={12} />
                                        </a>
                                    )}
                                </div>
                            </header>

                            {p.progress.total > 0 && (
                                <div className="mb-5">
                                    <div className="mb-1 flex justify-between text-xs text-slate-400">
                                        <span>
                                            {p.progress.done} de {p.progress.total} tareas hechas
                                        </span>
                                        <span>{pct} %</span>
                                    </div>
                                    <div className="h-2 rounded-full bg-white/10">
                                        <div className="h-2 rounded-full bg-secondary" style={{ width: `${pct}%` }} />
                                    </div>
                                </div>
                            )}

                            {p.tasks.length === 0 ? (
                                <p className="text-sm text-slate-400">Aún no hay tareas en este proyecto.</p>
                            ) : (
                                <div className="grid auto-cols-fr gap-4 md:grid-flow-col">
                                    {Object.entries(statuses).map(([key, label]) => {
                                        const tasks = p.tasks.filter((t) => t.status === key);
                                        // «Ideas» solo aparece si hay algo en ella.
                                        if (key === 'backlog' && tasks.length === 0) return null;

                                        return (
                                            <section key={key} className="rounded-lg bg-white/[0.03] p-3">
                                                <h3 className="mb-2 flex items-center justify-between text-xs font-semibold text-slate-300 uppercase">
                                                    <span className={`rounded-full px-2 py-0.5 ${taskStyles[key]}`}>{label}</span>
                                                    <span className="text-slate-500">{tasks.length}</span>
                                                </h3>
                                                <ul className="space-y-2">
                                                    {tasks.map((t) => (
                                                        <li key={t.id} className="rounded-md border border-white/10 bg-[#1a1530] p-2 text-sm">
                                                            <p>{t.title}</p>
                                                            <p className="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-slate-400">
                                                                <span>{t.type}</span>
                                                                {t.status === 'done' && t.completed_at ? <span>hecha {formatDate(t.completed_at)}</span> : t.due_on && <span>para {formatDate(t.due_on)}</span>}
                                                                {t.request && (
                                                                    <Link href={`/clientes/solicitudes/${t.request.uuid}`} className="text-secondary hover:underline">
                                                                        {t.request.number}
                                                                    </Link>
                                                                )}
                                                            </p>
                                                        </li>
                                                    ))}
                                                </ul>
                                            </section>
                                        );
                                    })}
                                </div>
                            )}
                        </Card>
                    );
                })}
            </div>
        </>
    );
}
