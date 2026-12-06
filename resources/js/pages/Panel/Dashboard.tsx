import { Card } from '@/components/panel/ui';
import { Head, Link, usePage } from '@inertiajs/react';

type Props = {
    stats: { pages: number; projects: number; services: number };
};

export default function Dashboard({ stats }: Props) {
    const { auth } = usePage().props;

    const items = [
        { label: 'Páginas', value: stats.pages, href: '/panel/pages' },
        { label: 'Proyectos publicados', value: stats.projects },
        { label: 'Servicios publicados', value: stats.services },
    ];

    return (
        <>
            <Head title="Escritorio · Rastler" />
            <h1 className="mb-1 text-3xl font-bold">Hola, {auth.user?.name}</h1>
            <p className="mb-8 text-slate-400">Este es el panel de Rastler. Desde aquí gestionarás la web, Impresión 3D, Desarrollo Web y la facturación.</p>
            <div className="grid gap-4 md:grid-cols-3">
                {items.map((item) => (
                    <Card key={item.label}>
                        <p className="text-sm text-slate-400">{item.label}</p>
                        <p className="mt-1 text-4xl font-extrabold text-secondary">{item.value}</p>
                        {item.href && (
                            <Link href={item.href} className="mt-3 inline-block text-sm text-slate-300 underline-offset-4 hover:underline">
                                Gestionar
                            </Link>
                        )}
                    </Card>
                ))}
            </div>
        </>
    );
}
