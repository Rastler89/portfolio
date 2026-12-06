import { Field, Input, Textarea } from '@/components/panel/ui';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import IconField from './icon-field';
import ImageField from './image-field';
import RichTextField from './rich-text-field';
import TagsField from './tags-field';
import type { FieldSchema, ImageValue } from './types';

type Props = {
    field: FieldSchema;
    id: string;
    value: unknown;
    error?: string;
    errors?: Record<string, string>;
    errorKey?: string;
    onChange: (value: unknown) => void;
};

const selectClass = 'w-full rounded-lg border border-white/10 bg-[#1a1530] px-3 py-2 text-white focus:border-secondary focus:outline-none';

/**
 * Pinta un campo del formulario genérico del panel según su tipo.
 */
export default function FieldRenderer({ field, id, value, error, errors = {}, errorKey, onChange }: Props) {
    const counter = field.max && typeof value === 'string' ? `${value.length}/${field.max}` : null;
    const hint = [field.hint, counter].filter(Boolean).join(' · ') || undefined;

    if (field.type === 'checkbox') {
        return (
            <label className="flex items-center gap-2 text-sm text-slate-200">
                <input id={id} type="checkbox" checked={Boolean(value)} onChange={(e) => onChange(e.target.checked)} className="accent-secondary" />
                {field.label}
            </label>
        );
    }

    if (field.type === 'repeater') {
        const rows = (Array.isArray(value) ? value : []) as Record<string, unknown>[];
        const subfields = field.fields ?? [];
        const update = (index: number, key: string, v: unknown) => onChange(rows.map((row, i) => (i === index ? { ...row, [key]: v } : row)));
        const move = (index: number, to: number) => {
            const copy = [...rows];
            const [item] = copy.splice(index, 1);
            copy.splice(to, 0, item);
            onChange(copy);
        };

        return (
            <div>
                {field.hint && <p className="mb-3 text-xs text-slate-400">{field.hint}</p>}
                <div className="space-y-3">
                    {rows.map((row, index) => (
                        <div key={index} className="rounded-lg border border-white/10 bg-white/[0.03] p-4">
                            <div className="mb-3 flex items-center justify-between">
                                <span className="text-xs font-semibold text-slate-400 uppercase">#{index + 1}</span>
                                <div className="flex gap-1">
                                    <IconButton label="Subir" disabled={index === 0} onClick={() => move(index, index - 1)}>
                                        <ArrowUp size={14} />
                                    </IconButton>
                                    <IconButton label="Bajar" disabled={index === rows.length - 1} onClick={() => move(index, index + 1)}>
                                        <ArrowDown size={14} />
                                    </IconButton>
                                    <IconButton label="Quitar" danger onClick={() => onChange(rows.filter((_, i) => i !== index))}>
                                        <Trash2 size={14} />
                                    </IconButton>
                                </div>
                            </div>
                            <div className="space-y-3">
                                {subfields.map((sub) => {
                                    const key = `${errorKey ?? field.name}.${index}.${sub.name}`;
                                    return (
                                        <FieldRenderer
                                            key={sub.name}
                                            field={sub}
                                            id={`${id}-${index}-${sub.name}`}
                                            value={row[sub.name] ?? ''}
                                            error={errors[key]}
                                            onChange={(v) => update(index, sub.name, v)}
                                        />
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>
                <button
                    type="button"
                    onClick={() => onChange([...rows, Object.fromEntries(subfields.map((s) => [s.name, s.type === 'icon' ? 'Github' : '']))])}
                    className="mt-3 inline-flex items-center gap-1 rounded-lg border border-dashed border-white/20 px-3 py-2 text-sm text-slate-300 hover:border-secondary hover:text-white"
                >
                    <Plus size={14} /> {field.add_label ?? 'Añadir'}
                </button>
                {error && <p className="mt-1 text-sm text-red-400">{error}</p>}
            </div>
        );
    }

    let control;

    switch (field.type) {
        case 'textarea':
            control = <Textarea id={id} rows={field.rows ?? 4} maxLength={field.max} value={String(value ?? '')} onChange={(e) => onChange(e.target.value)} />;
            break;
        case 'lines':
            control = (
                <Textarea
                    id={id}
                    rows={Math.max(3, ((value as string[]) ?? []).length + 1)}
                    value={((value as string[]) ?? []).join('\n')}
                    onChange={(e) => onChange(e.target.value.split('\n'))}
                />
            );
            break;
        case 'richtext':
            control = <RichTextField value={String(value ?? '')} onChange={onChange} />;
            break;
        case 'select':
            control = (
                <select id={id} value={String(value ?? '')} onChange={(e) => onChange(e.target.value)} className={selectClass}>
                    {(field.options ?? []).map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
            );
            break;
        case 'color':
            control = (
                <div className="flex items-center gap-3">
                    <input id={id} type="color" value={String(value || '#60a5fa')} onChange={(e) => onChange(e.target.value)} className="h-10 w-16 cursor-pointer rounded border border-white/10 bg-transparent" />
                    <span className="font-mono text-sm text-slate-400">{String(value || '')}</span>
                </div>
            );
            break;
        case 'icon':
            control = <IconField value={(value as string) ?? null} onChange={onChange} />;
            break;
        case 'image':
            control = <ImageField id={id} value={(value as ImageValue) ?? null} onChange={onChange} />;
            break;
        case 'tags':
            control = <TagsField id={id} value={(value as string[]) ?? []} onChange={onChange} suggestions={field.suggestions} />;
            break;
        case 'number':
            control = <Input id={id} type="number" min={0} step={field.step ?? '1'} value={value === null || value === undefined ? '' : String(value)} onChange={(e) => onChange(e.target.value === '' ? null : Number(e.target.value))} />;
            break;
        default: {
            const input = (
                <Input
                    id={id}
                    type={field.type === 'month' ? 'month' : field.type === 'date' ? 'date' : field.type === 'email' ? 'email' : field.type === 'url' ? 'url' : 'text'}
                    required={field.required}
                    maxLength={field.max}
                    value={String(value ?? '')}
                    onChange={(e) => onChange(e.target.value)}
                    className={field.prefix ? 'border-0 bg-transparent pl-0 focus:ring-0' : ''}
                />
            );
            control = field.prefix ? (
                <div className="flex items-center rounded-lg border border-white/10 bg-white/5 focus-within:border-secondary">
                    <span className="pl-3 whitespace-nowrap text-slate-500">{field.prefix}</span>
                    {input}
                </div>
            ) : (
                input
            );
        }
    }

    return (
        <Field label={field.label} htmlFor={id} error={error} hint={hint}>
            {control}
        </Field>
    );
}

function IconButton({ label, danger, disabled, onClick, children }: { label: string; danger?: boolean; disabled?: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
            className={`rounded p-1.5 disabled:opacity-30 ${danger ? 'text-red-300 hover:bg-red-500/20' : 'text-slate-300 hover:bg-white/10'}`}
        >
            {children}
        </button>
    );
}
