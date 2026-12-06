import { Card } from '@/components/panel/ui';
import { formatDate, money } from '@/lib/format';
import { Icon } from '@/lib/icons';
import { Head, Link, router } from '@inertiajs/react';
import { Check, ExternalLink, Lock, Plus } from 'lucide-react';

type Column = { key: string; label: string; type?: 'title' | 'link' | 'status' | 'bool' | 'image' | 'icon' | 'datetime' | 'date' | 'money' | 'color' | 'progress' | 'link_label' };
type Row = { id: number; edit_url: string; locked?: boolean } & Record<string, unknown>;

type Props = {
    labels: { plural: string; new: string; description?: string };
    columns: Column[];
    rows: Row[];
    create_url: string;
    actions?: { label: string; href: string; method?: 'post' | 'get' }[];
};

const statusLabels: Record<string, [string, string]> = {
    draft: ['Borrador', 'bg-amber-500/15 text-amber-300'],
    published: ['Publicado', 'bg-emerald-500/15 text-emerald-300'],
    archived: ['Archivado', 'bg-slate-500/20 text-slate-300'],
};

const dateFormat = new Intl.DateTimeFormat('es-ES', { dateStyle: 'medium', timeStyle: 'short' });

function Cell({ column, row }: { column: Column; row: Row }) {
    const value = row[column.key];

    switch (column.type) {
        case 'title':
            return (
                <Link href={row.edit_url} className="flex items-center gap-2 font-medium hover:text-secondary">
                    {String(value || '(sin título)')}
                    {row.locked && <Lock size={14} className="text-slate-500" aria-label="Fija" />}
                </Link>
            );
        case 'link':
            return value ? (
                <a href={String(value)} target="_blank" className="inline-flex items-center gap-1 text-slate-300 hover:text-secondary">
                    {String(value)} <ExternalLink size={12} />
                </a>
            ) : null;
        case 'status': {
            const [label, style] = statusLabels[String(value)] ?? [String(value), ''];
            return <span className={`rounded-full px-2 py-0.5 text-xs ${style}`}>{label}</span>;
        }
        case 'bool':
            return value ? <Check size={16} className="text-emerald-400" aria-label="Sí" /> : <span className="text-slate-600">—</span>;
        case 'image':
            return value ? <img src={String(value)} alt="" className="h-10 w-16 rounded object-cover" /> : <div className="h-10 w-16 rounded bg-white/5" />;
        case 'icon':
            return <Icon name={(value as string) ?? null} size={18} strokeWidth={1.5} className="text-secondary" />;
        case 'date':
            return <span className="whitespace-nowrap text-slate-300">{formatDate(value as string)}</span>;
        case 'money':
            return <span className="font-medium whitespace-nowrap tabular-nums">{money(value as number)}</span>;
        case 'color':
            return <span className="block h-5 w-5 rounded-full border border-white/20" style={{ background: (value as string) || 'transparent' }} />;
        case 'progress': {
            const p = value as { value: number; max: number; label: string };
            const pct = Math.min(100, Math.round((p.value / p.max) * 100));
            return (
                <div className="w-36">
                    <div className="mb-1 flex justify-between text-xs text-slate-300">
                        <span>{p.label}</span>
                        <span>{pct} %</span>
                    </div>
                    <div className="h-1.5 rounded-full bg-white/10">
                        <div className={`h-1.5 rounded-full ${pct < 20 ? 'bg-red-400' : 'bg-emerald-400'}`} style={{ width: `${pct}%` }} />
                    </div>
                </div>
            );
        }
        case 'link_label': {
            const l = value as { href: string; label: string };
            return (
                <Link href={l.href} className="text-sm text-secondary hover:underline">
                    {l.label}
                </Link>
            );
        }
        case 'datetime':
            return <span className="text-slate-400">{value ? dateFormat.format(new Date(String(value))) : '—'}</span>;
        default:
            return <span className="text-slate-300">{String(value ?? '')}</span>;
    }
}

export default function CrudIndex({ labels, columns, rows, create_url, actions = [] }: Props) {
    return (
        <>
            <Head title={`${labels.plural} · Rastler`} />
            <div className="mb-6 flex items-center justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold">{labels.plural}</h1>
                    {labels.description && <p className="text-slate-400">{labels.description}</p>}
                </div>
                <div className="flex shrink-0 flex-wrap gap-2">
                {actions.map((a) => (
                    <button
                        key={a.href}
                        type="button"
                        onClick={() => (a.method === 'post' ? router.post(a.href, {}, { preserveScroll: true }) : router.get(a.href))}
                        className="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/10"
                    >
                        {a.label}
                    </button>
                ))}
                <Link
                    href={create_url}
                    className="inline-flex shrink-0 items-center gap-2 rounded-lg bg-secondary px-4 py-2 text-sm font-medium text-white transition hover:bg-secondary/85"
                >
                    <Plus size={16} /> {labels.new}
                </Link>
                </div>
            </div>

            <Card className="overflow-x-auto p-0!">
                {rows.length === 0 ? (
                    <p className="p-8 text-center text-slate-400">Todavía no hay nada. Crea el primero con «{labels.new}».</p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-white/10 text-xs text-slate-400 uppercase">
                            <tr>
                                {columns.map((c) => (
                                    <th key={c.key} className="px-6 py-3 font-medium">
                                        {c.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-white/5">
                            {rows.map((row) => (
                                <tr key={row.id} className="hover:bg-white/5">
                                    {columns.map((c) => (
                                        <td key={c.key} className="px-6 py-3">
                                            <Cell column={c} row={row} />
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </Card>
        </>
    );
}
