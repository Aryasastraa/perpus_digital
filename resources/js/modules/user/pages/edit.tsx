import { UserForm } from '../components/user-form';
import type { RoleOption, UserRow } from '../types';

type Props = {
    user: { data: UserRow };
    roles: RoleOption[];
};

const UserEdit = ({ user, roles }: Props) => (
    <UserForm roles={roles} user={user.data} />
);

export default UserEdit;
