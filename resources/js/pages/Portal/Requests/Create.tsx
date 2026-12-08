import { Button, Card, Field, Input, Textarea } from '@/components/panel/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent } from 'react';

const selectClass = 'w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white focus:border-secondary focus:outline-none';

export default function RequestCreate({ projects, priorities }: { projects: { id: number; name: string }[]; priorities: Record<string, string> }) {
    const form = useForm({ title: '', description: '', dev_project_id: projects.length === 1 ? String(projects[0].id) : '', priority: 'medium', desired_due_on: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, dev_project_id: d.dev_project_id || null, desired_due_on: d.desired_due_on || null }));
        form.post('/clientes/solicitudes');
    };

    return (
        <>
            <Head title="Nueva solicitud · Rastler" />
            <Link href="/clientes/solicitudes" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Solicitudes
            </Link>
            <h1 className="mb-2 text-3xl font-bold">Nueva solicitud</h1>
            <p className="mb-6 text-slate-400">Explícanos qué necesitas. La revisamos, te respondemos aquí y la dividimos en tareas que podrás seguir.</p>

            <form onSubmit={submit} className="max-w-3xl">
                <Card>
                    <div className="space-y-4">
                        <Field label="Título" htmlFor="title" error={form.errors.title}>
                            <Input id="title" autoFocus value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="Ej.: Añadir un formulario de reservas" />
                        </Field>
                        <Field label="Descripción" htmlFor="description" error={form.errors.description} hint="Qué quieres conseguir, en qué páginas, ejemplos que te gusten…">
                            <Textarea id="description" rows={8} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                        </Field>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field label="Proyecto" htmlFor="dev_project_id" error={form.errors.dev_project_id}>
                                <select id="dev_project_id" value={form.data.dev_project_id} onChange={(e) => form.setData('dev_project_id', e.target.value)} className={selectClass}>
                                    <option value="">Algo nuevo / no lo sé</option>
                                    {projects.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field label="Prioridad" htmlFor="priority" error={form.errors.priority}>
                                <select id="priority" value={form.data.priority} onChange={(e) => form.setData('priority', e.target.value)} className={selectClass}>
                                    {Object.entries(priorities).map(([v, l]) => (
                                        <option key={v} value={v}>
                                            {l}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field label="Fecha deseada" htmlFor="desired_due_on" error={form.errors.desired_due_on}>
                                <Input id="desired_due_on" type="date" value={form.data.desired_due_on} onChange={(e) => form.setData('desired_due_on', e.target.value)} />
                            </Field>
                        </div>
                    </div>
                    <div className="mt-6 flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Enviando…' : 'Enviar solicitud'}
                        </Button>
                    </div>
                </Card>
            </form>
        </>
    );
}
