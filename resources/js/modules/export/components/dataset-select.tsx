import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import type { DatasetOption } from '../types';

type Props = {
    datasets: DatasetOption[];
    value: string | null;
    onChange: (key: string) => void;
};

/**
 * The table being read from — the `FROM` of the sentence in `QueryCard`.
 *
 * Grouped by the owning module's group, and a heading with nothing under it is
 * not rendered at all, so people only see headings for data they can reach and
 * no second menu has to exist.
 *
 * ⚠️ No `FilterShell` here, unlike a listing's toolbar. Its label chip would
 * repeat the `FROM` keyword standing immediately to its left.
 */
export const DatasetSelect = ({ datasets, value, onChange }: Props) => {
    const groups = [...new Set(datasets.map((dataset) => dataset.group))];

    return (
        <Select value={value ?? ''} onValueChange={onChange}>
            <SelectTrigger className="h-9 w-56 font-medium text-brand-primary">
                <SelectValue placeholder="Choose a dataset" />
            </SelectTrigger>
            <SelectContent className="rounded-md border border-slate-200 p-1 shadow-lg">
                {groups.map((group) => (
                    <SelectGroup key={group}>
                        <SelectLabel>{group}</SelectLabel>
                        {datasets
                            .filter((dataset) => dataset.group === group)
                            .map((dataset) => (
                                <SelectItem
                                    key={dataset.key}
                                    value={dataset.key}
                                    className="rounded-lg text-sm"
                                >
                                    {dataset.label}
                                </SelectItem>
                            ))}
                    </SelectGroup>
                ))}
            </SelectContent>
        </Select>
    );
};
