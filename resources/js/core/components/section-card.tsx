import type { LucideIcon } from 'lucide-react';
import { Check, Pencil, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    icon?: LucideIcon;
    title: ReactNode;
    description?: string;
    children?: ReactNode;
    isEmpty?: boolean;
    emptyText?: string;
    onEdit?: () => void;

    /**
     * Edit **in place** rather than through a modal.
     *
     * ⚠️ Three props, and they only do anything together. When `isEditing` is
     * given, the Edit button becomes Cancel/Save and the body is left to draw
     * its own fields enabled — the card owns the affordance, the caller owns
     * the inputs. Passing `onEdit` alone keeps the old behaviour, which is what
     * every existing caller relies on.
     *
     * Why not a modal: a modal is right for short profile sections and wrong for
     * a form the reader needs to read alongside other content on the page.
     */
    isEditing?: boolean;
    onCancel?: () => void;
    onSave?: () => void;

    /** Disables Cancel/Save while a save is in flight. */
    processing?: boolean;

    saveLabel?: string;

    action?: ReactNode;
    className?: string;
    bodyClassName?: string;
};

export const SectionCard = ({
    icon: Icon,
    title,
    description,
    children,
    isEmpty,
    emptyText = 'No data available',
    onEdit,
    isEditing,
    onCancel,
    onSave,
    processing = false,
    saveLabel = 'Save',
    action,
    className,
    bodyClassName,
}: Props) => {
    const inPlace = isEditing !== undefined;

    return (
        <div
            data-tour={typeof title === 'string' ? `card-${title}` : undefined}
            className={cn(
                // ⚠️ slate-200, not slate-100: these cards sit on a white
                // page, so the border is the only thing separating card from
                // ground. At slate-100 that edge measures 1.10:1 — invisible.
                'h-fit overflow-hidden rounded-md border border-slate-200 bg-white',
                className,
            )}
        >
            <div className="flex items-center justify-between gap-2 border-b border-slate-100 bg-brand-primary/5 px-4 py-2.5">
                <div className="flex items-center gap-2">
                    {Icon && (
                        <span className="flex h-6 w-6 items-center justify-center rounded-md bg-brand-accent/15 text-brand-accent">
                            <Icon size={13} strokeWidth={2} />
                        </span>
                    )}
                    <div>
                        <h2 className="text-[11px] font-semibold tracking-wide text-brand-primary uppercase">
                            {title}
                        </h2>
                        {description && (
                            <p className="mt-0.5 text-[11px] text-slate-500">
                                {description}
                            </p>
                        )}
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    {action}

                    {inPlace && isEditing ? (
                        <>
                            <button
                                type="button"
                                onClick={onCancel}
                                disabled={processing}
                                className="flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-medium text-slate-500 transition-colors hover:bg-slate-100 disabled:opacity-50"
                            >
                                <X size={11} />
                                Cancel
                            </button>
                            <button
                                type="button"
                                onClick={onSave}
                                disabled={processing}
                                className="flex items-center gap-1 rounded-md bg-brand-accent px-2 py-1 text-[11px] font-medium text-white transition-colors hover:bg-brand-accent/90 disabled:opacity-50"
                            >
                                <Check size={11} />
                                {processing ? 'Saving…' : saveLabel}
                            </button>
                        </>
                    ) : (
                        onEdit && (
                            <button
                                type="button"
                                onClick={onEdit}
                                className="flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-medium text-slate-500 transition-colors hover:bg-brand-accent/10 hover:text-brand-primary"
                            >
                                <Pencil size={11} />
                                Edit
                            </button>
                        )
                    )}
                </div>
            </div>
            <div className={cn('px-4 py-3.5', bodyClassName)}>
                {isEmpty ? (
                    <p className="text-xs text-slate-400 italic">{emptyText}</p>
                ) : (
                    children
                )}
            </div>
        </div>
    );
};
