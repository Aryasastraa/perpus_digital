import { format, parseISO } from 'date-fns';
import { CalendarIcon, X } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { Calendar } from '@/core/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/core/components/ui/popover';

type Props = {
    label: string;
    /** `Y-m-d`, or empty when that end of the range is open. */
    from: string;
    until: string;
    onChange: (range: { from?: string; until?: string }) => void;
};

/** `Y-m-d` — the format the backend filter parses, in local time. */
const toValue = (date: Date) => format(date, 'yyyy-MM-dd');

const toDate = (value: string) => (value ? parseISO(value) : undefined);

/**
 * A period filter: two open-ended bounds rather than one date.
 *
 * Either end may be left unset, and the backend treats each independently —
 * a start alone means "since", an end alone means "up to". Forcing both would
 * make "everything since March" unaskable, which is a question people actually ask.
 */
export const FilterDateRange = ({ label, from, until, onChange }: Props) => {
    const fromDate = toDate(from);
    const untilDate = toDate(until);
    const active = Boolean(from || until);

    const summary = () => {
        if (from && until) {
            return `${format(parseISO(from), 'dd MMM yyyy')} – ${format(parseISO(until), 'dd MMM yyyy')}`;
        }

        if (from) {
            return `From ${format(parseISO(from), 'dd MMM yyyy')}`;
        }

        if (until) {
            return `Until ${format(parseISO(until), 'dd MMM yyyy')}`;
        }

        return 'All time';
    };

    return (
        <div className="flex items-center gap-1 rounded-md border border-slate-200 bg-white pr-1 pl-3 transition-colors hover:border-brand-accent/50">
            <span className="text-xs font-semibold tracking-wide text-slate-400 uppercase">
                {label}
            </span>
            <div className="h-3.5 w-px bg-slate-200" />

            <Popover>
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        className="flex h-9 cursor-pointer items-center gap-2 px-2 text-sm font-medium text-brand-primary"
                    >
                        <CalendarIcon className="h-4 w-4 text-slate-400" />
                        {summary()}
                    </button>
                </PopoverTrigger>

                <PopoverContent className="w-auto p-0" align="start">
                    <Calendar
                        mode="range"
                        defaultMonth={fromDate ?? untilDate}
                        selected={{ from: fromDate, to: untilDate }}
                        onSelect={(range) =>
                            onChange({
                                from: range?.from
                                    ? toValue(range.from)
                                    : undefined,
                                until: range?.to
                                    ? toValue(range.to)
                                    : undefined,
                            })
                        }
                        numberOfMonths={2}
                    />
                </PopoverContent>
            </Popover>

            {/*
             * ⚠️ Only rendered once a bound is set. A clear button on an
             * already-empty filter is a control that does nothing, and it would
             * sit in the toolbar of every page that never uses the filter.
             */}
            {active && (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="h-6 w-6 text-slate-400 hover:text-slate-600"
                    aria-label={`Clear ${label.toLowerCase()}`}
                    onClick={() =>
                        onChange({ from: undefined, until: undefined })
                    }
                >
                    <X className="h-3.5 w-3.5" />
                </Button>
            )}
        </div>
    );
};
