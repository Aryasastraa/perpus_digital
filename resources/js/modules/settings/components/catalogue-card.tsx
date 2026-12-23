import { Link } from '@inertiajs/react';
import { Layers, SlidersHorizontal } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { CatalogueCard as Catalogue } from '../types';

/**
 * Resolved from a name the server sends rather than passed as a component.
 * Props cross the wire as JSON, so an icon cannot travel as itself — and a
 * catalogue whose name is not here still draws, with `Layers`, instead of
 * throwing on a screen that exists to be the way in to everything else.
 */
const ICONS: Record<string, LucideIcon> = {
    Layers,
    SlidersHorizontal,
};

export const CatalogueCard = ({ catalogue }: { catalogue: Catalogue }) => {
    const Icon = ICONS[catalogue.icon] ?? Layers;

    return (
        <Link
            href={catalogue.href}
            data-tour={`settings-${catalogue.key}`}
            className="group flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-6 transition-colors hover:border-brand-accent focus-visible:border-brand-accent focus-visible:ring-2 focus-visible:ring-brand-accent/40 focus-visible:outline-none"
        >
            <div className="flex items-center gap-4">
                <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-primary/5 text-brand-primary transition-colors group-hover:bg-brand-accent/15">
                    <Icon className="size-6" />
                </span>
                <h2 className="text-lg font-semibold text-brand-primary">
                    {catalogue.label}
                </h2>
            </div>

            <p className="text-base text-slate-500">{catalogue.description}</p>

            {/* Omitted rather than shown as 0 when the card is not a list:
                "0 settings" reads as nothing configured, where the truth is
                that counting is the wrong question for it. */}
            {catalogue.count !== null && (
                <p className="mt-auto text-sm font-medium text-slate-400">
                    {catalogue.count} {catalogue.unit}
                </p>
            )}
        </Link>
    );
};
