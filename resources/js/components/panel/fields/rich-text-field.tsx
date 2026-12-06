import { uploadImage } from '@/lib/upload';
import Image from '@tiptap/extension-image';
import { EditorContent, useEditor, useEditorState, type Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Loader2,
    Minus,
    Pilcrow,
    Quote,
    Redo2,
    Strikethrough,
    Underline,
    Undo2,
} from 'lucide-react';
import { useRef, useState, type ReactNode } from 'react';

/**
 * Editor visual (estilo WordPress) para el contenido de las páginas. Guarda
 * HTML; el servidor lo limpia antes de guardarlo (App\Support\RichText).
 */
export default function RichTextField({ value, onChange }: { value: string; onChange: (html: string) => void }) {
    const editor = useEditor({
        immediatelyRender: false,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
            }),
            Image,
        ],
        content: value,
        editorProps: {
            attributes: { class: 'page-content min-h-[320px] px-4 py-3 focus:outline-none' },
        },
        onUpdate: ({ editor }) => onChange(editor.isEmpty ? '' : editor.getHTML()),
    });

    return (
        <div className="overflow-hidden rounded-lg border border-white/10 bg-white/5 focus-within:border-secondary">
            {editor && <Toolbar editor={editor} />}
            <EditorContent editor={editor} />
        </div>
    );
}

function Toolbar({ editor }: { editor: Editor }) {
    const file = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);

    const state = useEditorState({
        editor,
        selector: ({ editor: e }) => ({
            paragraph: e.isActive('paragraph'),
            h2: e.isActive('heading', { level: 2 }),
            h3: e.isActive('heading', { level: 3 }),
            bold: e.isActive('bold'),
            italic: e.isActive('italic'),
            underline: e.isActive('underline'),
            strike: e.isActive('strike'),
            bullet: e.isActive('bulletList'),
            ordered: e.isActive('orderedList'),
            quote: e.isActive('blockquote'),
            link: e.isActive('link'),
            canUndo: e.can().undo(),
            canRedo: e.can().redo(),
        }),
    });

    const chain = () => editor.chain().focus();

    const setLink = () => {
        const previous = editor.getAttributes('link').href as string | undefined;
        const url = window.prompt('Enlace (deja vacío para quitarlo)', previous ?? 'https://');
        if (url === null) return;
        if (url === '') {
            chain().extendMarkRange('link').unsetLink().run();
        } else {
            chain().extendMarkRange('link').setLink({ href: url }).run();
        }
    };

    const insertImage = async (picked: File | undefined) => {
        if (!picked) return;
        setUploading(true);
        try {
            const image = await uploadImage(picked);
            chain().setImage({ src: image.url, alt: picked.name.replace(/\.[^.]+$/, '') }).run();
        } catch (e) {
            alert((e as Error).message);
        } finally {
            setUploading(false);
            if (file.current) file.current.value = '';
        }
    };

    return (
        <div className="flex flex-wrap items-center gap-1 border-b border-white/10 bg-black/20 p-1.5">
            <Tool label="Párrafo" active={state.paragraph} onClick={() => chain().setParagraph().run()}>
                <Pilcrow size={16} />
            </Tool>
            <Tool label="Título" active={state.h2} onClick={() => chain().toggleHeading({ level: 2 }).run()}>
                <Heading2 size={16} />
            </Tool>
            <Tool label="Subtítulo" active={state.h3} onClick={() => chain().toggleHeading({ level: 3 }).run()}>
                <Heading3 size={16} />
            </Tool>
            <Divider />
            <Tool label="Negrita" active={state.bold} onClick={() => chain().toggleBold().run()}>
                <Bold size={16} />
            </Tool>
            <Tool label="Cursiva" active={state.italic} onClick={() => chain().toggleItalic().run()}>
                <Italic size={16} />
            </Tool>
            <Tool label="Subrayado" active={state.underline} onClick={() => chain().toggleUnderline().run()}>
                <Underline size={16} />
            </Tool>
            <Tool label="Tachado" active={state.strike} onClick={() => chain().toggleStrike().run()}>
                <Strikethrough size={16} />
            </Tool>
            <Divider />
            <Tool label="Lista" active={state.bullet} onClick={() => chain().toggleBulletList().run()}>
                <List size={16} />
            </Tool>
            <Tool label="Lista numerada" active={state.ordered} onClick={() => chain().toggleOrderedList().run()}>
                <ListOrdered size={16} />
            </Tool>
            <Tool label="Cita" active={state.quote} onClick={() => chain().toggleBlockquote().run()}>
                <Quote size={16} />
            </Tool>
            <Tool label="Separador" onClick={() => chain().setHorizontalRule().run()}>
                <Minus size={16} />
            </Tool>
            <Divider />
            <Tool label="Enlace" active={state.link} onClick={setLink}>
                <LinkIcon size={16} />
            </Tool>
            <Tool label="Imagen" onClick={() => file.current?.click()}>
                {uploading ? <Loader2 size={16} className="animate-spin" /> : <ImagePlus size={16} />}
            </Tool>
            <input ref={file} type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" className="hidden" onChange={(e) => insertImage(e.target.files?.[0])} />
            <Divider />
            <Tool label="Deshacer" disabled={!state.canUndo} onClick={() => chain().undo().run()}>
                <Undo2 size={16} />
            </Tool>
            <Tool label="Rehacer" disabled={!state.canRedo} onClick={() => chain().redo().run()}>
                <Redo2 size={16} />
            </Tool>
        </div>
    );
}

function Tool({ label, active, disabled, onClick, children }: { label: string; active?: boolean; disabled?: boolean; onClick: () => void; children: ReactNode }) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            disabled={disabled}
            onClick={onClick}
            className={`rounded p-1.5 transition disabled:opacity-30 ${active ? 'bg-secondary text-white' : 'text-slate-300 hover:bg-white/10'}`}
        >
            {children}
        </button>
    );
}

function Divider() {
    return <span className="mx-1 h-5 w-px bg-white/10" />;
}
