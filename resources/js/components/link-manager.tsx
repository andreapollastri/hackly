import { router } from '@inertiajs/react';
import { Link2 } from 'lucide-react';
import { useEffect, useState } from 'react';

import { MultiSelect } from '@/components/multi-select';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { Option } from '@/types';

/**
 * Link a target to the repositories that deploy on it, or the other way round.
 */
export function LinkManager({ title, description, options, value, href, field, placeholder }: { title: string; description: string; options: Option[]; value: string[]; href: string; field: string; placeholder: string }) {
    const [open, setOpen] = useState(false);
    const [selected, setSelected] = useState(value);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (open) {
            setSelected(value);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const save = () => {
        setBusy(true);
        router.put(href, { [field]: selected }, { preserveScroll: true, onSuccess: () => setOpen(false), onFinish: () => setBusy(false) });
    };

    return (
        <>
            <Button variant="outline" size="sm" onClick={() => setOpen(true)}>
                <Link2 /> Manage links
            </Button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    <MultiSelect options={options} value={selected} onChange={setSelected} placeholder={placeholder} />
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setOpen(false)}>
                            Cancel
                        </Button>
                        <Button onClick={save} disabled={busy}>
                            Save links
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
