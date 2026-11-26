import { useEffect, useRef, useState } from 'react';
import ColumnElementPicker from './ColumnElementPicker';
import EditableImage from './EditableImage';
import EditableText from './EditableText';
import {
    createImageElement,
    createTextElement,
    moveElementBetweenCells,
    nudgeElementInCell,
} from './sectionBuilder';

export default function CustomColumnSection({
    section,
    editMode,
    imageUploadUrl,
    onChangeSection,
    onRemoveSection,
}) {
    const [dragFrom, setDragFrom] = useState(null);
    const dragFromRef = useRef(null);
    const cellsRef = useRef(section.cells);

    useEffect(() => {
        if (!dragFromRef.current) {
            cellsRef.current = section.cells;
        }
    }, [section.cells]);

    const gridClass =
        section.columns === 3 ? 'md:grid-cols-3' : section.columns === 2 ? 'md:grid-cols-2' : 'md:grid-cols-1';

    const cells = dragFrom ? cellsRef.current : section.cells;

    function commitCells(nextCells, nextFrom = null) {
        cellsRef.current = nextCells;
        onChangeSection({ ...section, cells: nextCells });

        if (nextFrom) {
            dragFromRef.current = nextFrom;
            setDragFrom(nextFrom);
        }
    }

    function updateElement(cellIndex, elementIndex, nextElement) {
        const nextCells = cellsRef.current.map((cell, index) => {
            if (index !== cellIndex) {
                return cell;
            }

            return {
                ...cell,
                elements: cell.elements.map((element, elIndex) =>
                    elIndex === elementIndex ? nextElement : element,
                ),
            };
        });

        cellsRef.current = nextCells;
        onChangeSection({ ...section, cells: nextCells });
    }

    function addElement(cellIndex, type) {
        const element = type === 'image' ? createImageElement() : createTextElement(type);
        const nextCells = cellsRef.current.map((cell, index) => {
            if (index !== cellIndex) {
                return cell;
            }

            return { ...cell, elements: [...cell.elements, element] };
        });

        cellsRef.current = nextCells;
        onChangeSection({ ...section, cells: nextCells });
    }

    function removeElement(cellIndex, elementIndex) {
        const nextCells = cellsRef.current.map((cell, index) => {
            if (index !== cellIndex) {
                return cell;
            }

            return {
                ...cell,
                elements: cell.elements.filter((_, elIndex) => elIndex !== elementIndex),
            };
        });

        cellsRef.current = nextCells;
        onChangeSection({ ...section, cells: nextCells });
    }

    function liveMoveTo(toCellIndex, toElementIndex) {
        const from = dragFromRef.current;
        if (!from) {
            return;
        }

        const result = moveElementBetweenCells(
            cellsRef.current,
            from.cellIndex,
            from.elementIndex,
            toCellIndex,
            toElementIndex,
        );

        if (
            result.from &&
            (result.from.cellIndex !== from.cellIndex || result.from.elementIndex !== from.elementIndex)
        ) {
            commitCells(result.cells, result.from);
        }
    }

    function nudge(cellIndex, elementIndex, direction) {
        const result = nudgeElementInCell(cellsRef.current, cellIndex, elementIndex, direction);
        cellsRef.current = result.cells;
        onChangeSection({ ...section, cells: result.cells });
    }

    function startDrag(cellIndex, elementIndex, event) {
        event.dataTransfer.effectAllowed = 'move';
        // Firefox requires a text payload or the drag never starts.
        event.dataTransfer.setData('text/plain', `${cellIndex}:${elementIndex}`);
        cellsRef.current = section.cells;
        const from = { cellIndex, elementIndex };
        dragFromRef.current = from;
        setDragFrom(from);
    }

    function endDrag() {
        dragFromRef.current = null;
        setDragFrom(null);
    }

    function handleBlockDragOver(event, cellIndex, elementIndex) {
        event.preventDefault();
        event.stopPropagation();
        event.dataTransfer.dropEffect = 'move';

        const from = dragFromRef.current;
        if (!from) {
            return;
        }

        // Over the dragged block itself — stay put (avoids flicker).
        if (from.cellIndex === cellIndex && from.elementIndex === elementIndex) {
            return;
        }

        const rect = event.currentTarget.getBoundingClientRect();
        const before = event.clientY - rect.top < rect.height / 2;
        liveMoveTo(cellIndex, before ? elementIndex : elementIndex + 1);
    }

    return (
        <section className="relative border-y border-slate-200/60 bg-white">
            {editMode && (
                <button
                    type="button"
                    onClick={onRemoveSection}
                    className="absolute right-4 top-4 z-10 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-500 shadow-sm hover:border-rose-300 hover:text-rose-600"
                >
                    Remove section
                </button>
            )}

            <div className={`mx-auto grid max-w-6xl gap-6 px-4 py-12 sm:px-6 ${gridClass}`}>
                {cells.map((cell, cellIndex) => {
                    const isEmpty = cell.elements.length === 0;

                    return (
                        <div
                            key={cell.id || cellIndex}
                            className={`flex min-h-[6rem] flex-col gap-2 rounded-2xl p-2 transition-colors duration-200 ${
                                editMode && dragFrom
                                    ? 'bg-slate-50 ring-1 ring-slate-200'
                                    : ''
                            }`}
                            onDragOver={
                                editMode
                                    ? (event) => {
                                          event.preventDefault();
                                          event.dataTransfer.dropEffect = 'move';
                                          if (isEmpty) {
                                              liveMoveTo(cellIndex, 0);
                                          }
                                      }
                                    : undefined
                            }
                            onDrop={
                                editMode
                                    ? (event) => {
                                          event.preventDefault();
                                          endDrag();
                                      }
                                    : undefined
                            }
                        >
                            {cell.elements.map((element, elementIndex) => {
                                const isDragging =
                                    dragFrom?.cellIndex === cellIndex &&
                                    dragFrom?.elementIndex === elementIndex;

                                return (
                                    <div
                                        key={element.id || elementIndex}
                                        className={`group/el relative rounded-xl border border-transparent transition-all duration-200 ease-out ${
                                            isDragging
                                                ? 'scale-[0.98] border-sky-300 bg-sky-50/80 opacity-60 shadow-md'
                                                : editMode
                                                  ? 'hover:border-slate-200 hover:bg-white'
                                                  : ''
                                        }`}
                                        onDragOver={
                                            editMode
                                                ? (event) => handleBlockDragOver(event, cellIndex, elementIndex)
                                                : undefined
                                        }
                                        onDrop={
                                            editMode
                                                ? (event) => {
                                                      event.preventDefault();
                                                      endDrag();
                                                  }
                                                : undefined
                                        }
                                    >
                                        {editMode && (
                                            <div className="absolute -left-1 top-1/2 z-10 flex -translate-y-1/2 flex-col gap-0.5 opacity-0 transition group-hover/el:opacity-100 focus-within:opacity-100">
                                                <button
                                                    type="button"
                                                    draggable
                                                    onDragStart={(event) =>
                                                        startDrag(cellIndex, elementIndex, event)
                                                    }
                                                    onDragEnd={endDrag}
                                                    className="cursor-grab rounded-md border border-slate-200 bg-white px-1.5 py-1 text-slate-500 shadow-sm active:cursor-grabbing"
                                                    aria-label="Drag block"
                                                    title="Drag to reorder"
                                                >
                                                    <svg
                                                        className="h-3.5 w-3.5"
                                                        viewBox="0 0 16 16"
                                                        fill="currentColor"
                                                    >
                                                        <circle cx="5" cy="4" r="1.2" />
                                                        <circle cx="11" cy="4" r="1.2" />
                                                        <circle cx="5" cy="8" r="1.2" />
                                                        <circle cx="11" cy="8" r="1.2" />
                                                        <circle cx="5" cy="12" r="1.2" />
                                                        <circle cx="11" cy="12" r="1.2" />
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={elementIndex === 0}
                                                    onClick={() => nudge(cellIndex, elementIndex, -1)}
                                                    className="rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 shadow-sm enabled:hover:bg-slate-50 disabled:opacity-30"
                                                    aria-label="Move up"
                                                    title="Move up"
                                                >
                                                    ▲
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={elementIndex >= cell.elements.length - 1}
                                                    onClick={() => nudge(cellIndex, elementIndex, 1)}
                                                    className="rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 shadow-sm enabled:hover:bg-slate-50 disabled:opacity-30"
                                                    aria-label="Move down"
                                                    title="Move down"
                                                >
                                                    ▼
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => removeElement(cellIndex, elementIndex)}
                                                    className="rounded-md border border-slate-200 bg-white px-1.5 text-xs text-rose-500 shadow-sm hover:border-rose-300"
                                                    aria-label="Remove block"
                                                >
                                                    ×
                                                </button>
                                            </div>
                                        )}

                                        <div className={editMode ? 'pl-8' : ''}>
                                            {element.type === 'image' ? (
                                                <EditableImage
                                                    editing={editMode}
                                                    value={element}
                                                    slot={`custom_${section.id}_${cell.id}_${element.id}`}
                                                    uploadUrl={imageUploadUrl}
                                                    onChange={(value) =>
                                                        updateElement(cellIndex, elementIndex, {
                                                            ...element,
                                                            ...value,
                                                            type: 'image',
                                                        })
                                                    }
                                                    className="aspect-[4/3] w-full rounded-2xl border border-slate-200"
                                                />
                                            ) : (
                                                <EditableText
                                                    as={element.type === 'heading' ? 'h2' : 'p'}
                                                    label={
                                                        element.type === 'heading' ? 'Heading' : 'Paragraph'
                                                    }
                                                    editing={editMode}
                                                    value={element}
                                                    onChange={(value) =>
                                                        updateElement(cellIndex, elementIndex, {
                                                            ...element,
                                                            ...value,
                                                            type: element.type,
                                                            style: {
                                                                textAlign: 'left',
                                                                ...element.style,
                                                                ...value.style,
                                                            },
                                                        })
                                                    }
                                                    className={
                                                        element.type === 'heading'
                                                            ? 'font-display font-semibold tracking-tight'
                                                            : 'leading-relaxed'
                                                    }
                                                />
                                            )}
                                        </div>
                                    </div>
                                );
                            })}

                            {editMode && (
                                <ColumnElementPicker
                                    empty={isEmpty}
                                    onAdd={(type) => addElement(cellIndex, type)}
                                />
                            )}
                        </div>
                    );
                })}
            </div>
        </section>
    );
}
