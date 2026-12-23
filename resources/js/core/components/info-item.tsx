/**
 * One labelled fact: a small uppercase label with its value beneath.
 *
 * Lives in core so every module shares one copy; separate copies of a pattern
 * drift on the first restyle.
 */
export const InfoItem = ({
    label,
    value,
    capitalize = false,
}: {
    label: string;
    value: React.ReactNode | null | undefined;
    capitalize?: boolean;
}) => (
    <div className="flex flex-col gap-0.5">
        <span className="text-[10px] font-medium tracking-wider text-gray-400 uppercase">
            {label}
        </span>
        <span
            className={`text-sm font-medium wrap-break-word ${
                value === null || value === undefined || value === ''
                    ? 'text-gray-300'
                    : 'text-gray-700'
            } ${capitalize ? 'capitalize' : ''}`}
        >
            {value === null || value === undefined || value === ''
                ? '—'
                : value}
        </span>
    </div>
);

export const Empty = ({ label }: { label: string }) => (
    <p className="py-2.5 text-center text-sm text-gray-400">{label}</p>
);

export const humanise = (value: string | null | undefined) =>
    value ? value.replace(/[_-]+/g, ' ') : value;
