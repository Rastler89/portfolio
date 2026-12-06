import type { ButtonHTMLAttributes, InputHTMLAttributes, LabelHTMLAttributes, ReactNode, TextareaHTMLAttributes } from 'react';

/**
 * Piezas básicas del panel. Mismos colores que la web (secondary, darkBg).
 */

export function Label({ className = '', ...props }: LabelHTMLAttributes<HTMLLabelElement>) {
    return <label className={`mb-1 block text-sm font-medium text-slate-200 ${className}`} {...props} />;
}

export function Input({ className = '', ...props }: InputHTMLAttributes<HTMLInputElement>) {
    return (
        <input
            className={`w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-white placeholder:text-slate-500 focus:border-secondary focus:ring-2 focus:ring-secondary/40 focus:outline-none ${className}`}
            {...props}
        />
    );
}

export function Textarea({ className = '', ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return (
        <textarea
            className={`w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-white placeholder:text-slate-500 focus:border-secondary focus:ring-2 focus:ring-secondary/40 focus:outline-none ${className}`}
            {...props}
        />
    );
}

export function Button({ className = '', variant = 'primary', ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'ghost' | 'danger' }) {
    const variants = {
        primary: 'bg-secondary text-white hover:bg-secondary/85',
        ghost: 'border border-white/15 text-slate-200 hover:bg-white/10',
        danger: 'bg-red-600 text-white hover:bg-red-500',
    };

    return (
        <button
            className={`inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 ${variants[variant]} ${className}`}
            {...props}
        />
    );
}

export function FieldError({ message }: { message?: string }) {
    return message ? <p className="mt-1 text-sm text-red-400">{message}</p> : null;
}

export function Field({ label, htmlFor, error, hint, children }: { label: string; htmlFor: string; error?: string; hint?: string; children: ReactNode }) {
    return (
        <div>
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && !error && <p className="mt-1 text-xs text-slate-400">{hint}</p>}
            <FieldError message={error} />
        </div>
    );
}

export function Card({ title, actions, children, className = '' }: { title?: string; actions?: ReactNode; children: ReactNode; className?: string }) {
    return (
        <section className={`rounded-xl border border-white/10 bg-darkBg p-6 ${className}`}>
            {(title || actions) && (
                <header className="mb-4 flex items-center justify-between gap-4">
                    {title && <h2 className="text-lg font-semibold">{title}</h2>}
                    {actions}
                </header>
            )}
            {children}
        </section>
    );
}
