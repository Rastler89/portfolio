import { Button, Card, Field, Input } from '@/components/panel/ui';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Copy, Mail, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';

type PortalUser = { id: number; name: string; email: string; is_active: boolean; has_password: boolean; invited_at: string | null; last_login_at: string | null };

type Props = {
    client: { id: number; name: string; email: string | null };
    users: PortalUser[];
    invite_link: { name: string; url: string } | null;
    portal_url: string;
};

const dateTime = new Intl.DateTimeFormat('es-ES', { dateStyle: 'medium', timeStyle: 'short' });
const when = (v: string | null) => (v ? dateTime.format(new Date(v)) : '—');

export default function ClientPortal({ client, users, invite_link, portal_url }: Props) {
    const form = useForm({ name: users.length ? '' : client.name, email: users.length ? '' : (client.email ?? '') });
    const [copied, setCopied] = useState(false);
    const base = `/panel/clients/${client.id}/portal`;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(base, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const copy = async (text: string) => {
        await navigator.clipboard.writeText(text);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <>
            <Head title={`Portal · ${client.name} · Rastler`} />
            <Link href={`/panel/clients/${client.id}/edit`} className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> {client.name}
            </Link>
            <h1 className="text-3xl font-bold">Acceso al portal de clientes</h1>
            <p className="mb-6 text-slate-400">
                Las personas de {client.name} que pueden entrar en{' '}
                <a href={portal_url} target="_blank" rel="noreferrer" className="text-secondary hover:underline">
                    {portal_url}
                </a>{' '}
                para hacer pedidos, ver sus proyectos y enviar solicitudes.
            </p>

            {invite_link && (
                <div className="mb-6 rounded-lg border border-secondary/40 bg-secondary/10 p-4 text-sm">
                    <p className="mb-2">
                        Enlace de acceso de <strong>{invite_link.name}</strong> (caduca en 3 días). Se ha enviado por email; si lo prefieres, cópialo y mándaselo tú.
                    </p>
                    <div className="flex gap-2">
                        <Input readOnly value={invite_link.url} onFocus={(e) => e.target.select()} className="font-mono text-xs" />
                        <Button type="button" variant="ghost" onClick={() => copy(invite_link.url)}>
                            <Copy size={14} /> {copied ? 'Copiado' : 'Copiar'}
                        </Button>
                    </div>
                </div>
            )}

            <div className="grid gap-6 xl:grid-cols-3">
                <Card title="Personas con acceso" className="overflow-x-auto xl:col-span-2">
                    {users.length === 0 ? (
                        <p className="text-sm text-slate-400">Nadie de este cliente tiene acceso todavía.</p>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                                <tr>
                                    <th className="py-2 pr-4 font-medium">Persona</th>
                                    <th className="py-2 pr-4 font-medium">Estado</th>
                                    <th className="py-2 pr-4 font-medium">Última entrada</th>
                                    <th className="py-2 font-medium" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-white/5">
                                {users.map((u) => (
                                    <tr key={u.id}>
                                        <td className="py-3 pr-4">
                                            <p className="font-medium">{u.name}</p>
                                            <p className="text-xs text-slate-400">{u.email}</p>
                                        </td>
                                        <td className="py-3 pr-4 text-xs">
                                            {!u.is_active ? (
                                                <span className="rounded-full bg-red-500/15 px-2 py-0.5 text-red-300">Bloqueado</span>
                                            ) : u.has_password ? (
                                                <span className="rounded-full bg-emerald-500/15 px-2 py-0.5 text-emerald-300">Activo</span>
                                            ) : (
                                                <span className="rounded-full bg-amber-500/15 px-2 py-0.5 text-amber-300">Invitado {when(u.invited_at)}</span>
                                            )}
                                        </td>
                                        <td className="py-3 pr-4 text-slate-400">{when(u.last_login_at)}</td>
                                        <td className="py-3">
                                            <div className="flex justify-end gap-1">
                                                {u.is_active && (
                                                    <Button type="button" variant="ghost" className="px-2! py-1! text-xs" onClick={() => router.post(`${base}/${u.id}/invite`, {}, { preserveScroll: true })}>
                                                        <Mail size={14} /> {u.has_password ? 'Enlace de contraseña' : 'Reenviar invitación'}
                                                    </Button>
                                                )}
                                                <Button type="button" variant="ghost" className="px-2! py-1! text-xs" onClick={() => router.patch(`${base}/${u.id}/toggle`, {}, { preserveScroll: true })}>
                                                    {u.is_active ? 'Bloquear' : 'Desbloquear'}
                                                </Button>
                                                <button
                                                    type="button"
                                                    aria-label={`Quitar acceso a ${u.name}`}
                                                    onClick={() => confirm(`¿Quitar el acceso de ${u.name}?`) && router.delete(`${base}/${u.id}`, { preserveScroll: true })}
                                                    className="rounded p-1.5 text-slate-400 hover:bg-white/10 hover:text-red-300"
                                                >
                                                    <Trash2 size={14} />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </Card>

                <Card title="Dar acceso">
                    <form onSubmit={submit} className="space-y-4">
                        <Field label="Nombre" htmlFor="name" error={form.errors.name}>
                            <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </Field>
                        <Field label="Email" htmlFor="email" error={form.errors.email}>
                            <Input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                        </Field>
                        <Button type="submit" className="w-full" disabled={form.processing}>
                            Crear acceso y enviar invitación
                        </Button>
                    </form>
                </Card>
            </div>
        </>
    );
}
