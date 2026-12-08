import { Head } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

/**
 * Tarjeta centrada de las pantallas de acceso del portal.
 */
export default function AuthCard({ title, onSubmit, children }: { title: string; onSubmit: (e: FormEvent) => void; children: ReactNode }) {
    return (
        <div className="flex min-h-screen items-center justify-center bg-[#1a1530] bg-gradient-cover px-4 text-white">
            <Head title={`${title} · Rastler`}>
                <meta head-key="robots" name="robots" content="noindex,nofollow" />
            </Head>
            <form onSubmit={onSubmit} className="w-full max-w-sm space-y-5 rounded-2xl border border-white/10 bg-darkBg/90 p-8 shadow-2xl">
                <div className="text-center">
                    <h1 className="text-3xl font-bold">
                        Rastler <span className="text-secondary">Clientes</span>
                    </h1>
                    <p className="mt-1 text-sm text-slate-400">{title}</p>
                </div>
                {children}
            </form>
        </div>
    );
}
