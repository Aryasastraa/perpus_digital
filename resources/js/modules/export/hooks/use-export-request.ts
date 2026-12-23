import { useCallback, useState } from 'react';
import { toast } from 'sonner';
import type { PreviewResult } from '../types';

const csrf = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? '';

type Body = {
    columns: string[];
    conditions: { field: string; operator: string; value: unknown }[];
};

const post = (url: string, body: Body) =>
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            Accept: 'application/json',
        },
        body: JSON.stringify(body),
    });

/**
 * Preview and download.
 *
 * Both are POST even though neither changes anything: a condition list does not
 * fit a query string, and a GET would write filter values — names, email
 * addresses — into access logs and browser history.
 */
export const useExportRequest = () => {
    const [preview, setPreview] = useState<PreviewResult | null>(null);
    const [loading, setLoading] = useState(false);
    const [downloading, setDownloading] = useState(false);

    const runPreview = useCallback(async (dataset: string, body: Body) => {
        setLoading(true);

        try {
            const response = await post(`/export/${dataset}/preview`, body);

            if (!response.ok) {
                setPreview(null);
                toast.error(await readError(response));

                return;
            }

            const result = (await response.json()) as PreviewResult;

            setPreview(result);

            // A toast rather than a dialog. The preview table appears in the
            // same moment, and a modal would cover the thing it is announcing.
            toast.success(
                result.total === 0
                    ? 'Preview ran — no rows match these conditions.'
                    : `Preview ready — ${result.total.toLocaleString()} rows match.`,
            );
        } finally {
            setLoading(false);
        }
    }, []);

    const download = useCallback(async (dataset: string, body: Body) => {
        setDownloading(true);

        try {
            const response = await post(`/export/${dataset}/download`, body);

            if (!response.ok) {
                toast.error(await readError(response));

                return;
            }

            // Read as a blob and handed to the browser here, rather than
            // navigating: a refusal comes back as JSON, and a navigation
            // would replace the screen with it — losing the query the user
            // just built.
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = url;
            link.download = fileNameFrom(response) ?? 'export';

            // In the document and revoked a tick later, not right after
            // `click()`. The click only schedules the download; the browser
            // reads the blob afterwards, so revoking synchronously cancels
            // it with no error anywhere. Firefox also ignores `click()` on
            // an anchor that was never appended.
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 0);
        } finally {
            setDownloading(false);
        }
    }, []);

    return { preview, loading, downloading, runPreview, download, setPreview };
};

const readError = async (response: Response): Promise<string> => {
    try {
        const body = (await response.json()) as {
            message?: string;
            errors?: Record<string, string[]>;
        };

        const first = body.errors
            ? Object.values(body.errors)[0]?.[0]
            : undefined;

        return first ?? body.message ?? 'The export could not be run.';
    } catch {
        return 'The export could not be run.';
    }
};

const fileNameFrom = (response: Response): string | null => {
    const header = response.headers.get('Content-Disposition');

    return header?.match(/filename="?([^";]+)"?/)?.[1] ?? null;
};
