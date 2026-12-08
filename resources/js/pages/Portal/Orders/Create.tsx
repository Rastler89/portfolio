import { Button, Card, Field, Input, Textarea } from '@/components/panel/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent } from 'react';

export default function OrderCreate() {
    const form = useForm({ title: '', client_brief: '', quantity: 1, reference_url: '', due_on: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/clientes/pedidos');
    };

    return (
        <>
            <Head title="Nuevo pedido 3D · Rastler" />
            <Link href="/clientes/pedidos" className="mb-4 inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white">
                <ArrowLeft size={16} /> Pedidos
            </Link>
            <h1 className="mb-2 text-3xl font-bold">Nuevo pedido de impresión 3D</h1>
            <p className="mb-6 text-slate-400">Cuéntanos qué necesitas. Te preparamos un presupuesto y lo podrás aceptar desde aquí.</p>

            <form onSubmit={submit} className="max-w-3xl">
                <Card>
                    <div className="space-y-4">
                        <Field label="¿Qué necesitas?" htmlFor="title" error={form.errors.title}>
                            <Input id="title" autoFocus value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="Ej.: 20 llaveros con el logo de la empresa" />
                        </Field>
                        <Field label="Descripción" htmlFor="client_brief" error={form.errors.client_brief} hint="Medidas, colores, material, para qué es… Cuanto más detalle, más afinado el presupuesto.">
                            <Textarea id="client_brief" rows={6} value={form.data.client_brief} onChange={(e) => form.setData('client_brief', e.target.value)} />
                        </Field>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field label="Cantidad" htmlFor="quantity" error={form.errors.quantity}>
                                <Input id="quantity" type="number" min={1} value={form.data.quantity} onChange={(e) => form.setData('quantity', Number(e.target.value))} />
                            </Field>
                            <Field label="Fecha deseada" htmlFor="due_on" error={form.errors.due_on}>
                                <Input id="due_on" type="date" value={form.data.due_on} onChange={(e) => form.setData('due_on', e.target.value)} />
                            </Field>
                        </div>
                        <Field label="Enlace al modelo (opcional)" htmlFor="reference_url" error={form.errors.reference_url} hint="Printables, Thingiverse, MakerWorld, una carpeta compartida…">
                            <Input id="reference_url" type="url" value={form.data.reference_url} onChange={(e) => form.setData('reference_url', e.target.value)} placeholder="https://" />
                        </Field>
                    </div>
                    <div className="mt-6 flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Enviando…' : 'Pedir presupuesto'}
                        </Button>
                    </div>
                </Card>
            </form>
        </>
    );
}
