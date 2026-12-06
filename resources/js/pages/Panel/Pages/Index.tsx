import { Card } from '@/components/panel/ui';
import { Head, Link } from '@inertiajs/react';
import { ExternalLink, Lock, Plus } from 'lucide-react';

type PageRow = {
    id: number;
    title: string;
    path: string;
    template: string;
    is_system: boolean;
    status: 'draft' | 'published' | 'archived';
    updated_at: string | null;
};

export const statusLabels: Record<PageRow['status'], string> = {
    draft: 'Borrador',
    published: 'Publicada',
    archived: 'Archivada',
};

const statusStyles: Record<PageRow['status'], string> = {
    draft: 'bg-amber-500/15 text-amber-300',
    published: 'bg-emerald-500/15 text-emerald-300',
    archived: 'bg-slate-500/20 text-slate-300',
};

const dateFormat = new Intl.DateTimeFormat('es-ES', { dateStyle: 'medium', timeStyle: 'short' });

export default function PagesIndex({ pages }: { pages: PageRow[] }) {
    return (
        <>
            <Head title="Páginas · Rastler" />
            <div className="mb-6 flex items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">Páginas</h1>
                    <p className="text-slate-400">Las páginas fijas de la web y las que crees nuevas.</p>
                </div>
                <Link
                    href="/panel/pages/create"
                    className="inline-flex items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium text-white transition hover:bg-secondary/85"
                >
                    <Plus size={16} /> Nueva página
                </Link>
            </div>

            <Card className="overflow-x-auto p-0!">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                        <tr>
                            <th className="px-6 py-3 font-medium">Título</th>
                            <th className="px-6 py-3 font-medium">URL</th>
                            <th className="px-6 py-3 font-medium">Estado</th>
                            <th className="px-6 py-3 font-medium">Actualizada</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-white/5">
                        {pages.map((page) => (
                            <tr key={page.id} className="hover:bg-white/5">
                                <td className="px-6 py-3">
                                    <Link href={`/panel/pages/${page.id}/edit`} className="flex items-center gap-2 font-medium hover:text-secondary">
                                        {page.title || '(sin título)'}
                                        {page.is_system && <Lock size={14} className="text-slate-500" aria-label="Página fija de la web" />}
                                    </Link>
                                </td>
                                <td className="px-6 py-3">
                                    <a href={page.path} target="_blank" className="inline-flex items-center gap-1 text-slate-300 hover:text-secondary">
                                        {page.path} <ExternalLink size={12} />
                                    </a>
                                </td>
                                <td className="px-6 py-3">
                                    <span className={`rounded-full px-2 py-0.5 text-xs ${statusStyles[page.status]}`}>{statusLabels[page.status]}</span>
                                </td>
                                <td className="px-6 py-3 text-slate-400">{page.updated_at ? dateFormat.format(new Date(page.updated_at)) : '—'}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Card>
        </>
    );
}
