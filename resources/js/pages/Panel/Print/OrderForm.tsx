import PiecesEditor, { emptyPiece, totalsOf, type Design, type Piece } from '@/components/panel/print/pieces-editor';
import { Button, Card, Field, Input, Textarea } from '@/components/panel/ui';
import { money } from '@/lib/format';
import type { MaterialOption, PrinterOption, PrintSettings } from '@/lib/print-cost';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Send, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';

type Order = {
    id: number;
    number: string;
    title: string;
    client_id: string;
    channel: string;
    status: string;
    billing_status: string;
    payment_method: string | null;
    notes: string | null;
    ordered_at: string;
    due_on: string;
    shipping_amount: number;
    total: number;
    estimated_cost: number;
    items: Piece[];
    client_brief: string | null;
    reference_url: string | null;
    portal: {
        requested_by: { name: string; email: string } | null;
        quote_sent_at: string | null;
        quote_answered_at: string | null;
        can_send_quote: boolean;
    };
};

const dateTime = new Intl.DateTimeFormat('es-ES', { dateStyle: 'medium', timeStyle: 'short' });

type Props = {
    order: Order | null;
    printers: PrinterOption[];
    materials: MaterialOption[];
    designs: Design[];
    clients: { id: number; name: string }[];
    settings: PrintSettings;
    statuses: Record<string, string>;
    billing_statuses: Record<string, string>;
    channels: Record<string, string>;
};

const selectClass = 'w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white focus:border-secondary focus:outline-none';

function Select({ id, value, onChange, options }: { id: string; value: string; onChange: (v: string) => void; options: Record<string, string> }) {
    return (
        <select id={id} value={value} onChange={(e) => onChange(e.target.value)} className={selectClass}>
            {Object.entries(options).map(([v, l]) => (
                <option key={v} value={v}>
                    {l}
                </option>
            ))}
        </select>
    );
}

