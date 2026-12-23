import { Info } from 'lucide-react';
import type { Threshold } from '../types';

type Props = {
    threshold: Threshold;
};

/**
 * Says what this environment is not recording.
 *
 * ⚠️ Shown only when something is being dropped. On a machine recording
 * everything the notice would be a permanent banner saying nothing, which is
 * the kind of thing people learn to stop reading — and then miss on the one
 * environment where it matters.
 */
export const ThresholdNotice = ({ threshold }: Props) => {
    if (threshold.level === 'info') {
        return null;
    }

    return (
        <div className="mb-4 flex items-start gap-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            <Info className="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                This environment ({threshold.environment}) records{' '}
                <span className="font-semibold">
                    {threshold.label} and above
                </span>
                . Lower-level entries, including routine data changes, are not
                stored.
            </p>
        </div>
    );
};
