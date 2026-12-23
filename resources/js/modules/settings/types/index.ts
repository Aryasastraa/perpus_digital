/**
 * One catalogue on the settings landing page.
 *
 * `icon` is a name, not a component: props arrive as JSON, so the card resolves
 * it against a map of its own.
 */
export type CatalogueCard = {
    key: string;
    label: string;
    description: string;
    href: string;
    icon: string;
    /** Null on a card that is not a list of anything — General holds values. */
    count: number | null;
    unit: string;
};
