import { Button, Textarea } from '@/components/panel/ui';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { ThreadComment } from './types';

const dateTime = new Intl.DateTimeFormat('es-ES', { dateStyle: 'medium', timeStyle: 'short' });

/**
 * Conversación de una solicitud. `mine` indica de qué lado está quien mira
 * (Rastler en el panel, el cliente en el portal) para alinear los mensajes.
 */
export default function Thread({ comments, action, mine, placeholder }: { comments: ThreadComment[]; action: string; mine: 'staff' | 'client'; placeholder: string }) {
    const form = useForm({ body: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(action, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <div>
            {comments.length === 0 ? (
                <p className="mb-4 text-sm text-slate-400">Todavía no hay mensajes.</p>
            ) : (
                <ul className="mb-4 space-y-3">
                    {comments.map((c) => {
                        const own = (mine === 'staff') === c.from_staff;

                        return (
                            <li key={c.id} className={`flex ${own ? 'justify-end' : 'justify-start'}`}>
                                <div className={`max-w-[85%] rounded-xl px-4 py-2 text-sm ${own ? 'bg-secondary/25' : 'bg-white/5'}`}>
                                    <p className="mb-1 text-xs text-slate-400">
                                        {c.author} · {dateTime.format(new Date(c.created_at))}
                                    </p>
                                    <p className="whitespace-pre-line">{c.body}</p>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
            <form onSubmit={submit} className="space-y-2">
                <Textarea rows={3} value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} placeholder={placeholder} aria-label="Mensaje" />
                {form.errors.body && <p className="text-sm text-red-400">{form.errors.body}</p>}
                <div className="flex justify-end">
                    <Button type="submit" disabled={form.processing || !form.data.body.trim()}>
                        Enviar
                    </Button>
                </div>
            </form>
        </div>
    );
}
