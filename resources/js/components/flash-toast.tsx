import { usePage } from '@inertiajs/react';
import { CheckCircle2, X, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';
import type { Toast } from '@/types';

const AUTO_DISMISS_MS = 6000;

export default function FlashToast() {
    const toast = usePage().flash.toast;
    const [dismissed, setDismissed] = useState<Toast | null>(null);

    useEffect(() => {
        if (!toast) {
            return;
        }

        const timer = setTimeout(() => setDismissed(toast), AUTO_DISMISS_MS);

        return () => clearTimeout(timer);
    }, [toast]);

    if (!toast || dismissed === toast) {
        return null;
    }

    const Icon = toast.type === 'success' ? CheckCircle2 : XCircle;

    return (
        <div
            role="status"
            className={cn(
                'mb-6 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
                toast.type === 'success'
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200'
                    : 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
            )}
        >
            <Icon aria-hidden className="mt-0.5 size-4 shrink-0" />
            <p className="flex-1">{toast.message}</p>
            <button
                type="button"
                onClick={() => setDismissed(toast)}
                aria-label="Dismiss"
                className="opacity-60 hover:opacity-100"
            >
                <X aria-hidden className="size-4" />
            </button>
        </div>
    );
}
