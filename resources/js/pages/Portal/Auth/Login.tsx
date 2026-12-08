import AuthCard from '@/components/portal/auth-card';
import { Button, Field, Input } from '@/components/panel/ui';
import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function Login({ status }: { status?: string | null }) {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/clientes/login', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthCard title="Área de clientes" onSubmit={submit}>
            {status && <p className="text-center text-sm text-emerald-300">{status}</p>}

            <Field label="Email" htmlFor="email" error={form.errors.email}>
                <Input id="email" type="email" autoComplete="username" autoFocus required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
            </Field>

            <Field label="Contraseña" htmlFor="password" error={form.errors.password}>
                <Input id="password" type="password" autoComplete="current-password" required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
            </Field>

            <div className="flex items-center justify-between gap-2 text-sm">
                <label className="flex items-center gap-2 text-slate-300">
                    <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} className="accent-secondary" />
                    Recordarme
                </label>
                <Link href="/clientes/recuperar" className="text-secondary hover:underline">
                    He olvidado mi contraseña
                </Link>
            </div>

            <Button type="submit" className="w-full" disabled={form.processing}>
                {form.processing ? 'Entrando…' : 'Entrar'}
            </Button>
        </AuthCard>
    );
}
