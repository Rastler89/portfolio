import { uploadImage } from '@/lib/upload';
import { ImagePlus, Loader2, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ImageValue } from './types';

export default function ImageField({ id, value, onChange }: { id: string; value: ImageValue; onChange: (value: ImageValue) => void }) {
    const input = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const pick = async (file: File | undefined) => {
        if (!file) return;
        setUploading(true);
        setError(null);
        try {
            const image = await uploadImage(file);
            onChange({ id: image.id, url: image.url });
        } catch (e) {
            setError((e as Error).message);
        } finally {
            setUploading(false);
            if (input.current) input.current.value = '';
        }
    };

    return (
        <div>
            {value ? (
                <div className="group relative overflow-hidden rounded-lg border border-white/10 bg-black/20">
                    <img src={value.url} alt="" className="max-h-56 w-full object-contain" />
                    <div className="absolute inset-x-0 bottom-0 flex gap-2 bg-black/60 p-2 opacity-0 transition group-hover:opacity-100">
                        <button type="button" onClick={() => input.current?.click()} className="rounded bg-white/15 px-2 py-1 text-xs hover:bg-white/25">
                            Cambiar
                        </button>
                        <button type="button" onClick={() => onChange(null)} className="inline-flex items-center gap-1 rounded bg-red-600/80 px-2 py-1 text-xs hover:bg-red-600">
                            <X size={12} /> Quitar
                        </button>
                    </div>
                </div>
            ) : (
                <button
                    type="button"
                    id={id}
                    onClick={() => input.current?.click()}
                    onDragOver={(e) => e.preventDefault()}
                    onDrop={(e) => {
                        e.preventDefault();
                        pick(e.dataTransfer.files[0]);
                    }}
                    className="flex h-32 w-full flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-white/15 text-sm text-slate-400 transition hover:border-secondary hover:text-white"
                >
                    {uploading ? <Loader2 className="animate-spin" /> : <ImagePlus />}
                    {uploading ? 'Subiendo…' : 'Subir imagen o arrastrarla aquí'}
                </button>
            )}
            <input ref={input} type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" className="hidden" onChange={(e) => pick(e.target.files?.[0])} />
            {error && <p className="mt-1 text-sm text-red-400">{error}</p>}
        </div>
    );
}
