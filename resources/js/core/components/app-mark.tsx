import { LayoutGrid } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Placeholder app logo. Replace the icon with `<img src="/logo.svg" />` (put
 * the file in `public/`) once the project has a real mark.
 */
export const AppMark = ({ className }: { className?: string }) => (
    <div
        className={cn(
            'flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-primary text-brand-accent',
            className,
        )}
    >
        <LayoutGrid className="size-1/2" />
    </div>
);
