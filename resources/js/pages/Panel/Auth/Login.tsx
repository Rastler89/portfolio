import { Button, Field, Input } from '@/components/panel/ui';
import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function Login({ status }: { status?: string | null }) {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/panel/login', {
            onFinish: () => form.reset('password'),
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-[#1a1530] bg-gradient-cover px-4">
            <Head title="Entrar · Rastler">
                <meta head-key="robots" name="robots" content="noindex,nofollow" />
            </Head>
            <form onSubmit={submit} className="w-full max-w-sm space-y-5 rounded-2xl border border-white/10 bg-darkBg/90 p-8 shadow-2xl">
                <h1 className="text-center text-3xl font-bold">
                    Rastler <span className="text-secondary">Panel</span>
                </h1>

                {status && <p className="text-center text-sm text-emerald-300">{status}</p>}

                <Field label="Email" htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        required
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                    />
                </Field>

                <Field label="Contraseña" htmlFor="password" error={form.errors.password}>
                    <Input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        required
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                    />
                </Field>

                <label className="flex items-center gap-2 text-sm text-slate-300">
                    <input
                        type="checkbox"
                        checked={form.data.remember}
                        onChange={(e) => form.setData('remember', e.target.checked)}
                        className="rounded border-white/20 bg-white/5 accent-secondary"
                    />
                    Mantener la sesión iniciada
                </label>

                <Button type="submit" className="w-full" disabled={form.processing}>
                    {form.processing ? 'Entrando…' : 'Entrar'}
                </Button>
            </form>
        </div>
    );
}
