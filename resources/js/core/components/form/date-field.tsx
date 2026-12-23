import { format, isValid, parse } from 'date-fns';
import { CalendarIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/core/components/ui/button';
import { Calendar } from '@/core/components/ui/calendar';
import { Label } from '@/core/components/ui/label';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/core/components/ui/popover';
import { useFormCopy } from '@/core/hooks/use-form-copy';
import { yearsOf } from '@/core/lib/date-ranges';
import type { DateRangeName } from '@/core/lib/date-ranges';
import { cn } from '@/lib/utils';

type DisabledDates =
    | { type: 'before'; date: Date }
    | { type: 'after'; date: Date }
    | { type: 'range'; from: Date; to: Date }
    | { type: 'beforeToday' }
    | { type: 'afterToday' }
    | { type: 'custom'; matcher: (date: Date) => boolean };

type Props = {
    label?: string;
    name: string;
    /** Always `yyyy-MM-dd` — the wire format, not what is displayed. */
    value: string;
    onChange: (value: string) => void;
    error?: string;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    /** Which preset in `DATE_RANGES` bounds the year dropdown. */
    range?: DateRangeName;
    className?: string;
    helperText?: string;
    align?: 'start' | 'center' | 'end';
    disabledDates?: DisabledDates | DisabledDates[];
};

const resolveDisabledMatcher = (
    disabledDates: DisabledDates | DisabledDates[],
): ((date: Date) => boolean) => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const resolve = (d: DisabledDates): ((date: Date) => boolean) => {
        switch (d.type) {
            case 'before':
                return (date) => date < d.date;
            case 'after':
                return (date) => date > d.date;
            case 'range':
                return (date) => date >= d.from && date <= d.to;
            case 'beforeToday':
                return (date) => date < today;
            case 'afterToday':
                return (date) => date > today;
            case 'custom':
                return d.matcher;
        }
    };

    if (Array.isArray(disabledDates)) {
        const matchers = disabledDates.map(resolve);

        return (date: Date) => matchers.some((matcher) => matcher(date));
    }

    return resolve(disabledDates);
};

/**
 * A date picker built on the shared Calendar.
 *
 * Replaces `<input type="date">`, whose control is rendered by the browser and
 * so looks different on every platform, and whose year is a scroll away when
 * someone is entering a birth date. `captionLayout="dropdown"` puts the year
 * one click away instead.
 */
export const DateField = ({
    label,
    name,
    value,
    onChange,
    error,
    align = 'start',
    placeholder,
    required = false,
    disabled = false,
    range = 'any',
    className = '',
    helperText,
    disabledDates,
}: Props) => {
    const copy = useFormCopy();
    const [open, setOpen] = useState(false);

    const selectedDate = value
        ? parse(value, 'yyyy-MM-dd', new Date())
        : undefined;
    const isValidDate = selectedDate && isValid(selectedDate);

    // Widened to a stored value outside the preset, so it stays visible.
    const years = yearsOf(range);
    const fromYear = isValidDate
        ? Math.min(years.fromYear, selectedDate.getFullYear())
        : years.fromYear;
    const toYear = isValidDate
        ? Math.max(years.toYear, selectedDate.getFullYear())
        : years.toYear;

    const handleSelect = (date: Date | undefined) => {
        onChange(date ? format(date, 'yyyy-MM-dd') : '');
        setOpen(false);
    };

    const disabledMatcher = disabledDates
        ? resolveDisabledMatcher(disabledDates)
        : undefined;

    return (
        <div className={className} data-tour={`field-${name}`}>
            {label && (
                <Label htmlFor={name} className="mb-2 block">
                    {label}
                    {required && <span className="ml-1 text-red-500">*</span>}
                </Label>
            )}

            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <Button
                        id={name}
                        type="button"
                        variant="outline"
                        disabled={disabled}
                        className={cn(
                            'w-full justify-start text-left font-normal',
                            !isValidDate && 'text-muted-foreground',
                            error &&
                                'border-red-500 focus-visible:ring-red-500',
                        )}
                    >
                        <CalendarIcon className="mr-2 h-4 w-4" />
                        {isValidDate ? (
                            format(selectedDate, 'dd MMMM yyyy')
                        ) : (
                            <span>{placeholder ?? copy.datePlaceholder}</span>
                        )}
                    </Button>
                </PopoverTrigger>

                <PopoverContent className="w-auto p-0" align={align}>
                    <Calendar
                        mode="single"
                        selected={isValidDate ? selectedDate : undefined}
                        onSelect={handleSelect}
                        captionLayout="dropdown"
                        startMonth={new Date(fromYear, 0)}
                        endMonth={new Date(toYear, 11)}
                        defaultMonth={isValidDate ? selectedDate : new Date()}
                        autoFocus
                        disabled={disabledMatcher}
                    />
                </PopoverContent>
            </Popover>

            {helperText && !error && (
                <p className="mt-1 text-xs text-brand-muted">{helperText}</p>
            )}
            {error && <p className="mt-1 text-xs text-red-600">{error}</p>}
        </div>
    );
};
