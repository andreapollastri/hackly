import { Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Globe, KeyRound, MoreHorizontal, Pause, Pencil, Play, Plus, Search, ShieldCheck, Trash2, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { OwnershipBadge, TargetStatusBadge } from '@/components/badges';
import { ConfirmAction } from '@/components/confirm-action';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination, withQuery } from '@/components/pagination';
import { StartScanDialog } from '@/components/scans/start-scan-dialog';
import { SeverityCounts } from '@/components/severity';
import { TargetFormDialog } from '@/components/targets/target-dialogs';
import { RelativeTime } from '@/components/time';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { plural } from '@/lib/format';
import type { Paginated, Profile, Target } from '@/types';

type Filters = { q: string; ownership: 'verified' | 'pending' | null; status: string | null; sort: string };

export default function TargetsIndex({ targets, filters, total, profiles }: { targets: Paginated<Target>; filters: Filters; total: number; profiles: Profile[] }) {
    const [creating, setCreating] = useState(() => new URLSearchParams(window.location.search).has('new'));
    const [q, setQ] = useState(filters.q);
    const first = useRef(true);

    const visit = (params: Record<string, string | null>) => router.get(withQuery({ ...params, page: null, new: null }), {}, { preserveState: true, preserveScroll: true, replace: true });

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(() => q !== filters.q && visit({ q: q || null }), 300);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const filtered = Boolean(filters.q || filters.ownership || filters.status);

    return (
        <AppLayout title="Targets" breadcrumbs={[{ title: 'Attack surface' }, { title: 'Targets' }]}>
            <PageHeader
                title="Targets"
                description="Domains you own. Each one is verified through DNS before it can be scanned."
                actions={
                    <Button onClick={() => setCreating(true)}>
                        <Plus /> Add target
                    </Button>
                }
            />

            {total === 0 ? (
                <div className="rounded-xl border border-dashed">
                    <EmptyState
                        icon={Globe}
                        title="Add your first target"
                        description="A target is a domain you own. After a quick DNS ownership check you can run attack-surface scans against it."
                        action={
                            <Button onClick={() => setCreating(true)}>
                                <Plus /> Add target
                            </Button>
                        }
                    />
                </div>
            ) : (
                <div className="grid gap-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative w-full sm:w-72">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search domains…" className="h-8 pl-8" />
                        </div>
                        <Select value={filters.ownership ?? 'all'} onValueChange={(value) => visit({ ownership: value === 'all' ? null : value })}>
                            <SelectTrigger size="sm">
                                <ShieldCheck className="size-3.5" />
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Any ownership</SelectItem>
                                <SelectItem value="verified">Verified</SelectItem>
                                <SelectItem value="pending">Pending verification</SelectItem>
                            </SelectContent>
                        </Select>
                        <Select value={filters.status ?? 'all'} onValueChange={(value) => visit({ status: value === 'all' ? null : value })}>
                            <SelectTrigger size="sm">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Any status</SelectItem>
                                <SelectItem value="active">Active</SelectItem>
                                <SelectItem value="paused">Paused</SelectItem>
                            </SelectContent>
                        </Select>
                        {filtered && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => {
                                    setQ('');
                                    visit({ q: null, ownership: null, status: null });
                                }}
                            >
                                <X /> Reset
                            </Button>
                        )}
                    </div>

                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        {targets.data.length === 0 ? (
                            <EmptyState icon={Search} title="No targets match" description="Try another search or reset the filters." />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead>
                                            <button type="button" className="inline-flex items-center gap-1 hover:text-foreground" onClick={() => visit({ sort: filters.sort === 'value' ? '-value' : 'value' })}>
                                                Domain {filters.sort === 'value' ? <ArrowUp className="size-3" /> : filters.sort === '-value' ? <ArrowDown className="size-3" /> : null}
                                            </button>
                                        </TableHead>
                                        <TableHead>Ownership</TableHead>
                                        <TableHead className="hidden md:table-cell">Status</TableHead>
                                        <TableHead>Open issues</TableHead>
                                        <TableHead className="hidden lg:table-cell">Last scan</TableHead>
                                        <TableHead className="w-10" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {targets.data.map((target) => (
                                        <TargetRow key={target.id} target={target} profiles={profiles} />
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                        <div className="border-t">
                            <Pagination meta={targets.meta} noun="targets" />
                        </div>
                    </div>
                </div>
            )}
            <TargetFormDialog open={creating} onOpenChange={setCreating} />
        </AppLayout>
    );
}

function TargetRow({ target, profiles }: { target: Target; profiles: Profile[] }) {
    const [dialog, setDialog] = useState<'scan' | 'edit' | 'delete' | 'token' | null>(null);

    return (
        <TableRow className="cursor-pointer" onClick={() => router.visit(`/targets/${target.id}`)}>
            <TableCell>
                <div className="flex items-center gap-3">
                    <div className="flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted/40">
                        <Globe className="size-4 text-muted-foreground" />
                    </div>
                    <div className="min-w-0">
                        <Link href={`/targets/${target.id}`} className="block truncate font-medium hover:underline" onClick={(e) => e.stopPropagation()}>
                            {target.value}
                        </Link>
                        <p className="text-xs text-muted-foreground">{target.repositories_count > 0 ? `${plural(target.repositories_count, 'linked repository', 'linked repositories')}` : 'No linked repository'}</p>
                    </div>
                </div>
            </TableCell>
            <TableCell>
                <OwnershipBadge verified={target.verified} />
            </TableCell>
            <TableCell className="hidden md:table-cell">
                <TargetStatusBadge status={target.status} />
            </TableCell>
            <TableCell>
                <SeverityCounts counts={target.scanned ? target.open : null} href={(severity) => `/targets/${target.id}?severity[]=${severity}`} />
            </TableCell>
            <TableCell className="hidden text-muted-foreground lg:table-cell">
                <RelativeTime value={target.last_scan?.created_at} empty="Never" />
            </TableCell>
            <TableCell onClick={(e) => e.stopPropagation()}>
                <div className="flex items-center justify-end gap-1">
                    {target.verified ? (
                        <Button variant="outline" size="xs" onClick={() => setDialog('scan')} disabled={target.status !== 'active'}>
                            <Play /> Scan
                        </Button>
                    ) : (
                        <Button variant="outline" size="xs" asChild>
                            <Link href={`/targets/${target.id}`}>
                                <ShieldCheck /> Verify
                            </Link>
                        </Button>
                    )}
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="ghost" size="icon-sm" aria-label="More">
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem onSelect={() => setDialog('edit')}>
                                <Pencil /> Edit
                            </DropdownMenuItem>
                            <DropdownMenuItem onSelect={() => router.post(`/targets/${target.id}/status`, {}, { preserveScroll: true })}>
                                {target.status === 'active' ? <Pause /> : <Play />}
                                {target.status === 'active' ? 'Pause target' : 'Resume target'}
                            </DropdownMenuItem>
                            {!target.verified && (
                                <DropdownMenuItem onSelect={() => setDialog('token')}>
                                    <KeyRound /> New verification token
                                </DropdownMenuItem>
                            )}
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" onSelect={() => setDialog('delete')}>
                                <Trash2 /> Delete
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
                <StartScanDialog
                    kind="target"
                    open={dialog === 'scan'}
                    onOpenChange={(open) => !open && setDialog(null)}
                    profiles={profiles}
                    subject={{ id: target.id, name: target.value, linked: target.repositories_count > 0 }}
                />
                <TargetFormDialog open={dialog === 'edit'} onOpenChange={(open) => !open && setDialog(null)} target={target} />
                <ConfirmAction
                    open={dialog === 'token'}
                    onOpenChange={(open) => !open && setDialog(null)}
                    title="Issue a new verification token?"
                    description="The current TXT value stops working. Only do this if the token leaked or you want to start over."
                    confirm="New token"
                    href={`/targets/${target.id}/token`}
                />
                <ConfirmAction
                    open={dialog === 'delete'}
                    onOpenChange={(open) => !open && setDialog(null)}
                    title={`Delete ${target.value}?`}
                    description="Its scans and findings are deleted too. This cannot be undone."
                    confirm="Delete target"
                    destructive
                    method="delete"
                    href={`/targets/${target.id}`}
                />
            </TableCell>
        </TableRow>
    );
}
