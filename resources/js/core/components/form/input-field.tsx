import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { cn } from '@/lib/utils';

type Props = {
    label?: string;
    name: string;
    type?: 'text' | 'email' | 'password' | 'number' | 'search';
    value: string | number;
    onChange?: (value: string) => void;
    error?: string;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    className?: string;
    helperText?: string;
    autoFocus?: boolean;
    inputMode?: 'text' | 'numeric' | 'tel' | 'email';
    maxLength?: number;
};

export const InputField = ({
    label,
    name,
    type = 'text',
    value,
    onChange,
    error,
    placeholder = 'Input text here',
    required = false,
    disabled = false,
    className = '',
    helperText,
    autoFocus = false,
    inputMode,
    maxLength,
}: Props) => {
    return (
        <div className={className} data-tour={`field-${name}`}>
            {label && (
                <Label htmlFor={name} className="mb-2 block">
                    {label}
                    {required && <span className="ml-1 text-red-500">*</span>}
                </Label>
            )}

            <Input
                id={name}
                name={name}
                type={type}
                value={value}
                onChange={(e) => onChange?.(e.target.value)}
                placeholder={placeholder}
                disabled={disabled}
                required={required}
                autoFocus={autoFocus}
                autoComplete={name}
                inputMode={inputMode}
                maxLength={maxLength}
                className={cn(
                    error && 'border-red-500 focus-visible:ring-red-500',
                )}
            />
            {helperText && !error && (
                <p className="mt-1 text-xs text-gray-400">{helperText}</p>
            )}
            {error && <p className="mt-1 text-sm text-red-500">{error}</p>}
        </div>
    );
};
