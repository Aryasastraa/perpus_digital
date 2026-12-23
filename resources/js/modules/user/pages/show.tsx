import { Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { RoleBadge } from '@/core/components/role-badge';
import { Badge } from '@/core/components/ui/badge';
import { Button } from '@/core/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/core/components/ui/card';
import { useCan } from '@/core/hooks/use-access';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import type { UserRow } from '../types';

const Row = ({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) => (
    <div className="grid grid-cols-3 gap-4 py-3">
        <dt className="text-sm text-muted-foreground">{label}</dt>
        <dd className="col-span-2 text-sm">{children}</dd>
    </div>
);

const UserShow = ({ user: { data: user } }: { user: { data: UserRow } }) => {
    const canUpdate = useCan('user.update');

    return (
        <AuthenticatedLayout
            head={user.name}
            breadcrumbs={[
                { title: 'User Management', href: '/users' },
                { title: user.name },
            ]}
            headerAction={
                canUpdate && (
                    <Button asChild size="sm">
                        <Link href={`/users/${user.id}/edit`}>
                            <Pencil className="size-4" />
                            Edit
                        </Link>
                    </Button>
                )
            }
        >
            <Card className="max-w-2xl" data-tour="user-profile">
                <CardHeader>
                    <CardTitle>{user.name}</CardTitle>
                </CardHeader>
                <CardContent>
                    <dl className="divide-y">
                        <Row label="Email">{user.email}</Row>

                        <Row label="Roles">
                            {user.roles?.length ? (
                                <div className="flex flex-wrap gap-1">
                                    {user.roles.map((role) => (
                                        <RoleBadge
                                            key={role.id}
                                            role={role.name}
                                        />
                                    ))}
                                </div>
                            ) : (
                                <span className="text-muted-foreground">—</span>
                            )}
                        </Row>

                        <Row label="Last signed in">
                            {user.last_login_at ? (
                                new Date(user.last_login_at).toLocaleString()
                            ) : (
                                <Badge variant="outline">Never</Badge>
                            )}
                        </Row>

                        <Row label="Must change password">
                            {user.should_change_password ? 'Yes' : 'No'}
                        </Row>
                    </dl>
                </CardContent>
            </Card>
        </AuthenticatedLayout>
    );
};

export default UserShow;
