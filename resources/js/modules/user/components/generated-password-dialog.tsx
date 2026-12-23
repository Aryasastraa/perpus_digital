import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/core/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/core/components/ui/dialog';

export type GeneratedPassword = {
    name: string;
    email: string;
    password: string;
};

/**
 * The password the system picked for a new account, shown once.
 *
 * ⚠️ Nothing stores it in readable form after this — it is hashed on save and
 * flashed for a single request. Closing the dialog is the last chance to copy
 * it; after that the only way back is setting a new one from Edit.
 */
export const GeneratedPasswordDialog = ({
    generated,
}: {
    generated: GeneratedPassword | null;
}) => {
    const [open, setOpen] = useState(generated !== null);
    const [copied, setCopied] = useState(false);

    if (generated === null) {
        return null;
    }

    const copy = async () => {
        // `navigator.clipboard` is undefined over plain http; the field stays
        // selectable for copying by hand.
        try {
            await navigator.clipboard.writeText(generated.password);
            setCopied(true);
            toast.success('Password copied');
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            toast.error(
                'Could not copy — select the password and copy it manually',
            );
        }
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Account created</DialogTitle>
                    <DialogDescription>
                        Give this temporary password to {generated.name} (
                        {generated.email}). It is shown only once — they will be
                        asked to change it at first sign-in.
                    </DialogDescription>
                </DialogHeader>

                <div className="flex items-center gap-2">
                    <input
                        readOnly
                        value={generated.password}
                        onFocus={(event) => event.currentTarget.select()}
                        className="min-w-0 flex-1 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 font-mono text-sm text-slate-700"
                    />
                    <Button type="button" onClick={copy} className="shrink-0">
                        {copied ? (
                            <Check className="mr-2 h-4 w-4" />
                        ) : (
                            <Copy className="mr-2 h-4 w-4" />
                        )}
                        Copy
                    </Button>
                </div>

                <DialogFooter>
                    <Button variant="outline" onClick={() => setOpen(false)}>
                        Done
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
};
