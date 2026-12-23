import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import { FILTER_CONTROL, FilterShell } from './filter-shell';

export type SelectOption = { value: string; label: string };

type Props = {
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: SelectOption[];
    allLabel: string;
    width?: string;
    hideAll?: boolean;
};

export const FilterSelect = ({
    label,
    value,
    onChange,
    options,
    allLabel,
    width = 'w-36',
    hideAll = false,
}: Props) => (
    <FilterShell label={label}>
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger className={`${FILTER_CONTROL} ${width}`}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent className="rounded-md border border-slate-200 p-1 shadow-lg">
                {!hideAll && (
                    <SelectItem value="all" className="rounded-lg text-sm">
                        {allLabel}
                    </SelectItem>
                )}
                {options.map((item) => (
                    <SelectItem
                        key={item.value}
                        value={item.value}
                        className="rounded-lg text-sm"
                    >
                        {item.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    </FilterShell>
);
