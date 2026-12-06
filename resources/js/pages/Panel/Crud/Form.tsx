import FieldRenderer from '@/components/panel/fields/field-renderer';
import type { CardSchema, FieldSchema } from '@/components/panel/fields/types';
import { Button, Card } from '@/components/panel/ui';
import { getPath, setPath } from '@/lib/paths';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';

type Props = {
    labels: { plural: string; singular: string };
    title: string;
    cards: CardSchema[];
    values: Record<string, unknown>;
    action: string;
    method: 'post' | 'put';
    index_url: string | null;
    delete_url: string | null;
    public_url: string | null;
};

/** Las imágenes viajan como {id, url} en el formulario y como id al guardar. */
function serialize(cards: CardSchema[], data: Record<string, unknown>): Record<string, unknown> {
    let result = data;
    const imageFields = cards.flatMap((card) => card.fields).filter((f: FieldSchema) => f.type === 'image');

    for (const field of imageFields) {
        const value = getPath(result, field.name) as { id?: number } | null;
        result = setPath(result, field.name, value?.id ?? null);
    }

    return result;
}

export default function CrudForm({ labels, title, cards, values, action, method, index_url, delete_url, public_url }: Props) {
    const form = useForm<Record<string, any>>(values) // eslint-disable-line @typescript-eslint/no-explicit-any;
    const errors = form.errors as Record<string, string>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => serialize(cards, data));
        form.submit(method, action, { preserveScroll: true });
    };

    const destroy = () => {
        if (delete_url && confirm(`¿Borrar «${title}»? No se puede deshacer.`)) {
            router.delete(delete_url);
        }
    };

    const renderCard = (card: CardSchema) => (
        <Card key={card.title} title={card.title}>
            <div className="space-y-5">
                {card.fields.map((field) => (
                    <FieldRenderer
                        key={field.name}
                        field={field}
                        id={field.name.replace(/\./g, '-')}
                        value={getPath(form.data, field.name)}
                        error={errors[field.name]}
                        errors={errors}
                        errorKey={field.name}
                        onChange={(value) => form.setData((data: Record<string, unknown>) => setPath(data, field.name, value))}
                    />
                ))}
            </div>
        </Card>
    );

    const main = cards.filter((c) => !c.side);
    const side = cards.filter((c) => c.side);
    const hasErrors = Object.keys(errors).length > 0;

    return (
        <>
            <Head title={`${title} · Rastler`} />
            {index_url && (
                <Link href={index_url} className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                    <ArrowLeft size={16} /> {labels.plural}
                </Link>
            )}
            <div className="mb-6 flex items-center justify-between gap-4">
                <h1 className="text-3xl font-bold">{title}</h1>
                {public_url && (
                    <a href={public_url} target="_blank" className="inline-flex items-center gap-1 text-sm text-slate-300 hover:text-secondary">
                        Ver en la web <ExternalLink size={14} />
                    </a>
                )}
            </div>

            {hasErrors && (
                <div className="mb-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">Revisa los campos marcados en rojo.</div>
            )}

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">{main.map(renderCard)}</div>
                <div className="space-y-6">
                    <Card>
                        <div className="space-y-3">
                            <Button type="submit" className="w-full" disabled={form.processing}>
                                {form.processing ? 'Guardando…' : method === 'post' ? 'Crear' : 'Guardar cambios'}
                            </Button>
                            {form.recentlySuccessful && <p className="text-center text-sm text-emerald-300">Guardado</p>}
                            {form.isDirty && !form.processing && <p className="text-center text-xs text-amber-300">Hay cambios sin guardar</p>}
                            {delete_url && (
                                <Button type="button" variant="danger" className="w-full" onClick={destroy}>
                                    <Trash2 size={16} /> Borrar
                                </Button>
                            )}
                        </div>
                    </Card>
                    {side.map(renderCard)}
                </div>
            </form>
        </>
    );
}
