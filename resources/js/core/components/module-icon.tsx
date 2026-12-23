import { Boxes } from 'lucide-react';
import { ICONS } from '@/core/hooks/use-navigation';

type Props = {
    /** Lucide icon name chosen in PHP, e.g. `Users`. */
    name: string;
    className?: string;
};

/**
 * Draws an icon named by the backend.
 *
 * ⚠️ Falls back to a neutral box rather than rendering nothing, the same
 * contract the sidebar has always had: an unrecognised icon name must never be
 * able to hide the thing it belongs to. A widget with a typo in `icon()` still
 * appears and still shows its number.
 */
export const ModuleIcon = ({ name, className }: Props) => {
    const Icon = ICONS[name] ?? Boxes;

    return <Icon className={className} />;
};
