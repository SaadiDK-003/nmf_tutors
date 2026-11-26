/**
 * Safely turn light Gemini markdown into React nodes (bold / italic / newlines).
 * User messages should stay plain text.
 */
export function formatAssistantText(text) {
    const source = String(text ?? '');

    if (!source) {
        return null;
    }

    const nodes = [];
    const pattern = /(\*\*[^*]+\*\*|\*[^*\n]+\*)/g;
    let lastIndex = 0;
    let match;
    let key = 0;

    while ((match = pattern.exec(source)) !== null) {
        if (match.index > lastIndex) {
            nodes.push(...splitLines(source.slice(lastIndex, match.index), key));
            key += 1;
        }

        const token = match[0];

        if (token.startsWith('**') && token.endsWith('**')) {
            nodes.push(
                <strong key={`b-${key}`} className="font-semibold text-white">
                    {token.slice(2, -2)}
                </strong>,
            );
        } else {
            nodes.push(
                <em key={`i-${key}`} className="text-slate-200">
                    {token.slice(1, -1)}
                </em>,
            );
        }

        key += 1;
        lastIndex = match.index + token.length;
    }

    if (lastIndex < source.length) {
        nodes.push(...splitLines(source.slice(lastIndex), key));
    }

    return nodes;
}

function splitLines(chunk, keyBase) {
    const parts = String(chunk).split('\n');

    return parts.flatMap((part, index) => {
        const nodes = [<span key={`t-${keyBase}-${index}`}>{part}</span>];

        if (index < parts.length - 1) {
            nodes.push(<br key={`br-${keyBase}-${index}`} />);
        }

        return nodes;
    });
}
