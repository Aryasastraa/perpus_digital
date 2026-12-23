export type GuideStep = {
    /** A `[data-tour]` selector; omitted, the step is a centred card. */
    element?: string;
    title: string;
    description: string;
};

export type PageGuide = {
    /** The sidebar module key, so the guide page lists only screens the user has. */
    key: string;
    title: string;
    /** Where the guide page sends "Mulai tur". */
    url: string;
    /** One line for the guide page card. */
    summary: string;
    /** Which URLs this tour belongs to. Defaults to `url` and everything under it. */
    match?: RegExp;
    steps: GuideStep[];
    /** The header button's step, worded for this page. */
    action?: string;
    /** Screens under `url` with a tour of their own, such as the create form. */
    screens?: { match: RegExp; steps: GuideStep[] }[];
};

export type GuideTask = {
    title: string;
    /** Shown when the reader holds any of these; omitted, shown to everyone who sees the guide. */
    permission?: string | string[];
    steps: string[];
    note?: string;
};
