import type { ReactNode } from 'react';
import { Button } from '@/core/components/ui/button';

type Props = {
    icon: ReactNode;
    onClick?: () => void;
    color?: 'purple' | 'blue' | 'green' | 'red' | 'gray';
    tooltip?: string;
    /** Renders as a link when set, for actions that navigate. */
    asChild?: boolean;
    children?: ReactNode;
};

const colorStyles = {
    blue: 'text-blue-500 bg-blue-50 hover:bg-blue-100 hover:text-blue-600 border-blue-100 hover:border-blue-200',
    green: 'text-emerald-500 bg-emerald-50 hover:bg-emerald-100 hover:text-emerald-600 border-emerald-100 hover:border-emerald-200',
    red: 'text-red-500 bg-red-50 hover:bg-red-100 hover:text-red-600 border-red-100 hover:border-red-200',
    gray: 'text-slate-500 bg-slate-50 hover:bg-slate-100 hover:text-slate-700 border-slate-200 hover:border-slate-300',
    purple: 'text-purple-500 bg-purple-50 hover:bg-purple-100 hover:text-purple-600 border-purple-100 hover:border-purple-200',
};

export const TableActionButton = ({
    icon,
    onClick,
    color = 'gray',
    tooltip,
    asChild = false,
    children,
}: Props) => {
    return (
        <Button
            size="icon"
            variant="outline"
            onClick={onClick}
            title={tooltip}
            asChild={asChild}
            className={`h-8 w-8 rounded-lg border p-0 shadow-none transition-all duration-150 ${colorStyles[color]}`}
        >
            {asChild ? children : icon}
        </Button>
    );
};
