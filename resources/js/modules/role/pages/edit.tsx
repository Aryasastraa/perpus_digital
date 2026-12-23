import { RoleForm } from '../components/role-form';
import type { MatrixGroup, RoleRow } from '../types';

type Props = {
    role: { data: RoleRow };
    matrix: MatrixGroup[];
};

const RoleEdit = ({ role, matrix }: Props) => (
    <RoleForm matrix={matrix} role={role.data} />
);

export default RoleEdit;
