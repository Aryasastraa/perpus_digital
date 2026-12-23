import { UserForm } from '../components/user-form';
import type { RoleOption } from '../types';

const UserCreate = ({ roles }: { roles: RoleOption[] }) => (
    <UserForm roles={roles} />
);

export default UserCreate;
