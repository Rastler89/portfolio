import { Input } from '@/components/panel/ui';
import { money } from '@/lib/format';
import { unitCost, type MaterialOption, type PrinterOption, type PrintSettings } from '@/lib/print-cost';
import { Copy, Plus, Trash2, Wand2 } from 'lucide-react';

export type Piece = {
    description: string;
    quantity: number;
    unit_price: number;
    tax_rate: number;
    printer_id: string;
    material_id: string;
    print_project_id: string;
    print_minutes: number;
    grams_used: number;
    consumables_cost: number;
};

export type Design = { id: number; code: string; name: string; estimated_grams: number | null; estimated_print_minutes: number | null; default_material_id: number | null };

export const emptyPiece = (printers: PrinterOption[], materials: MaterialOption[], settings: PrintSettings): Piece => ({
    description: 'Pieza',
    quantity: 1,
    unit_price: 0,
    tax_rate: settings.tax_rate,
    printer_id: printers[0] ? String(printers[0].id) : '',
    material_id: materials[0] ? String(materials[0].id) : '',
    print_project_id: '',
    print_minutes: 60,
    grams_used: 50,
    consumables_cost: 0,
});

type Props = {
    pieces: Piece[];
    onChange: (pieces: Piece[]) => void;
    printers: PrinterOption[];
    materials: MaterialOption[];
    designs: Design[];
    settings: PrintSettings;
    errors?: Record<string, string>;
    /** En la calculadora el precio de venta siempre es el calculado. */
    autoPrice?: boolean;
};

const selectClass = 'w-full rounded-lg border border-white/10 bg-[#1a1530] px-2 py-2 text-sm text-white focus:border-secondary focus:outline-none';

function Mini({ label, children, className = '' }: { label: string; children: React.ReactNode; className?: string }) {
    return (
        <label className={`block ${className}`}>
            <span className="mb-1 block text-[11px] tracking-wide text-slate-400 uppercase">{label}</span>
            {children}
        </label>
    );
}

