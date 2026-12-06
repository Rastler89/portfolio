import { X } from 'lucide-react';
import { useState } from 'react';

export default function TagsField({ id, value, onChange, suggestions = [] }: { id: string; value: string[]; onChange: (value: string[]) => void; suggestions?: string[] }) {
    const [draft, setDraft] = useState('');

    const add = (tag: string) => {
        const clean = tag.trim();
        if (clean && !value.some((t) => t.toLowerCase() === clean.toLowerCase())) {
            onChange([...value, clean]);
        }
        setDraft('');
    };

    return (
        <div className="rounded-lg border border-white/10 bg-white/5 p-2 focus-within:border-secondary">
            <div className="flex flex-wrap gap-2">
                {value.map((tag) => (
                    <span key={tag} className="inline-flex items-center gap-1 rounded-md bg-secondary/20 px-2 py-1 text-sm">
                        {tag}
                        <button type="button" aria-label={`Quitar ${tag}`} onClick={() => onChange(value.filter((t) => t !== tag))} className="text-slate-300 hover:text-white">
                            <X size={12} />
                        </button>
                    </span>
                ))}
                <input
                    id={id}
                    list={`${id}-suggestions`}
                    value={draft}
                    onChange={(e) => setDraft(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' || e.key === ',') {
                            e.preventDefault();
                            add(draft);
                        } else if (e.key === 'Backspace' && !draft && value.length) {
                            onChange(value.slice(0, -1));
                        }
                    }}
                    onBlur={() => draft && add(draft)}
                    className="min-w-32 flex-1 bg-transparent px-1 py-1 text-white focus:outline-none"
                    placeholder={value.length ? '' : 'Laravel, React…'}
                />
                <datalist id={`${id}-suggestions`}>
                    {suggestions.map((s) => (
                        <option key={s} value={s} />
                    ))}
                </datalist>
            </div>
        </div>
    );
}
