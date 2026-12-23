import { Check, ChevronDown } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/core/components/ui/popover';
import { useFormCopy } from '@/core/hooks/use-form-copy';
import { cn } from '@/lib/utils';
import type { SelectFieldOption } from './select-field';

type Props = {
    label?: string;
    name: string;
    value: string;
    onChange?: (value: string) => void;
    options: SelectFieldOption[];
    error?: string;
    placeholder?: string;
    searchPlaceholder?: string;
    required?: boolean;
    disabled?: boolean;
    className?: string;
    contentClassName?: string;
    helperText?: string;
};

/**
 * `SelectField` with a search box, for lists too long to scroll through.
 */
export const ComboboxField = ({
    label,
    name,
    value,
    onChange,
    options,
    error,
    placeholder,
    searchPlaceholder = 'Type to search…',
    required = false,
    disabled = false,
    className = '',
    contentClassName,
    helperText,
}: Props) => {
    const copy = useFormCopy();
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const inputRef = useRef<HTMLInputElement>(null);
    const listRef = useRef<HTMLDivElement>(null);

    const filtered = useMemo(() => {
        const terms = query.trim().toLowerCase().split(/\s+/).filter(Boolean);

        return options.filter((option) => {
            const label = option.label.toLowerCase();

            return terms.every((term) => label.includes(term));
        });
    }, [options, query]);

    const selected = options.find((option) => option.value === value);

    const close = () => {
        setOpen(false);
        setQuery('');
        setActive(0);
    };

    const commit = (option: SelectFieldOption) => {
        if (option.disabled) {
            return;
        }

        onChange?.(option.value);
        close();
    };

    const move = (next: number) => {
        setActive(next);
        listRef.current
            ?.querySelector(`[data-index="${next}"]`)
            ?.scrollIntoView({ block: 'nearest' });
    };

    return (
        <div className={className} data-tour={`field-${name}`}>
            {label && (
                <Label htmlFor={name} className="mb-2 block">
                    {label}
                    {required && <span className="ml-1 text-red-500">*</span>}
                </Label>
            )}

            <Popover
                open={open}
                onOpenChange={(next) => (next ? setOpen(true) : close())}
            >
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        id={name}
                        role="combobox"
                        aria-expanded={open}
                        disabled={disabled}
                        className={cn(
                            'flex h-9 w-full items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none',
                            'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            'disabled:cursor-not-allowed disabled:opacity-50',
                            error &&
                                'border-red-500 focus-visible:border-red-500 focus-visible:ring-red-500/50',
                        )}
                    >
                        <span
                            className={cn(
                                'truncate',
                                !selected && 'text-muted-foreground',
                            )}
                        >
                            {selected?.label ??
                                placeholder ??
                                copy.selectPlaceholder}
                        </span>
                        <ChevronDown className="h-4 w-4 shrink-0 opacity-50" />
                    </button>
                </PopoverTrigger>

                <PopoverContent
                    align="start"
                    className={cn(
                        'w-[max(var(--radix-popover-trigger-width),18rem)] p-0',
                        contentClassName,
                    )}
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        inputRef.current?.focus();
                    }}
                >
                    <div className="border-b p-2">
                        <Input
                            ref={inputRef}
                            value={query}
                            onChange={(event) => {
                                setQuery(event.target.value);
                                setActive(0);
                            }}
                            onKeyDown={(event) => {
                                if (event.key === 'ArrowDown') {
                                    event.preventDefault();
                                    move(
                                        Math.min(
                                            active + 1,
                                            filtered.length - 1,
                                        ),
                                    );
                                } else if (event.key === 'ArrowUp') {
                                    event.preventDefault();
                                    move(Math.max(active - 1, 0));
                                } else if (event.key === 'Enter') {
                                    // Inside a form, Enter would submit it.
                                    event.preventDefault();

                                    if (filtered[active]) {
                                        commit(filtered[active]);
                                    }
                                }
                            }}
                            placeholder={searchPlaceholder}
                            className="h-8"
                        />
                    </div>

                    <div
                        ref={listRef}
                        role="listbox"
                        className="max-h-72 overflow-y-auto p-1"
                    >
                        {filtered.map((option, index) => (
                            <button
                                key={option.value}
                                type="button"
                                role="option"
                                data-index={index}
                                aria-selected={option.value === value}
                                disabled={option.disabled}
                                onClick={() => commit(option)}
                                onMouseMove={() => setActive(index)}
                                className={cn(
                                    'flex w-full items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-left text-sm',
                                    'disabled:pointer-events-none disabled:opacity-50',
                                    index === active && 'bg-accent',
                                )}
                            >
                                <span className="truncate">{option.label}</span>
                                {option.value === value && (
                                    <Check className="h-4 w-4 shrink-0" />
                                )}
                            </button>
                        ))}

                        {filtered.length === 0 && (
                            <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                                No match
                            </p>
                        )}
                    </div>
                </PopoverContent>
            </Popover>

            {helperText && !error && (
                <p className="mt-1 text-xs text-gray-400">{helperText}</p>
            )}
            {error && <p className="mt-1 text-sm text-red-500">{error}</p>}
        </div>
    );
};
