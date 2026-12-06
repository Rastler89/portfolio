import PiecesEditor, { emptyPiece, totalsOf, type Design, type Piece } from '@/components/panel/print/pieces-editor';
import { Button, Card, Field, Input } from '@/components/panel/ui';
import { formatMinutes, money, num } from '@/lib/format';
import type { MaterialOption, PrinterOption, PrintSettings } from '@/lib/print-cost';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

type Props = {
    printers: PrinterOption[];
    materials: MaterialOption[];
    designs: Design[];
    clients: { id: number; name: string }[];
    settings: PrintSettings;
};

const settingFields: { key: keyof PrintSettings; label: string; step: string }[] = [
    { key: 'electricity_kwh_price', label: 'Luz (€/kWh)', step: '0.001' },
    { key: 'error_rate', label: 'Margen de error (%)', step: '1' },
    { key: 'profit_multiplier', label: 'Ganancia (×)', step: '0.1' },
    { key: 'consumables_markup', label: 'Recargo insumos (%)', step: '1' },
];

export default function Calculator({ printers, materials, designs, clients, settings: initialSettings }: Props) {
    const [settings, setSettings] = useState(initialSettings);
    const [pieces, setPieces] = useState<Piece[]>([emptyPiece(printers, materials, initialSettings)]);
    const [title, setTitle] = useState('');
    const [clientId, setClientId] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [saving, setSaving] = useState(false);

    const t = totalsOf(pieces, printers, materials, settings, true);
    const settingsDirty = settingFields.some(({ key }) => settings[key] !== initialSettings[key]);

    const createOrder = () => {
        setSaving(true);
        router.post(
            '/panel/print/orders',
            {
                title: title || pieces.map((p) => p.description).join(', '),
                client_id: clientId || null,
                channel: 'direct',
                status: 'quote',
                billing_status: 'pending',
                ordered_at: new Date().toISOString().slice(0, 10),
                items: pieces.map((p) => ({
                    ...p,
                    unit_price: totalsOf([{ ...p, quantity: 1 }], printers, materials, settings, true).price,
                    printer_id: p.printer_id || null,
                    material_id: p.material_id || null,
                    print_project_id: p.print_project_id || null,
                })),
            },
            { onError: (e) => setErrors(e), onFinish: () => setSaving(false) },
        );
    };

    return (
        <>
            <Head title="Calculadora · Rastler" />
            <h1 className="mb-1 text-3xl font-bold">Calculadora</h1>
            <p className="mb-6 text-slate-400">Coste real y precio de venta de una o varias piezas. Desde aquí puedes crear el presupuesto.</p>

            {!printers.length && (
                <div className="mb-6 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                    Aún no tienes impresoras: <a href="/panel/print/printers/create" className="underline">añade la tuya</a> para calcular luz y desgaste.
                    {!materials.length && (
                        <>
                            {' '}
                            Y <a href="/panel/print/materials/create" className="underline">un filamento</a> para el material.
                        </>
                    )}
                </div>
            )}

            <div className="grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <Card
                        title="Parámetros"
                        actions={
                            settingsDirty && (
                                <Button type="button" variant="ghost" onClick={() => router.put('/panel/print/settings', settings, { preserveScroll: true })}>
                                    Guardar como predeterminados
                                </Button>
                            )
                        }
                    >
                        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                            {settingFields.map(({ key, label, step }) => (
                                <Field key={key} label={label} htmlFor={key}>
                                    <Input id={key} type="number" min={0} step={step} value={settings[key]} onChange={(e) => setSettings({ ...settings, [key]: Number(e.target.value) })} />
                                </Field>
                            ))}
                        </div>
                    </Card>

                    <Card title="Piezas">
                        <PiecesEditor pieces={pieces} onChange={setPieces} printers={printers} materials={materials} designs={designs} settings={settings} errors={errors} autoPrice />
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card title="Resultado" className="xl:sticky xl:top-6">
                        <dl className="space-y-2 text-sm">
                            {[
                                ['Material', t.material],
                                ['Electricidad', t.electricity],
                                ['Desgaste de la máquina', t.wear],
                                ['Margen de error', t.error],
                                [`Insumos (+${settings.consumables_markup} %)`, t.consumables],
                            ].map(([label, value]) => (
                                <div key={label as string} className="flex justify-between text-slate-300">
                                    <dt>{label}</dt>
                                    <dd className="tabular-nums">{money(value as number)}</dd>
                                </div>
                            ))}
                            <div className="flex justify-between border-t border-white/10 pt-2 font-semibold">
                                <dt>Coste total</dt>
                                <dd className="tabular-nums">{money(t.cost)}</dd>
                            </div>
                        </dl>
                        <div className="mt-4 rounded-xl border border-emerald-400/40 bg-gradient-to-br from-emerald-900/40 to-slate-900/40 p-4 text-center">
                            <p className="text-xs tracking-wide text-slate-300 uppercase">Precio de venta</p>
                            <p className="text-3xl font-extrabold text-emerald-300 tabular-nums">{money(t.price)}</p>
                            <p className="mt-1 text-xs text-slate-400">
                                {t.units} pieza{t.units === 1 ? '' : 's'} · {formatMinutes(t.minutes)} · {num(t.grams)} g
                            </p>
                            {t.units > 1 && <p className="text-xs text-slate-400">Media por pieza: {money(t.price / t.units)}</p>}
                        </div>

                        <div className="mt-6 space-y-3 border-t border-white/10 pt-4">
                            <p className="text-sm font-medium">Crear presupuesto</p>
                            <Field label="Descripción del pedido" htmlFor="title" error={errors.title}>
                                <Input id="title" value={title} onChange={(e) => setTitle(e.target.value)} placeholder="Ej.: lámpara Pikachu para Jorge" />
                            </Field>
                            <Field label="Cliente" htmlFor="client">
                                <select id="client" value={clientId} onChange={(e) => setClientId(e.target.value)} className="w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white">
                                    <option value="">Sin cliente</option>
                                    {clients.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            {errors.items && <p className="text-sm text-red-400">{errors.items}</p>}
                            <Button type="button" className="w-full" onClick={createOrder} disabled={saving}>
                                {saving ? 'Creando…' : 'Crear presupuesto con estas piezas'}
                            </Button>
                        </div>
                    </Card>
                </div>
            </div>
        </>
    );
}
