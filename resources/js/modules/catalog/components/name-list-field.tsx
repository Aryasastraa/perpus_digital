import { Plus, X } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';

type Props = {
    label: string;
    name: string;
    values: string[];
    suggestions: string[];
    onChange: (values: string[]) => void;
    error?: string;
};

/** A list of names typed freely, with the existing ones offered. */
export const NameListField = ({
    label,
    name,
    values,
    suggestions,
    onChange,
    error,
}: Props) => {
    // Always one empty row to type into.
    const rows = values.length > 0 ? values : [''];

    return (
        <div data-tour={`field-${name}`}>
            <Label htmlFor={`${name}-0`} className="mb-2 block">
                {label}
            </Label>

            <div className="space-y-2">
                {rows.map((value, index) => (
                    <div key={index} className="flex gap-2">
                        <Input
                            id={`${name}-${index}`}
                            list={`${name}-suggestions`}
                            value={value}
                            maxLength={150}
                            onChange={(e) =>
                                onChange(
                                    rows.map((row, i) =>
                                        i === index ? e.target.value : row,
                                    ),
                                )
                            }
                        />
                        {rows.length > 1 && (
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label={`Hapus ${label} ${index + 1}`}
                                onClick={() =>
                                    onChange(rows.filter((_, i) => i !== index))
                                }
                            >
                                <X className="h-4 w-4" />
                            </Button>
                        )}
                    </div>
                ))}
            </div>

            <datalist id={`${name}-suggestions`}>
                {suggestions.map((suggestion) => (
                    <option key={suggestion} value={suggestion} />
                ))}
            </datalist>

            <Button
                type="button"
                variant="ghost"
                size="sm"
                className="mt-1"
                onClick={() => onChange([...rows, ''])}
            >
                <Plus className="mr-1 h-4 w-4" />
                Tambah {label.toLowerCase()}
            </Button>

            {error && <p className="mt-1 text-sm text-red-500">{error}</p>}
        </div>
    );
};
