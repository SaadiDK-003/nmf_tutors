import { Children, isValidElement } from 'react';
import CustomColumnSection from './CustomColumnSection';
import SectionInsertZone from './SectionInsertZone';
import { createColumnSection, ensureCustomSections } from './sectionBuilder';

function Block({ children }) {
    return children;
}

Block.displayName = 'EditablePageSections.Block';

function renderCustomChain({
    insertAfter,
    customSections,
    editMode,
    imageUploadUrl,
    changeSection,
    removeSection,
    addSection,
}) {
    const sections = customSections.filter((section) => section.insertAfter === insertAfter);

    return sections.map((section) => (
        <div key={section.id}>
            <CustomColumnSection
                section={section}
                editMode={editMode}
                imageUploadUrl={imageUploadUrl}
                onChangeSection={(next) => changeSection(section.id, next)}
                onRemoveSection={() => removeSection(section.id)}
            />
            <SectionInsertZone editMode={editMode} onAddColumns={(columns) => addSection(section.id, columns)} />
            {renderCustomChain({
                insertAfter: section.id,
                customSections,
                editMode,
                imageUploadUrl,
                changeSection,
                removeSection,
                addSection,
            })}
        </div>
    ));
}

export default function EditablePageSections({
    editMode,
    blocks,
    updateField,
    imageUploadUrl,
    children,
}) {
    const customSections = ensureCustomSections(blocks);
    const blocksList = Children.toArray(children).filter(isValidElement);

    function setCustomSections(next) {
        updateField('customSections', next);
    }

    function addSection(insertAfter, columns) {
        setCustomSections([...customSections, createColumnSection(columns, insertAfter)]);
    }

    function changeSection(sectionId, nextSection) {
        setCustomSections(customSections.map((section) => (section.id === sectionId ? nextSection : section)));
    }

    function removeSection(sectionId) {
        const removeIds = new Set([sectionId]);

        let changed = true;
        while (changed) {
            changed = false;
            customSections.forEach((section) => {
                if (removeIds.has(section.insertAfter) && !removeIds.has(section.id)) {
                    removeIds.add(section.id);
                    changed = true;
                }
            });
        }

        setCustomSections(customSections.filter((section) => !removeIds.has(section.id)));
    }

    const chainProps = {
        customSections,
        editMode,
        imageUploadUrl,
        changeSection,
        removeSection,
        addSection,
    };

    return (
        <>
            <SectionInsertZone editMode={editMode} onAddColumns={(columns) => addSection('start', columns)} />
            {renderCustomChain({ ...chainProps, insertAfter: 'start' })}

            {blocksList.map((child, index) => {
                const name = child.props.name || `block-${index}`;

                return (
                    <div key={name}>
                        {child}
                        <SectionInsertZone editMode={editMode} onAddColumns={(columns) => addSection(name, columns)} />
                        {renderCustomChain({ ...chainProps, insertAfter: name })}
                    </div>
                );
            })}
        </>
    );
}

EditablePageSections.Block = Block;
