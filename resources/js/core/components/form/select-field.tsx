import { Label } from '@/core/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import { useFormCopy } from '@/core/hooks/use-form-copy';
import { cn } from '@/lib/utils';

export type SelectFieldOption = {
    value: string;
    label: string;
    disabled?: boolean;
};

type Props = {
    label?: string;
    name: string;
    value: string;
    onChange?: (value: string) => void;
    options: SelectFieldOption[];
    error?: string;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    className?: string;
    helperText?: string;
};

export const SelectField = ({
    label,
    name,
    value,
    onChange,
    options,
    error,
    placeholder,
    required = false,
    disabled = false,
    className = '',
    helperText,
}: Props) => {
    const copy = useFormCopy();

    return (
        <div className={className} data-tour={`field-${name}`}>
            {label && (
                <Label htmlFor={name} className="mb-2 block">
                    {label}
                    {required && <span className="ml-1 text-red-500">*</span>}
                </Label>
            )}

            <Select
                value={value}
                onValueChange={onChange}
                disabled={disabled}
                name={name}
                required={required}
            >
                <SelectTrigger
                    id={name}
                    className={cn(
                        'w-full',
                        error && 'border-red-500 focus-visible:ring-red-500',
                    )}
                >
                    <SelectValue
                        placeholder={placeholder ?? copy.selectPlaceholder}
                    />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem
                            key={option.value}
                            value={option.value}
                            disabled={option.disabled}
                        >
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>

            {helperText && !error && (
                <p className="mt-1 text-xs text-gray-400">{helperText}</p>
            )}
            {error && <p className="mt-1 text-sm text-red-500">{error}</p>}
        </div>
    );
};
