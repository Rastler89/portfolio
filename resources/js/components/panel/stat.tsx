import type { ReactNode } from 'react';

const tones = {
    default: 'text-white',
    green: 'text-emerald-300',
    red: 'text-red-300',
    amber: 'text-amber-300',
    blue: 'text-secondary',
};

export default function Stat({ label, value, tone = 'default', hint }: { label: string; value: ReactNode; tone?: keyof typeof tones; hint?: string }) {
    return (
        <div className="rounded-xl border border-white/10 bg-darkBg p-4">
            <p className="text-xs tracking-wide text-slate-400 uppercase">{label}</p>
            <p className={`mt-1 text-2xl font-bold tabular-nums ${tones[tone]}`}>{value}</p>
            {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
        </div>
    );
}
