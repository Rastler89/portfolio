import { Button, Card, Field, Input, Textarea } from '@/components/panel/ui';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';

type EditablePage = {
    id: number;
    title: string;
    slug: string | null;
    path: string;
    template: string;
    is_system: boolean;
    body: string | null;
    status: 'draft' | 'published' | 'archived';
    seo_title: string | null;
    seo_description: string | null;
    noindex: boolean;
};

const slugify = (value: string) =>
    value
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

export default function PageForm({ page }: { page: EditablePage | null }) {
    const isNew = page === null;
    const isSystem = page?.is_system ?? false;

    const form = useForm({
        title: page?.title ?? '',
        slug: page?.slug ?? '',
        body: page?.body ?? '',
        status: page?.status ?? 'draft',
        seo_title: page?.seo_title ?? '',
        seo_description: page?.seo_description ?? '',
        noindex: page?.noindex ?? false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (isNew) {
            form.post('/panel/pages');
        } else {
            form.put(`/panel/pages/${page.id}`, { preserveScroll: true });
        }
    };

    const destroy = () => {
        if (page && confirm(`¿Borrar la página «${page.title}»? Dejará de verse en la web.`)) {
            router.delete(`/panel/pages/${page.id}`);
        }
    };

    const slugPreview = isSystem ? page?.path : `/${form.data.slug || slugify(form.data.title) || '…'}`;

    return (
        <>
            <Head title={`${isNew ? 'Nueva página' : page.title} · Rastler`} />
            <Link href="/panel/pages" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Páginas
            </Link>
            <div className="mb-6 flex items-center justify-between gap-4">
                <h1 className="text-3xl font-bold">{isNew ? 'Nueva página' : page.title}</h1>
                {!isNew && (
                    <a href={page.path} target="_blank" className="inline-flex items-center gap-1 text-sm text-slate-300 hover:text-secondary">
                        Ver en la web <ExternalLink size={14} />
                    </a>
                )}
            </div>

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <Card title="Contenido">
                        <div className="space-y-5">
                            <Field label="Título" htmlFor="title" error={form.errors.title}>
                                <Input id="title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                            </Field>

                            {isSystem ? (
                                <p className="rounded-lg border border-white/10 bg-white/5 px-4 py-3 text-sm text-slate-300">
                                    Es una página fija de la web ({page?.path}): su diseño está en el código. Desde aquí se edita su título y su SEO.
                                </p>
                            ) : (
                                <>
                                    <Field label="URL" htmlFor="slug" error={form.errors.slug} hint={`Se verá en ${slugPreview}. Si la dejas vacía se genera desde el título.`}>
                                        <div className="flex items-center rounded-lg border border-white/10 bg-white/5 focus-within:border-secondary">
                                            <span className="pl-3 text-slate-500">/</span>
                                            <input
                                                id="slug"
                                                value={form.data.slug}
                                                onChange={(e) => form.setData('slug', e.target.value)}
                                                placeholder={slugify(form.data.title)}
                                                className="w-full bg-transparent px-1 py-2 text-white focus:outline-none"
                                            />
                                        </div>
                                    </Field>

                                    <Field label="Contenido" htmlFor="body" error={form.errors.body} hint="Markdown: ## Título, **negrita**, [enlace](https://…), listas con -">
                                        <Textarea id="body" rows={18} value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} className="font-mono text-sm" />
                                    </Field>
                                </>
                            )}
                        </div>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card title="Publicación">
                        <div className="space-y-4">
                            {isSystem ? (
                                <p className="text-sm text-slate-300">Siempre publicada.</p>
                            ) : (
                                <Field label="Estado" htmlFor="status" error={form.errors.status}>
                                    <select
                                        id="status"
                                        value={form.data.status}
                                        onChange={(e) => form.setData('status', e.target.value as EditablePage['status'])}
                                        className="w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white focus:border-secondary focus:outline-none"
                                    >
                                        <option value="draft">Borrador (no se ve en la web)</option>
                                        <option value="published">Publicada</option>
                                        <option value="archived">Archivada</option>
                                    </select>
                                </Field>
                            )}
                            <Button type="submit" className="w-full" disabled={form.processing}>
                                {form.processing ? 'Guardando…' : isNew ? 'Crear página' : 'Guardar cambios'}
                            </Button>
                            {form.recentlySuccessful && <p className="text-center text-sm text-emerald-300">Guardado</p>}
                            {!isNew && !isSystem && (
                                <Button type="button" variant="danger" className="w-full" onClick={destroy}>
                                    <Trash2 size={16} /> Borrar página
                                </Button>
                            )}
                        </div>
                    </Card>

                    <Card title="SEO">
                        <div className="space-y-4">
                            <Field
                                label="Título SEO"
                                htmlFor="seo_title"
                                error={form.errors.seo_title}
                                hint={`${form.data.seo_title.length}/70 · vacío = usa el título`}
                            >
                                <Input id="seo_title" maxLength={70} value={form.data.seo_title} onChange={(e) => form.setData('seo_title', e.target.value)} />
                            </Field>
                            <Field
                                label="Descripción SEO"
                                htmlFor="seo_description"
                                error={form.errors.seo_description}
                                hint={`${form.data.seo_description.length}/160 · vacío = inicio del contenido`}
                            >
                                <Textarea
                                    id="seo_description"
                                    rows={3}
                                    maxLength={160}
                                    value={form.data.seo_description}
                                    onChange={(e) => form.setData('seo_description', e.target.value)}
                                />
                            </Field>
                            <label className="flex items-center gap-2 text-sm text-slate-300">
                                <input type="checkbox" checked={form.data.noindex} onChange={(e) => form.setData('noindex', e.target.checked)} className="accent-secondary" />
                                Ocultar a los buscadores (noindex)
                            </label>
                        </div>
                    </Card>
                </div>
            </form>
        </>
    );
}
