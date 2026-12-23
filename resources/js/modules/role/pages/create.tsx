import { RoleForm } from '../components/role-form';
import type { MatrixGroup } from '../types';

const RoleCreate = ({ matrix }: { matrix: MatrixGroup[] }) => (
    <RoleForm matrix={matrix} />
);

export default RoleCreate;
