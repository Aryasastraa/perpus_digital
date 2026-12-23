import type { FunnelData, Widget } from '../types';
import { WidgetShell } from './widget-shell';

type Props = { widget: Widget };

/** Darkening bars as the funnel narrows, so depth reads at a glance. */
const SHADES = ['#0f4172', '#2c6ba8', '#ffbd59', '#10b981'];

/**
 * ⚠️ Each bar is a share of the **top** stage, not of the one above it.
 * Chaining ratios makes every bar read 100% as soon as the stage above empties,
 * which looks like perfect conversion and means the opposite.
 */
export const FunnelWidget = ({ widget }: Props) => {
    const data = widget.data as unknown as FunnelData;

    return (
        <WidgetShell widget={widget}>
            <div className="space-y-4">
                {data.stages.map((stage, index) => (
                    <div key={stage.label}>
                        <div className="flex items-baseline justify-between text-sm">
                            <span className="font-medium">{stage.label}</span>
                            <span className="tabular-nums">
                                {stage.value.toLocaleString('en-US')}
                                <span className="ml-1.5 text-xs text-muted-foreground">
                                    ({stage.percent}%)
                                </span>
                            </span>
                        </div>
                        <div className="mt-1.5 h-3 overflow-hidden rounded-full bg-muted">
                            <div
                                className="h-full rounded-full transition-all"
                                style={{
                                    // A non-zero stage always shows a sliver, so
                                    // "a few" never renders identically to "none".
                                    width:
                                        stage.value > 0
                                            ? `${Math.max(stage.percent, 1.5)}%`
                                            : '0%',
                                    background: SHADES[index] ?? '#94a3b8',
                                }}
                            />
                        </div>
                    </div>
                ))}
            </div>
        </WidgetShell>
    );
};
