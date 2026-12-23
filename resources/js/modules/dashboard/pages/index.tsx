import { usePage } from '@inertiajs/react';
import type { ComponentType } from 'react';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import type { SharedProps } from '@/types';
import { BarChartWidget } from '../components/bar-chart-widget';
import { BreakdownWidget } from '../components/breakdown-widget';
import { DonutWidget } from '../components/donut-widget';
import { FilterBar } from '../components/filter-bar';
import { FunnelWidget } from '../components/funnel-widget';
import { KpiGridWidget } from '../components/kpi-grid-widget';
import { ListWidget } from '../components/list-widget';
import { RankedBarsWidget } from '../components/ranked-bars-widget';
import { StackedBarWidget } from '../components/stacked-bar-widget';
import { StatWidget } from '../components/stat-widget';
import { TableWidget } from '../components/table-widget';
import type { FilterControl, FilterState, Widget } from '../types';

type Props = {
    widgets: Widget[];
    controls: FilterControl[];
    filters: FilterState;
};

/**
 * Unknown component names fall back to `StatWidget` rather than rendering
 * nothing, so a widget whose component was renamed on one side only still
 * shows its number instead of vanishing.
 */
const COMPONENTS: Record<string, ComponentType<{ widget: Widget }>> = {
    stat: StatWidget,
    list: ListWidget,
    'kpi-grid': KpiGridWidget,
    'bar-chart': BarChartWidget,
    'stacked-bar': StackedBarWidget,
    funnel: FunnelWidget,
    donut: DonutWidget,
    table: TableWidget,
    'ranked-bars': RankedBarsWidget,
    breakdown: BreakdownWidget,
};

/**
 * Display order of dashboard sections (`DashboardWidget::group()`). A group not
 * listed is appended rather than dropped, the same rule `useNavigation` follows.
 */
const GROUP_ORDER = ['General', 'System'];

/**
 * One group's panels: full-width ones stacked on top, the rest flowing into a
 * two-column masonry track underneath.
 *
 * Masonry rather than a grid: a grid row is as tall as its tallest cell, so a
 * short card either stretches or leaves a hole under itself. Columns have no
 * rows, so the hole cannot exist. The cost is that columns read top-to-bottom,
 * then across, so `order()` is not strictly left-to-right.
 *
 * `break-inside-avoid` on every item stops a column break splitting a card.
 */
const WidgetLayout = ({ items }: { items: Widget[] }) => {
    const full = items.filter((widget) => widget.size === 'full');
    const flowing = items.filter((widget) => widget.size !== 'full');

    return (
        <div className="space-y-4">
            {full.map((widget) => (
                <WidgetPanel key={widget.key} widget={widget} />
            ))}

            {flowing.length > 0 ? (
                // Two columns, every card occupying one: CSS columns cannot span a
                // subset of the track, so `sm` cards are paired up before they
                // get here to avoid wasting half a column on a single number.
                <div className="gap-4 lg:columns-2">
                    {pair(flowing).map((entry) => (
                        <div
                            key={entry.key}
                            className="mb-4 break-inside-avoid"
                        >
                            {entry.widgets.length === 2 ? (
                                <div className="grid grid-cols-2 gap-4">
                                    {entry.widgets.map((widget) => (
                                        <WidgetPanel
                                            key={widget.key}
                                            widget={widget}
                                        />
                                    ))}
                                </div>
                            ) : (
                                // A lone `sm` fills its cell rather than leaving a gap.
                                <WidgetPanel widget={entry.widgets[0]} />
                            )}
                        </div>
                    ))}
                </div>
            ) : null}
        </div>
    );
};

/**
 * Group consecutive `sm` widgets into pairs that share one masonry cell. Only
 * adjacent ones are paired, so `order()` still decides what sits beside what.
 */
const pair = (widgets: Widget[]): { key: string; widgets: Widget[] }[] => {
    const cells: { key: string; widgets: Widget[] }[] = [];

    for (const widget of widgets) {
        const last = cells.at(-1);

        if (
            widget.size === 'sm' &&
            last?.widgets.length === 1 &&
            last.widgets[0].size === 'sm'
        ) {
            last.widgets.push(widget);
            continue;
        }

        cells.push({ key: widget.key, widgets: [widget] });
    }

    return cells;
};

const WidgetPanel = ({ widget }: { widget: Widget }) => {
    const Component = COMPONENTS[widget.component] ?? StatWidget;

    return <Component widget={widget} />;
};

const DashboardIndex = ({ widgets, controls, filters }: Props) => {
    const { auth } = usePage<SharedProps>().props;

    const groups = [
        ...GROUP_ORDER,
        ...widgets
            .map((widget) => widget.group)
            .filter((group) => !GROUP_ORDER.includes(group)),
    ];

    const sections = [...new Set(groups)]
        .map((group) => ({
            group,
            items: widgets.filter((widget) => widget.group === group),
        }))
        .filter((section) => section.items.length > 0);

    return (
        <AuthenticatedLayout
            head="Dashboard"
            breadcrumbs={[{ title: 'Dashboard' }]}
        >
            <div className="space-y-6">
                <div data-tour="dashboard-header">
                    <h1 className="text-2xl font-semibold">
                        Welcome back, {auth.user?.name.split(' ')[0]}.
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Here is where things stand today.
                    </p>
                </div>

                <FilterBar controls={controls} filters={filters} />

                {sections.length > 0 ? (
                    sections.map((section) => (
                        <section
                            key={section.group}
                            className="space-y-3"
                            data-tour={`dashboard-section-${section.group}`}
                        >
                            <div
                                className="flex items-center gap-3"
                                data-tour="dashboard-section"
                            >
                                <h2 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                    {section.group}
                                </h2>
                                <span className="h-px flex-1 bg-border" />
                                <span className="text-xs text-muted-foreground">
                                    {section.items.length}
                                </span>
                            </div>
                            <WidgetLayout items={section.items} />
                        </section>
                    ))
                ) : (
                    // Reached by someone whose role grants nothing yet: a plain
                    // explanation rather than a 403.
                    <Card data-tour="dashboard-empty">
                        <CardHeader className="text-center">
                            <CardTitle>Nothing to show yet</CardTitle>
                            <CardDescription>
                                Ask an administrator to assign you a role.
                            </CardDescription>
                        </CardHeader>
                    </Card>
                )}
            </div>
        </AuthenticatedLayout>
    );
};

export default DashboardIndex;
