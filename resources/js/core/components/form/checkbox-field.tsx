import { Checkbox } from '@/core/components/ui/checkbox';
import { cn } from '@/lib/utils';

type Props = {
    label: string;
    name: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    error?: string;
    helperText?: string;
    required?: boolean;
    disabled?: boolean;
    className?: string;
};

/**
 * A labelled checkbox, styled to sit beside the other field components.
 *
 * The whole row is the hit target, not just the 16px box — a bare checkbox is
 * an awkward tap on a phone, and the public apply form is mostly phones.
 */
export const CheckboxField = ({
    label,
    name,
    checked,
    onChange,
    error,
    helperText,
    required = false,
    disabled = false,
    className = '',
}: Props) => (
    <div className={className} data-tour={`field-${name}`}>
        <label
            htmlFor={name}
            className={cn(
                'flex items-center gap-2.5 rounded-lg border border-gray-200 bg-white px-3 py-2.5 transition',
                disabled
                    ? 'cursor-not-allowed opacity-60'
                    : 'cursor-pointer hover:border-brand-accent/60 hover:bg-brand-accent/5',
                checked &&
                    !disabled &&
                    'border-brand-accent/60 bg-brand-accent/5',
                error && 'border-red-400 bg-red-50',
            )}
        >
            <Checkbox
                id={name}
                name={name}
                checked={checked}
                onCheckedChange={(state) => onChange(state === true)}
                disabled={disabled}
                aria-invalid={!!error}
                className="border-gray-300 data-[state=checked]:border-brand-secondary data-[state=checked]:bg-brand-secondary data-[state=checked]:text-white"
            />
            <span className="text-xs font-medium text-brand-primary select-none sm:text-sm">
                {label}
                {required && <span className="ml-1 text-red-500">*</span>}
            </span>
        </label>

        {helperText && !error && (
            <p className="mt-1 text-xs text-brand-muted">{helperText}</p>
        )}
        {error && <p className="mt-1 text-xs text-red-600">{error}</p>}
    </div>
);