export default function OrderForm({ order, printers, materials, designs, clients, settings, statuses, billing_statuses, channels }: Props) {
    const form = useForm({
        title: order?.title ?? '',
        client_id: order?.client_id ?? '',
        channel: order?.channel ?? 'direct',
        status: order?.status ?? 'confirmed',
        billing_status: order?.billing_status ?? 'pending',
        payment_method: order?.payment_method ?? '',
        notes: order?.notes ?? '',
        ordered_at: order?.ordered_at ?? new Date().toISOString().slice(0, 10),
        due_on: order?.due_on ?? '',
        shipping_amount: order?.shipping_amount ?? 0,
        items: order?.items.length ? order.items : [emptyPiece(printers, materials, settings)],
    });
    const errors = form.errors as Record<string, string>;
    const t = totalsOf(form.data.items, printers, materials, settings, false);
    const total = t.price + Number(form.data.shipping_amount || 0);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            client_id: data.client_id || null,
            items: data.items.map((i) => ({ ...i, printer_id: i.printer_id || null, material_id: i.material_id || null, print_project_id: i.print_project_id || null })),
        }));
        if (order) form.put(`/panel/print/orders/${order.id}`, { preserveScroll: true });
        else form.post('/panel/print/orders');
    };

    return (
        <>
            <Head title={`${order ? order.number : 'Nuevo pedido'} · Rastler`} />
            <Link href="/panel/print/orders" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Pedidos
            </Link>
            <h1 className="mb-6 text-3xl font-bold">{order ? `${order.number} · ${order.title}` : 'Nuevo pedido'}</h1>

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    {order && (order.client_brief || order.portal.requested_by) && (
                        <Card title="Pedido desde el portal de clientes" className="border-secondary/40!">
                            {order.portal.requested_by && (
                                <p className="mb-3 text-sm text-slate-400">
                                    Lo pidió {order.portal.requested_by.name} ({order.portal.requested_by.email})
                                </p>
                            )}
                            {order.client_brief && <p className="text-sm whitespace-pre-line text-slate-200">{order.client_brief}</p>}
                            {order.reference_url && (
                                <a href={order.reference_url} target="_blank" rel="noreferrer" className="mt-3 inline-flex items-center gap-1 text-sm text-secondary hover:underline">
                                    Modelo de referencia <ExternalLink size={12} />
                                </a>
                            )}
                        </Card>
                    )}

                    <Card title="Pedido">
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Descripción" htmlFor="title" error={errors.title}>
                                <Input id="title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="Ej.: lámpara Pikachu para Jorge" />
                            </Field>
                            <Field label="Cliente" htmlFor="client_id" error={errors.client_id}>
                                <select id="client_id" value={form.data.client_id} onChange={(e) => form.setData('client_id', e.target.value)} className={selectClass}>
                                    <option value="">Sin cliente</option>
                                    {clients.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field label="Fecha del pedido" htmlFor="ordered_at" error={errors.ordered_at}>
                                <Input id="ordered_at" type="date" value={form.data.ordered_at} onChange={(e) => form.setData('ordered_at', e.target.value)} />
                            </Field>
                            <Field label="Entrega prevista" htmlFor="due_on" error={errors.due_on}>
                                <Input id="due_on" type="date" value={form.data.due_on} onChange={(e) => form.setData('due_on', e.target.value)} />
                            </Field>
                        </div>
                    </Card>

                    <Card title="Piezas">
                        {errors.items && <p className="mb-3 text-sm text-red-400">{errors.items}</p>}
                        <PiecesEditor pieces={form.data.items} onChange={(items) => form.setData('items', items)} printers={printers} materials={materials} designs={designs} settings={settings} errors={errors} />
                    </Card>

                    <Card title="Notas">
                        <Textarea rows={3} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <dl className="mb-4 space-y-2 text-sm">
                            <div className="flex justify-between text-slate-300">
                                <dt>Piezas</dt>
                                <dd className="tabular-nums">{money(t.price)}</dd>
                            </div>
                            <div className="flex items-center justify-between gap-4 text-slate-300">
                                <dt>Envío</dt>
                                <dd className="w-28">
                                    <Input type="number" min={0} step="0.01" value={form.data.shipping_amount} onChange={(e) => form.setData('shipping_amount', Number(e.target.value))} className="text-right" />
                                </dd>
                            </div>
                            <div className="flex justify-between border-t border-white/10 pt-2 text-lg font-bold">
                                <dt>Total</dt>
                                <dd className="tabular-nums">{money(total)}</dd>
                            </div>
                            <div className="flex justify-between text-slate-400">
                                <dt>Coste estimado</dt>
                                <dd className="tabular-nums">{money(t.cost)}</dd>
                            </div>
                            <div className={`flex justify-between ${total - t.cost >= 0 ? 'text-emerald-300' : 'text-red-300'}`}>
                                <dt>Margen</dt>
                                <dd className="tabular-nums">{money(total - t.cost)}</dd>
                            </div>
                        </dl>
                        <Button type="submit" className="w-full" disabled={form.processing}>
                            {form.processing ? 'Guardando…' : order ? 'Guardar pedido' : 'Crear pedido'}
                        </Button>
                        {form.isDirty && !form.processing && <p className="mt-2 text-center text-xs text-amber-300">Hay cambios sin guardar</p>}
                    </Card>

                    <Card title="Estado">
                        <div className="space-y-4">
                            <Field label="Producción" htmlFor="status">
                                <Select id="status" value={form.data.status} onChange={(v) => form.setData('status', v)} options={statuses} />
                            </Field>
                            <Field label="Cobro" htmlFor="billing_status">
                                <Select id="billing_status" value={form.data.billing_status} onChange={(v) => form.setData('billing_status', v)} options={billing_statuses} />
                            </Field>
                            <Field label="Canal" htmlFor="channel">
                                <Select id="channel" value={form.data.channel} onChange={(v) => form.setData('channel', v)} options={channels} />
                            </Field>
                        </div>
                    </Card>

                    {order && order.client_id && (order.portal.can_send_quote || order.portal.quote_sent_at) && (
                        <Card title="Presupuesto al cliente">
                            {order.portal.quote_answered_at ? (
                                <p className="text-sm text-slate-300">Respondido el {dateTime.format(new Date(order.portal.quote_answered_at))}.</p>
                            ) : order.portal.quote_sent_at ? (
                                <p className="mb-3 text-sm text-amber-300">Enviado el {dateTime.format(new Date(order.portal.quote_sent_at))}. Esperando respuesta del cliente.</p>
                            ) : (
                                <p className="mb-3 text-sm text-slate-400">Guarda las piezas y el precio y envíalo. El cliente lo acepta o lo rechaza desde su área.</p>
                            )}
                            {order.portal.can_send_quote && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="w-full"
                                    disabled={form.isDirty}
                                    title={form.isDirty ? 'Guarda antes los cambios' : undefined}
                                    onClick={() => router.post(`/panel/print/orders/${order.id}/send-quote`, {}, { preserveScroll: true })}
                                >
                                    <Send size={16} /> {order.portal.quote_sent_at ? 'Reenviar presupuesto' : 'Enviar presupuesto'}
                                </Button>
                            )}
                        </Card>
                    )}

                    {order && (
                        <Button
                            type="button"
                            variant="danger"
                            className="w-full"
                            onClick={() => confirm(`¿Borrar el pedido ${order.number}?`) && router.delete(`/panel/print/orders/${order.id}`)}
                        >
                            <Trash2 size={16} /> Borrar pedido
                        </Button>
                    )}
                </div>
            </form>
        </>
    );
}
