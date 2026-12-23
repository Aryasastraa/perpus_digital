import { Label } from '@/core/components/ui/label';
import { cn } from '@/lib/utils';

type Props = {
    label?: string;
    name: string;
    value: string;
    onChange?: (value: string) => void;
    error?: string;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    className?: string;
    rows?: number;
};

export const TextareaField = ({
    label,
    name,
    value,
    onChange,
    error,
    placeholder,
    required = false,
    disabled = false,
    className = '',
    rows = 3,
}: Props) => (
    <div className={className} data-tour={`field-${name}`}>
        {label && (
            <Label htmlFor={name} className="mb-2 block">
                {label}
                {required && <span className="ml-1 text-red-500">*</span>}
            </Label>
        )}

        <textarea
            id={name}
            name={name}
            rows={rows}
            value={value}
            onChange={(e) => onChange?.(e.target.value)}
            placeholder={placeholder}
            disabled={disabled}
            required={required}
            className={cn(
                'w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                error && 'border-red-500 focus-visible:ring-red-500',
            )}
        />
        {error && <p className="mt-1 text-sm text-red-500">{error}</p>}
    </div>
);
