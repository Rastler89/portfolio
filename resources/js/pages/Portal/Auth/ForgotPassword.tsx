import AuthCard from '@/components/portal/auth-card';
import { Button, Field, Input } from '@/components/panel/ui';
import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function ForgotPassword() {
    const form = useForm({ email: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/clientes/recuperar');
    };

    return (
        <AuthCard title="Recuperar contraseña" onSubmit={submit}>
            <p className="text-sm text-slate-300">Escribe tu email y te enviaremos un enlace para elegir una contraseña nueva.</p>
            <Field label="Email" htmlFor="email" error={form.errors.email}>
                <Input id="email" type="email" autoComplete="username" autoFocus required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
            </Field>
            <Button type="submit" className="w-full" disabled={form.processing}>
                Enviar enlace
            </Button>
            <Link href="/clientes/login" className="block text-center text-sm text-slate-400 hover:text-white">
                Volver a entrar
            </Link>
        </AuthCard>
    );
}
