import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

/**
 * The tab strip, shared by every screen that needs one.
 *
 * ⚠️ It lived in the Settings module and was called `SettingsTabs` until Export
 * needed the same control. A shared component named after one of its callers
 * invites the next screen to copy it instead of importing it — which is how the
 * two tab bars this codebase already carries came to exist.
 */

export type Tab = {
    key: string;
    label: string;
    icon?: LucideIcon;
    count?: number;

    /**
     * Where this tab lives, when it is a screen of its own.
     *
     * A strip must not mix routing with in-place switching: tabs that swap
     * content in place share one address, so nobody can link a colleague to the
     * second one.
     *
     * ⚠️ Absent on the active tab, which then draws as plain text. A link to the
     * screen already on display is a no-op that still costs a round trip.
     */
    href?: string;
};

type Props = {
    tabs: Tab[];
    active: string;

    /**
     * Switch tabs in place instead of navigating.
     *
     * ⚠️ Either every tab carries an `href` or none does — a strip where some
     * entries change the URL and others quietly change the panel is the exact
     * confusion the note above records. Passing this is the caller declaring
     * the whole strip is in-page; the export screen is one query with two
     * outputs, so its tabs have nothing to address.
     */
    onSelect?: (key: string) => void;
};

export const TabStrip = ({ tabs, active, onSelect }: Props) => {
    return (
        <div className="mb-4 flex items-center gap-1 overflow-x-auto rounded-md border border-slate-200 bg-white px-3">
            {tabs.map(({ key, label, icon: Icon, count, href }) => {
                const className = `flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-xs font-semibold transition-colors ${
                    active === key
                        ? 'border-brand-accent text-brand-accent'
                        : 'border-transparent text-slate-400 hover:text-brand-accent'
                }`;

                const body = (
                    <>
                        {Icon && <Icon size={14} />}
                        {label}
                        {count !== undefined && (
                            <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                {count}
                            </span>
                        )}
                    </>
                );

                if (onSelect) {
                    return (
                        <button
                            key={key}
                            type="button"
                            onClick={() => onSelect(key)}
                            className={className}
                        >
                            {body}
                        </button>
                    );
                }

                return href === undefined ? (
                    <span key={key} className={className}>
                        {body}
                    </span>
                ) : (
                    <Link key={key} href={href} className={className}>
                        {body}
                    </Link>
                );
            })}
        </div>
    );
};
