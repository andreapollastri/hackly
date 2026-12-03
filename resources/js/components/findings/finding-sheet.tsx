import { Link } from '@inertiajs/react';
import { Maximize2 } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';

import { FindingDetailView } from '@/components/findings/finding-detail';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { http } from '@/lib/http';
import type { FindingDetail } from '@/types';

export function FindingSheet({ id, onOpenChange }: { id: string | null; onOpenChange: (open: boolean) => void }) {
    const [finding, setFinding] = useState<FindingDetail | null>(null);

    const load = useCallback(() => {
        if (!id) {
            return;
        }

        http.get<{ data: FindingDetail }>(`/findings/${id}`)
            .then((response) => setFinding(response.data))
            .catch(() => setFinding(null));
    }, [id]);

    useEffect(() => {
        setFinding(null);
        load();
    }, [load]);

    return (
        <Sheet open={id !== null} onOpenChange={onOpenChange}>
            <SheetContent className="w-full gap-0 overflow-y-auto sm:max-w-2xl">
                <SheetHeader className="flex-row items-center justify-between gap-2 border-b px-6 py-4 pr-12">
                    <div className="min-w-0">
                        <SheetTitle className="truncate">Finding</SheetTitle>
                        <SheetDescription className="truncate">{finding?.subject.name ?? 'Loading…'}</SheetDescription>
                    </div>
                    {id && (
                        <Button variant="ghost" size="icon-sm" asChild>
                            <Link href={`/findings/${id}`} aria-label="Open the finding page">
                                <Maximize2 />
                            </Link>
                        </Button>
                    )}
                </SheetHeader>
                <div className="px-6 py-6">
                    {finding ? (
                        <FindingDetailView finding={finding} onChange={load} />
                    ) : (
                        <div className="grid gap-4">
                            <Skeleton className="h-5 w-48" />
                            <Skeleton className="h-7 w-full" />
                            <Skeleton className="h-20 w-full" />
                            <Skeleton className="h-40 w-full" />
                        </div>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    );
}
