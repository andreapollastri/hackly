import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';

/**
 * A confirmation before a request: the dialog stays open until the server answers.
 */
export function ConfirmAction({
    open,
    onOpenChange,
    title,
    description,
    confirm = 'Confirm',
    cancel = 'Cancel',
    destructive = false,
    method = 'post',
    href,
    data,
    onSuccess,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: ReactNode;
    confirm?: string;
    cancel?: string;
    destructive?: boolean;
    method?: 'post' | 'delete' | 'put' | 'patch';
    href: string;
    data?: Record<string, unknown>;
    onSuccess?: () => void;
}) {
    const [busy, setBusy] = useState(false);

    const run = () => {
        setBusy(true);
        router.visit(href, {
            method,
            data: data as never,
            preserveScroll: true,
            onSuccess: () => {
                onOpenChange(false);
                onSuccess?.();
            },
            onFinish: () => setBusy(false),
        });
    };

    return (
        <AlertDialog open={open} onOpenChange={(value) => !busy && onOpenChange(value)}>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{title}</AlertDialogTitle>
                    {description && <AlertDialogDescription>{description}</AlertDialogDescription>}
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={busy}>{cancel}</AlertDialogCancel>
                    <Button variant={destructive ? 'destructive' : 'default'} onClick={run} disabled={busy}>
                        {confirm}
                    </Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
