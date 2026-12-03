import { router, useForm } from '@inertiajs/react';
import { ArrowUturnLeftIcon } from '@/components/icons';
import { Ban, CircleCheck, Eye, MoreHorizontal } from 'lucide-react';
import { useState, type ComponentType } from 'react';

import { Field } from '@/components/form';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Textarea } from '@/components/ui/textarea';
import type { FindingStatus } from '@/types';

export type Transition = {
    to: FindingStatus;
    label: string;
    icon: ComponentType<{ className?: string }>;
    from: FindingStatus[];
};

export const transitions: Transition[] = [
    { to: 'ack', label: 'Acknowledge', icon: Eye, from: ['open'] },
    { to: 'fixed', label: 'Mark as fixed', icon: CircleCheck, from: ['open', 'ack'] },
    { to: 'false_positive', label: 'False positive…', icon: Ban, from: ['open', 'ack'] },
    { to: 'open', label: 'Reopen', icon: ArrowUturnLeftIcon, from: ['ack', 'fixed', 'false_positive'] },
];

export function availableTransitions(status: FindingStatus): Transition[] {
    return transitions.filter((t) => t.from.includes(status));
}

/**
 * Sends a triage change. A false positive needs a note, asked for in a dialog.
 */
export function useTriage(onDone?: () => void) {
    const [pending, setPending] = useState<{ ids: string[] } | null>(null);

    const apply = (ids: string[], status: FindingStatus) => {
        if (status === 'false_positive') {
            setPending({ ids });

            return;
        }

        const options = { preserveScroll: true, preserveState: true, onSuccess: () => onDone?.() };

        if (ids.length === 1) {
            router.post(`/findings/${ids[0]}/triage`, { status }, options);
        } else {
            router.post('/findings/triage', { ids, status }, options);
        }
    };

    const dialog = (
        <FalsePositiveDialog
            ids={pending?.ids ?? []}
            open={pending !== null}
            onOpenChange={(open) => !open && setPending(null)}
            onDone={() => {
                setPending(null);
                onDone?.();
            }}
        />
    );

    return { apply, dialog };
}

function FalsePositiveDialog({ ids, open, onOpenChange, onDone }: { ids: string[]; open: boolean; onOpenChange: (open: boolean) => void; onDone: () => void }) {
    const form = useForm({ note: '', status: 'false_positive', ids: [] as string[] });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const url = ids.length === 1 ? `/findings/${ids[0]}/triage` : '/findings/triage';
        form.transform((data) => ({ ...data, ids }));
        form.post(url, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                form.reset();
                onDone();
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{ids.length > 1 ? `Mark ${ids.length} findings as false positive` : 'Mark as false positive'}</DialogTitle>
                        <DialogDescription>
                            Explain why this is not a real issue. The note stays on the finding — also after later scans — and is included when you copy or share it.
                        </DialogDescription>
                    </DialogHeader>
                    <Field label="Note" htmlFor="fp-note" error={form.errors.note} description="At least 8 characters.">
                        <Textarea id="fp-note" rows={4} value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} autoFocus aria-invalid={!!form.errors.note} placeholder="e.g. The endpoint is behind the VPN; the scanner reached it through the allowlist." />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing || form.data.note.trim().length < 8}>
                            Mark as false positive
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function TriageMenu({ id, status, onDone }: { id: string; status: FindingStatus; onDone?: () => void }) {
    const { apply, dialog } = useTriage(onDone);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon-sm" onClick={(e) => e.stopPropagation()} aria-label="Triage">
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" onClick={(e) => e.stopPropagation()}>
                    <DropdownMenuLabel className="text-xs text-muted-foreground">Triage</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    {availableTransitions(status).map((t) => (
                        <DropdownMenuItem key={t.to} onSelect={() => apply([id], t.to)}>
                            <t.icon />
                            {t.label}
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}