export default function PiecesEditor({ pieces, onChange, printers, materials, designs, settings, errors = {}, autoPrice = false }: Props) {
    const update = (index: number, patch: Partial<Piece>) => onChange(pieces.map((p, i) => (i === index ? { ...p, ...patch } : p)));

    return (
        <div className="space-y-3">
            {pieces.map((piece, index) => {
                const printer = printers.find((p) => String(p.id) === piece.printer_id);
                const material = materials.find((m) => String(m.id) === piece.material_id);
                const cost = unitCost(printer, material, piece.print_minutes, piece.grams_used, piece.consumables_cost, settings);
                const hours = Math.floor(piece.print_minutes / 60);
                const minutes = piece.print_minutes % 60;
                const price = autoPrice ? cost.unit_price : piece.unit_price;
                const err = (field: string) => errors[`items.${index}.${field}`];

                return (
                    <div key={index} className="rounded-xl border border-white/10 bg-white/[0.03] p-4">
                        <div className="mb-3 flex items-center gap-2">
                            <Input
                                aria-label="Nombre de la pieza"
                                value={piece.description}
                                onChange={(e) => update(index, { description: e.target.value })}
                                className="font-medium"
                            />
                            <button type="button" title="Duplicar" aria-label="Duplicar pieza" onClick={() => onChange([...pieces.slice(0, index + 1), { ...piece }, ...pieces.slice(index + 1)])} className="rounded p-2 text-slate-300 hover:bg-white/10">
                                <Copy size={16} />
                            </button>
                            <button type="button" title="Quitar" aria-label="Quitar pieza" disabled={pieces.length === 1} onClick={() => onChange(pieces.filter((_, i) => i !== index))} className="rounded p-2 text-red-300 hover:bg-red-500/20 disabled:opacity-30">
                                <Trash2 size={16} />
                            </button>
                        </div>
                        {err('description') && <p className="-mt-2 mb-2 text-sm text-red-400">{err('description')}</p>}

                        {designs.length > 0 && (
                            <Mini label="Diseño (opcional, rellena tiempo y gramos)" className="mb-3">
                                <select
                                    className={selectClass}
                                    value={piece.print_project_id}
                                    onChange={(e) => {
                                        const d = designs.find((x) => String(x.id) === e.target.value);
                                        update(index, {
                                            print_project_id: e.target.value,
                                            ...(d
                                                ? {
                                                      description: piece.description === 'Pieza' ? d.name : piece.description,
                                                      print_minutes: d.estimated_print_minutes ?? piece.print_minutes,
                                                      grams_used: d.estimated_grams ?? piece.grams_used,
                                                      material_id: d.default_material_id ? String(d.default_material_id) : piece.material_id,
                                                  }
                                                : {}),
                                        });
                                    }}
                                >
                                    <option value="">Sin diseño</option>
                                    {designs.map((d) => (
                                        <option key={d.id} value={d.id}>
                                            {d.code} · {d.name}
                                        </option>
                                    ))}
                                </select>
                            </Mini>
                        )}

                        <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                            <Mini label="Impresora">
                                <select className={selectClass} value={piece.printer_id} onChange={(e) => update(index, { printer_id: e.target.value })}>
                                    <option value="">—</option>
                                    {printers.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </select>
                            </Mini>
                            <Mini label="Filamento">
                                <select className={selectClass} value={piece.material_id} onChange={(e) => update(index, { material_id: e.target.value })}>
                                    <option value="">—</option>
                                    {materials.map((m) => (
                                        <option key={m.id} value={m.id}>
                                            {m.name} · {money(m.cost_per_kg)}/kg
                                        </option>
                                    ))}
                                </select>
                            </Mini>
                            <div className="grid grid-cols-2 gap-2">
                                <Mini label="Horas">
                                    <Input type="number" min={0} value={hours} onChange={(e) => update(index, { print_minutes: Math.max(0, Number(e.target.value)) * 60 + minutes })} />
                                </Mini>
                                <Mini label="Min">
                                    <Input type="number" min={0} max={59} value={minutes} onChange={(e) => update(index, { print_minutes: hours * 60 + Math.min(59, Math.max(0, Number(e.target.value))) })} />
                                </Mini>
                            </div>
                            <Mini label="Gramos">
                                <Input type="number" min={0} value={piece.grams_used} onChange={(e) => update(index, { grams_used: Math.max(0, Math.round(Number(e.target.value))) })} />
                            </Mini>
                            <Mini label="Insumos (€)">
                                <Input type="number" min={0} step="0.01" value={piece.consumables_cost} onChange={(e) => update(index, { consumables_cost: Math.max(0, Number(e.target.value)) })} />
                            </Mini>
                            <Mini label="Cantidad">
                                <Input type="number" min={1} value={piece.quantity} onChange={(e) => update(index, { quantity: Math.max(1, Math.round(Number(e.target.value))) })} />
                            </Mini>
                            {!autoPrice && (
                                <Mini label="Precio unidad (€)">
                                    <div className="flex gap-1">
                                        <Input type="number" min={0} step="0.01" value={piece.unit_price} onChange={(e) => update(index, { unit_price: Math.max(0, Number(e.target.value)) })} />
                                        <button type="button" title="Usar el precio calculado" aria-label="Usar el precio calculado" onClick={() => update(index, { unit_price: cost.unit_price })} className="rounded-lg border border-white/10 px-2 text-secondary hover:bg-white/10">
                                            <Wand2 size={16} />
                                        </button>
                                    </div>
                                    {err('unit_price') && <span className="text-xs text-red-400">{err('unit_price')}</span>}
                                </Mini>
                            )}
                        </div>

                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-white/5 pt-3 text-xs text-slate-400">
                            <span>
                                Coste/u: <b className="text-slate-200">{money(cost.unit_cost)}</b> · Precio sugerido/u: <b className="text-secondary">{money(cost.unit_price)}</b>
                            </span>
                            <span className="text-sm text-slate-200">
                                Línea: <b>{money(price * piece.quantity)}</b>
                            </span>
                        </div>
                    </div>
                );
            })}
            <button
                type="button"
                onClick={() => onChange([...pieces, emptyPiece(printers, materials, settings)])}
                className="inline-flex items-center gap-1 rounded-lg border border-dashed border-white/20 px-3 py-2 text-sm text-slate-300 hover:border-secondary hover:text-white"
            >
                <Plus size={14} /> Añadir pieza
            </button>
        </div>
    );
}

/** Suma del desglose de costes de todas las piezas. */
export function totalsOf(pieces: Piece[], printers: PrinterOption[], materials: MaterialOption[], settings: PrintSettings, autoPrice: boolean) {
    const sum = { material: 0, electricity: 0, wear: 0, error: 0, consumables: 0, cost: 0, price: 0, minutes: 0, grams: 0, units: 0 };

    for (const p of pieces) {
        const c = unitCost(
            printers.find((x) => String(x.id) === p.printer_id),
            materials.find((x) => String(x.id) === p.material_id),
            p.print_minutes,
            p.grams_used,
            p.consumables_cost,
            settings,
        );
        const q = p.quantity;
        sum.material += c.material * q;
        sum.electricity += c.electricity * q;
        sum.wear += c.wear * q;
        sum.error += c.error * q;
        sum.consumables += c.consumables * q;
        sum.cost += c.unit_cost * q;
        sum.price += (autoPrice ? c.unit_price : p.unit_price) * q;
        sum.minutes += p.print_minutes * q;
        sum.grams += p.grams_used * q;
        sum.units += q;
    }

    return sum;
}
