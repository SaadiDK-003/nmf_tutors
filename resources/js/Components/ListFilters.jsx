/**
 * Shared filter toolbar row for high-volume list pages.
 * Place search inputs and selects as children (Assignments / Progress pattern).
 */
export default function ListFilters({ children, columns = 4, className = '' }) {
    const columnClass =
        columns === 2
            ? '@md:grid-cols-2'
            : columns === 3
              ? '@md:grid-cols-2 @2xl:grid-cols-3'
              : '@md:grid-cols-2 @2xl:grid-cols-4';

    return <div className={`mb-4 grid gap-3 ${columnClass} ${className}`.trim()}>{children}</div>;
}
