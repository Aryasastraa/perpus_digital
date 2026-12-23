import type { ReactNode } from 'react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/core/components/ui/alert-dialog';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
    title?: string;
    description?: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    destructive?: boolean;
    processing?: boolean;

    /**
     * Keeps the dialog up after Confirm, for callers that dismiss it themselves
     * once the request lands — so a rejected action does not leave the user
     * looking at a closed dialog with nothing changed.
     */
    keepOpenOnConfirm?: boolean;
};

export const ConfirmDialog = ({
    open,
    onOpenChange,
    onConfirm,
    title = 'Are you sure?',
    description,
    confirmLabel = 'Confirm',
    cancelLabel = 'Cancel',
    destructive = false,
    processing = false,
    keepOpenOnConfirm = false,
}: Props) => (
    <AlertDialog
        open={open}
        onOpenChange={(next) => {
            if (processing && !next) {
                return;
            }

            onOpenChange(next);
        }}
    >
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{title}</AlertDialogTitle>
                {description && (
                    <AlertDialogDescription asChild>
                        <div>{description}</div>
                    </AlertDialogDescription>
                )}
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel disabled={processing}>
                    {cancelLabel}
                </AlertDialogCancel>
                <AlertDialogAction
                    onClick={(event) => {
                        if (keepOpenOnConfirm) {
                            event.preventDefault();
                        }

                        onConfirm();
                    }}
                    disabled={processing}
                    className={
                        destructive
                            ? 'bg-destructive text-white hover:bg-destructive/90'
                            : undefined
                    }
                >
                    {processing ? 'Working…' : confirmLabel}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
);
