import { Badge } from '@/core/components/ui/badge';
import type { LogLevel } from '../types';

/**
 * ⚠️ Colour carries the same order as severity — grey, amber, red — so the
 * column scans as a gradient rather than three unrelated labels. The text is
 * kept alongside because colour alone is not readable to everyone.
 */
const STYLES: Record<LogLevel, string> = {
    info: 'bg-slate-100 text-slate-700 hover:bg-slate-100',
    warning: 'bg-amber-100 text-amber-800 hover:bg-amber-100',
    error: 'bg-red-100 text-red-700 hover:bg-red-100',
};

type Props = {
    level: LogLevel;
    label: string;
};

export const LevelBadge = ({ level, label }: Props) => (
    <Badge className={`${STYLES[level]} border-0 font-medium`}>{label}</Badge>
);
