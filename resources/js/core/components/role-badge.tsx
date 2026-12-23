import { Badge } from '@/core/components/ui/badge';

const roleColors: Record<string, string> = {
    'super-admin': 'bg-purple-100 text-purple-800 border-purple-200',
    admin: 'bg-orange-100 text-orange-800 border-orange-200',
    user: 'bg-gray-100 text-gray-800 border-gray-200',
};

const formatRole = (role: string): string =>
    role
        .split('-')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');

export const RoleBadge = ({ role }: { role: string }) => {
    const colorClass =
        roleColors[role.toLowerCase()] ||
        'bg-gray-100 text-gray-800 border-gray-200';

    return (
        <Badge variant="outline" className={`${colorClass} font-medium`}>
            {formatRole(role)}
        </Badge>
    );
};
