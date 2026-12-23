import { Link, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { ConfirmDialog } from '@/core/components/confirm-dialog';
import { TableActionButton } from './table-action-button';

type Props = {
    editHref?: string;
    deleteHref?: string;
    /** Named in the confirmation, e.g. "Budi Santoso". */
    label: string;
    /** Explains what deleting does — and does not — do. */
    deleteDescription?: ReactNode;
    canEdit?: boolean;
    canDelete?: boolean;
};

/**
 * Edit and delete for one table row, with a real confirmation dialog.
 *
 * The old system called `confirm()` inline in each list page, which is
 * unstyled and easy to forget entirely on the one page where the deletion
 * actually matters.
 */
export const RowActions = ({
    editHref,
    deleteHref,
    label,
    deleteDescription,
    canEdit = true,
    canDelete = true,
}: Props) => {
    const [confirming, setConfirming] = useState(false);

    const showEdit = canEdit && editHref;
    const showDelete = canDelete && deleteHref;

    if (!showEdit && !showDelete) {
        return null;
    }

    return (
        <div className="flex gap-2">
            {showEdit && (
                <TableActionButton
                    color="green"
                    tooltip={`Edit ${label}`}
                    icon={<Pencil className="h-3.5 w-3.5" />}
                    asChild
                >
                    <Link href={editHref} aria-label={`Edit ${label}`}>
                        <Pencil className="h-3.5 w-3.5" />
                    </Link>
                </TableActionButton>
            )}

            {showDelete && (
                <>
                    <TableActionButton
                        color="red"
                        tooltip={`Delete ${label}`}
                        icon={<Trash2 className="h-3.5 w-3.5" />}
                        onClick={() => setConfirming(true)}
                    />

                    <ConfirmDialog
                        open={confirming}
                        onOpenChange={setConfirming}
                        onConfirm={() => router.delete(deleteHref)}
                        description={deleteDescription}
                        confirmLabel="Delete"
                        destructive
                    />
                </>
            )}
        </div>
    );
};
