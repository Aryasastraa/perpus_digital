import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

/**
 * Shows a refusal that has no form field to sit under, such as a delete the
 * server turned down. Without this the click simply appears to do nothing.
 */
export function useErrorToast(key: string): void {
    const { errors } = usePage().props;
    const message = errors?.[key];

    // Keyed on the `errors` object, so the same refusal twice shows twice.
    useEffect(() => {
        if (message) {
            toast.error(String(message));
        }
    }, [errors, message]);
}
