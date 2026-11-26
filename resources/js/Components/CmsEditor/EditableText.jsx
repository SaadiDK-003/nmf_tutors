import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import EditorPortal from './EditorPortal';
import StylePopover from './StylePopover';
import { cssFontFamily } from './editorOptions';

const emptyText = {
    text: '',
    style: {
        fontSize: '1rem',
        fontFamily: 'DM Sans',
        color: '#64748b',
        textAlign: 'left',
    },
};

export default function EditableText({
    as: Tag = 'p',
    value,
    editing,
    onChange,
    className = '',
    label = 'Text',
}) {
    const safeValue = value?.text != null && value?.style ? value : emptyText;
    const [open, setOpen] = useState(false);
    const ref = useRef(null);
    const wrapRef = useRef(null);
    const skipNextSync = useRef(false);

    useEffect(() => {
        if (!editing) {
            setOpen(false);
        }
    }, [editing]);

    useLayoutEffect(() => {
        if (!editing || !ref.current) {
            return;
        }

        if (skipNextSync.current) {
            skipNextSync.current = false;
            return;
        }

        if (ref.current.textContent !== safeValue.text) {
            ref.current.textContent = safeValue.text;
        }
    }, [editing, safeValue.text]);

    const style = {
        fontSize: safeValue.style.fontSize,
        fontFamily: cssFontFamily(safeValue.style.fontFamily),
        color: safeValue.style.color,
        textAlign: safeValue.style.textAlign || 'left',
        outline: 'none',
    };

    if (!editing) {
        return (
            <Tag className={className} style={style}>
                {safeValue.text}
            </Tag>
        );
    }

    return (
        <div ref={wrapRef} className={`relative block w-full max-w-full ${open ? 'z-[60]' : ''}`}>
            <Tag
                ref={ref}
                className={`${className} cursor-text rounded-lg ring-offset-2 transition hover:ring-2 hover:ring-cyan-400/70 ${
                    open ? 'ring-2 ring-cyan-500' : ''
                }`}
                style={style}
                contentEditable
                suppressContentEditableWarning
                onClick={(event) => {
                    event.stopPropagation();
                    setOpen(true);
                }}
                onBlur={(event) => {
                    const next = event.currentTarget.textContent ?? '';
                    if (next !== safeValue.text) {
                        skipNextSync.current = true;
                        onChange({ ...safeValue, text: next });
                    }
                }}
                onKeyDown={(event) => {
                    if (event.key === 'Enter' && Tag !== 'p') {
                        event.preventDefault();
                        event.currentTarget.blur();
                    }
                }}
            />
            <EditorPortal anchorRef={wrapRef} open={open} width={288}>
                <StylePopover
                    style={safeValue.style}
                    anchorLabel={label}
                    onClose={() => setOpen(false)}
                    onChange={(nextStyle) =>
                        onChange({
                            ...safeValue,
                            style: {
                                textAlign: 'left',
                                ...safeValue.style,
                                ...nextStyle,
                            },
                        })
                    }
                />
            </EditorPortal>
        </div>
    );
}
