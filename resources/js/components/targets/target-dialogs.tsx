import { useForm } from '@inertiajs/react';
import { Globe } from 'lucide-react';
import { useEffect } from 'react';

import { Field } from '@/components/form';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { Target } from '@/types';

export function TargetFormDialog({ open, onOpenChange, target }: { open: boolean; onOpenChange: (open: boolean) => void; target?: Target }) {
    const form = useForm({ value: target?.value ?? '', authorization_note: target?.authorization_note ?? '' });

    useEffect(() => {
        if (open) {
            form.setData({ value: target?.value ?? '', authorization_note: target?.authorization_note ?? '' });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => onOpenChange(false) };

        if (target) {
            form.patch(`/targets/${target.id}`, options);
        } else {
            form.post('/targets', options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>{target ? `Edit ${target.value}` : 'Add a target'}</DialogTitle>
                        <DialogDescription>
                            {target ? 'Changing the domain resets its ownership verification.' : 'Next you will publish a DNS TXT record to prove you control the domain.'}
                        </DialogDescription>
                    </DialogHeader>
                    <Field
                        label="Domain"
                        htmlFor="target-value"
                        error={form.errors.value}
                        description={target?.verified ? 'Locked after verification. Add a new target to scan a different domain.' : 'A domain or subdomain you control. Pasting a URL is fine.'}
                    >
                        <div className="relative">
                            <Globe className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                id="target-value"
                                className="pl-9"
                                placeholder="example.com"
                                autoFocus={!target}
                                disabled={target?.verified}
                                value={form.data.value}
                                onChange={(e) => form.setData('value', e.target.value)}
                                aria-invalid={!!form.errors.value}
                            />
                        </div>
                    </Field>
                    <Field label="Authorization reference" htmlFor="target-note" optional error={form.errors.authorization_note} description="Where the permission to test this target is documented.">
                        <Textarea
                            id="target-note"
                            rows={2}
                            placeholder="e.g. Pentest agreement #2026-14, owner: security@example.com"
                            value={form.data.authorization_note}
                            onChange={(e) => form.setData('authorization_note', e.target.value)}
                        />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {target ? 'Save' : 'Add target'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
