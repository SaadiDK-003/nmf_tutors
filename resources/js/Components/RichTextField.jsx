import Link from '@tiptap/extension-link';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Redo2,
    Undo2,
    Unlink,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Field } from './ui';

function ToolbarButton({ active = false, disabled = false, onClick, label, children }) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            disabled={disabled}
            onMouseDown={(event) => event.preventDefault()}
            onClick={onClick}
            className={`inline-flex size-8 items-center justify-center rounded-lg border text-slate-600 transition ${
                active
                    ? 'border-sky-300 bg-sky-50 text-sky-700'
                    : 'border-transparent hover:border-slate-200 hover:bg-white hover:text-slate-900'
            } disabled:cursor-not-allowed disabled:opacity-40`}
        >
            {children}
        </button>
    );
}

function htmlForSubmit(editor) {
    if (!editor || editor.isEmpty) {
        return '';
    }

    return editor.getHTML();
}

export default function RichTextField({
    name = 'body',
    label = 'Body',
    error,
    defaultValue = '',
    required = false,
    className = '',
}) {
    const initialHtml = useMemo(() => String(defaultValue ?? ''), [defaultValue]);
    const [html, setHtml] = useState(() => {
        const trimmed = initialHtml.trim();
        return trimmed === '' || trimmed === '<p></p>' ? '' : initialHtml;
    });

    const editor = useEditor({
        immediatelyRender: false,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
            }),
            Link.configure({
                openOnClick: false,
                autolink: true,
                HTMLAttributes: {
                    rel: 'noopener noreferrer',
                    target: '_blank',
                },
            }),
        ],
        content: initialHtml || '',
        editorProps: {
            attributes: {
                class: 'nmf-rich-text min-h-[12rem] px-3 py-2.5 text-sm leading-relaxed text-slate-800 outline-none',
            },
        },
        onUpdate: ({ editor: current }) => {
            setHtml(htmlForSubmit(current));
        },
    });

    useEffect(() => {
        if (!editor) {
            return;
        }

        const next = initialHtml.trim() === '' || initialHtml.trim() === '<p></p>' ? '' : initialHtml;
        const current = htmlForSubmit(editor);

        if (current !== next) {
            editor.commands.setContent(initialHtml || '', { emitUpdate: false });
            setHtml(next);
        }
    }, [editor, initialHtml]);

    const setLink = () => {
        if (!editor) {
            return;
        }

        const previous = editor.getAttributes('link').href;
        const url = window.prompt('Link URL', previous || 'https://');

        if (url === null) {
            return;
        }

        const trimmed = url.trim();

        if (trimmed === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }

        editor.chain().focus().extendMarkRange('link').setLink({ href: trimmed }).run();
    };

    return (
        <Field label={label} error={error} className={className}>
            <input type="hidden" name={name} value={html} required={required} />
            <div
                className={`overflow-hidden rounded-xl border bg-white shadow-sm transition ${
                    error ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200 focus-within:border-sky-400 focus-within:ring-2 focus-within:ring-sky-500/15'
                }`}
            >
                <div className="flex flex-wrap items-center gap-0.5 border-b border-slate-100 bg-slate-50/90 px-1.5 py-1.5">
                    <ToolbarButton
                        label="Bold"
                        active={editor?.isActive('bold')}
                        disabled={!editor}
                        onClick={() => editor?.chain().focus().toggleBold().run()}
                    >
                        <Bold className="size-4" />
                    </ToolbarButton>
                    <ToolbarButton
                        label="Italic"
                        active={editor?.isActive('italic')}
                        disabled={!editor}
                        onClick={() => editor?.chain().focus().toggleItalic().run()}
                    >
                        <Italic className="size-4" />
                    </ToolbarButton>
                    <span className="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />
                    <ToolbarButton
                        label="Heading 2"
                        active={editor?.isActive('heading', { level: 2 })}
                        disabled={!editor}
                        onClick={() => editor?.chain().focus().toggleHeading({ level: 2 }).run()}
                    >
                        <Heading2 className="size-4" />
                    </ToolbarButton>
                    <ToolbarButton
                        label="Heading 3"
                        active={editor?.isActive('heading', { level: 3 })}
                        disabled={!editor}
                        onClick={() => editor?.chain().focus().toggleHeading({ level: 3 }).run()}
                    >
                        <Heading3 className="size-4" />
                    </ToolbarButton>
                    <span className="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />
                    <ToolbarButton
                        label="Bullet list"
                        active={editor?.isActive('bulletList')}
                        disabled={!editor}
                        onClick={() => editor?.chain().focus().toggleBulletList().run()}
                    >
                        <List className="size-4" />
                    </ToolbarButton>
                    <ToolbarButton
                        label="Numbered list"
                        active={editor?.isActive('orderedList')}
                        disabled={!editor}
                        onClick={() => editor?.chain().focus().toggleOrderedList().run()}
                    >
                        <ListOrdered className="size-4" />
                    </ToolbarButton>
                    <span className="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />
                    <ToolbarButton label="Add link" active={editor?.isActive('link')} disabled={!editor} onClick={setLink}>
                        <Link2 className="size-4" />
                    </ToolbarButton>
                    <ToolbarButton
                        label="Remove link"
                        disabled={!editor?.isActive('link')}
                        onClick={() => editor?.chain().focus().unsetLink().run()}
                    >
                        <Unlink className="size-4" />
                    </ToolbarButton>
                    <span className="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />
                    <ToolbarButton
                        label="Undo"
                        disabled={!editor?.can().undo()}
                        onClick={() => editor?.chain().focus().undo().run()}
                    >
                        <Undo2 className="size-4" />
                    </ToolbarButton>
                    <ToolbarButton
                        label="Redo"
                        disabled={!editor?.can().redo()}
                        onClick={() => editor?.chain().focus().redo().run()}
                    >
                        <Redo2 className="size-4" />
                    </ToolbarButton>
                </div>
                <EditorContent editor={editor} />
            </div>
            <p className="text-xs leading-relaxed text-slate-500">
                Use the toolbar to format text. No HTML knowledge needed.
            </p>
        </Field>
    );
}
