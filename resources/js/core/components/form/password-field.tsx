import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import { Input } from '@/core/components/ui/input';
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
    helperText?: string;
};

export const PasswordField = ({
    label,
    name,
    value,
    onChange,
    error,
    placeholder,
    required = false,
    disabled = false,
    className = '',
    helperText,
}: Props) => {
    const [show, setShow] = useState(false);

    return (
        <div className={className} data-tour={`field-${name}`}>
            {label && (
                <Label htmlFor={name} className="mb-2 block">
                    {label}
                    {required && <span className="ml-1 text-red-500">*</span>}
                </Label>
            )}

            <div className="relative">
                <Input
                    id={name}
                    name={name}
                    type={show ? 'text' : 'password'}
                    value={value}
                    onChange={(e) => onChange?.(e.target.value)}
                    placeholder={placeholder}
                    disabled={disabled}
                    required={required}
                    autoComplete={name}
                    className={cn(
                        'pr-10',
                        error && 'border-red-500 focus-visible:ring-red-500',
                    )}
                />
                <button
                    type="button"
                    onClick={() => setShow((v) => !v)}
                    disabled={disabled}
                    className="absolute top-1/2 right-3 -translate-y-1/2 text-gray-400 transition hover:text-gray-600 disabled:pointer-events-none"
                    aria-label={show ? 'Hide password' : 'Show password'}
                >
                    {show ? (
                        <EyeOff className="h-4 w-4" />
                    ) : (
                        <Eye className="h-4 w-4" />
                    )}
                </button>
            </div>
            {helperText && !error && (
                <p className="mt-1 text-xs text-gray-400">{helperText}</p>
            )}
            {error && <p className="mt-1 text-sm text-red-500">{error}</p>}
        </div>
    );
};
