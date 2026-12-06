import { Icon, icons } from '@/lib/icons';

export default function IconField({ value, onChange }: { value: string | null; onChange: (value: string) => void }) {
    return (
        <div className="grid grid-cols-6 gap-2 sm:grid-cols-9">
            {Object.keys(icons).map((name) => (
                <button
                    key={name}
                    type="button"
                    title={name}
                    aria-label={name}
                    aria-pressed={value === name}
                    onClick={() => onChange(name)}
                    className={`flex aspect-square items-center justify-center rounded-lg border transition ${value === name ? 'border-secondary bg-secondary/20 text-white' : 'border-white/10 text-slate-300 hover:bg-white/10'}`}
                >
                    <Icon name={name} size={20} strokeWidth={1.5} />
                </button>
            ))}
        </div>
    );
}
