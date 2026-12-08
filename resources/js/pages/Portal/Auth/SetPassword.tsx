import AuthCard from '@/components/portal/auth-card';
import { Button, Field, Input } from '@/components/panel/ui';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type Props = { name: string; email: string; is_new: boolean; action: string };

export default function SetPassword({ name, email, is_new, action }: Props) {
    const form = useForm({ password: '', password_confirmation: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(action, { onFinish: () => form.reset() });
    };

    return (
        <AuthCard title={is_new ? `Hola, ${name}. Elige tu contraseña` : 'Elige una contraseña nueva'} onSubmit={submit}>
            <input type="email" autoComplete="username" value={email} readOnly hidden />
            <Field label="Contraseña" htmlFor="password" error={form.errors.password} hint="Mínimo 10 caracteres.">
                <Input id="password" type="password" autoComplete="new-password" autoFocus required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
            </Field>
            <Field label="Repite la contraseña" htmlFor="password_confirmation">
                <Input id="password_confirmation" type="password" autoComplete="new-password" required value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
            </Field>
            <Button type="submit" className="w-full" disabled={form.processing}>
                Guardar y entrar
            </Button>
        </AuthCard>
    );
}
