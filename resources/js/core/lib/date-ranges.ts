/**
 * How far back and ahead a date picker's year dropdown reaches, counted from
 * the current year so the ranges never go stale.
 *
 * This is the one place to widen or narrow them. A field takes a preset either
 * explicitly (`<DateField range="validity">`) or, when its key is only known at
 * runtime, through `DATE_FIELD_RANGES` below.
 */
export const DATE_RANGES = {
    /** Date of birth. */
    birth: { yearsBack: 80, yearsAhead: 0 },

    /** Things that already happened: issue dates, work history. */
    past: { yearsBack: 60, yearsAhead: 0 },

    /** Expiry dates — a lapsed document is still recorded, a valid one runs for years. */
    validity: { yearsBack: 20, yearsAhead: 20 },

    /** Planned dates: appointments, deadlines, launches, renewals. */
    schedule: { yearsBack: 5, yearsAhead: 5 },

    /** Anything unclassified, e.g. filters and admin-defined custom fields. */
    any: { yearsBack: 80, yearsAhead: 20 },
} as const;

export type DateRangeName = keyof typeof DATE_RANGES;

/**
 * Presets for fields whose key arrives from the server — dynamic form
 * fields and export filters. Matched on the last segment of
 * the key, so `document.expired_date` reads `expired_date`.
 */
export const DATE_FIELD_RANGES: Record<string, DateRangeName> = {
    birth_date: 'birth',

    date_of_issue: 'past',
    issued_at: 'past',
    start_date: 'past',
    end_date: 'past',
    msc_registered_at: 'past',

    expired_date: 'validity',
    expires_at: 'validity',

    onboarding_date: 'schedule',
    active_until: 'schedule',
    flight_date: 'schedule',
    return_date: 'schedule',
    signing_date: 'schedule',
    embark_date: 'schedule',
    disembark_date: 'schedule',
    submission_date: 'schedule',
    appointment_date: 'schedule',
    assignment_date: 'schedule',
    estimated_date: 'schedule',
};

export const dateRangeFor = (fieldKey: string): DateRangeName =>
    DATE_FIELD_RANGES[fieldKey.split('.').pop() ?? fieldKey] ?? 'any';

export const yearsOf = (range: DateRangeName) => {
    const thisYear = new Date().getFullYear();
    const { yearsBack, yearsAhead } = DATE_RANGES[range];

    return { fromYear: thisYear - yearsBack, toYear: thisYear + yearsAhead };
};
