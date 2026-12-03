import { Link, router } from '@inertiajs/react';
import { Download, FileText, FolderGit2, Globe, MoreHorizontal, RotateCw, Square, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { ProfileBadge, ScanStatusBadge } from '@/components/badges';
import { ConfirmAction } from '@/components/confirm-action';
import { ScanProgress } from '@/components/scans/scan-progress';
import { SeverityCounts } from '@/components/severity';
import { RelativeTime } from '@/components/time';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { shortId } from '@/lib/format';
import type { Scan } from '@/types';

export function scanHref(scan: Pick<Scan, 'id' | 'kind'>): string {
    return scan.kind === 'repository' ? `/repo-scans/${scan.id}` : `/scans/${scan.id}`;
}

export function ScansTable({ scans, showSubject = true }: { scans: Scan[]; showSubject?: boolean }) {
    return (
        <Table>
            <TableHeader>
                <TableRow className="hover:bg-transparent">
                    {showSubject && <TableHead>{scans[0]?.kind === 'repository' ? 'Repository' : 'Target'}</TableHead>}
                    <TableHead>Status</TableHead>
                    <TableHead className="hidden sm:table-cell">Profile</TableHead>
                    <TableHead className="hidden md:table-cell">Progress</TableHead>
                    <TableHead>Issues</TableHead>
                    <TableHead className="hidden lg:table-cell">Started</TableHead>
                    <TableHead className="hidden xl:table-cell">Duration</TableHead>
                    <TableHead className="w-10" />
                </TableRow>
            </TableHeader>
            <TableBody>
                {scans.map((scan) => (
                    <TableRow key={scan.id} className="cursor-pointer" onClick={() => router.visit(scanHref(scan))}>
                        {showSubject && (
                            <TableCell className="max-w-64">
                                <div className="flex items-center gap-2">
                                    {scan.kind === 'repository' ? <FolderGit2 className="size-4 shrink-0 text-muted-foreground" /> : <Globe className="size-4 shrink-0 text-muted-foreground" />}
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">{scan.subject.name}</p>
                                        <p className="font-mono text-[11px] text-muted-foreground">{shortId(scan.id)}</p>
                                    </div>
                                </div>
                            </TableCell>
                        )}
                        <TableCell>
                            <ScanStatusBadge status={scan.status} />
                        </TableCell>
                        <TableCell className="hidden sm:table-cell">
                            <ProfileBadge label={scan.profile_label} />
                        </TableCell>
                        <TableCell className="hidden md:table-cell">
                            <ScanProgress scan={scan} compact />
                        </TableCell>
                        <TableCell>
                            <SeverityCounts counts={scan.status === 'pending' ? null : scan.summary} empty="—" />
                        </TableCell>
                        <TableCell className="hidden text-muted-foreground lg:table-cell">
                            <RelativeTime value={scan.created_at} />
                        </TableCell>
                        <TableCell className="hidden font-mono text-xs text-muted-foreground xl:table-cell">{scan.duration ?? '—'}</TableCell>
                        <TableCell onClick={(e) => e.stopPropagation()}>
                            <ScanActionsMenu scan={scan} />
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

export function ScanActionsMenu({ scan, variant = 'icon' }: { scan: Scan; variant?: 'icon' | 'button' }) {
    const [confirm, setConfirm] = useState<'cancel' | 'rerun' | 'delete' | null>(null);
    const base = scanHref(scan);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    {variant === 'icon' ? (
                        <Button variant="ghost" size="icon-sm" aria-label="Scan actions">
                            <MoreHorizontal />
                        </Button>
                    ) : (
                        <Button variant="outline" size="icon" aria-label="More actions">
                            <MoreHorizontal />
                        </Button>
                    )}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {scan.can_rerun && (
                        <DropdownMenuItem onSelect={() => setConfirm('rerun')}>
                            <RotateCw /> Run again
                        </DropdownMenuItem>
                    )}
                    <DropdownMenuItem asChild>
                        <a href={`${base}/report/pdf`}>
                            <Download /> PDF report
                        </a>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <a href={`${base}/report/markdown`}>
                            <FileText /> Markdown report
                        </a>
                    </DropdownMenuItem>
                    {scan.can_cancel && (
                        <DropdownMenuItem onSelect={() => setConfirm('cancel')}>
                            <Square /> Cancel scan
                        </DropdownMenuItem>
                    )}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem variant="destructive" onSelect={() => setConfirm('delete')}>
                        <Trash2 /> Delete scan
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <ConfirmAction
                open={confirm === 'rerun'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title={`Run the ${scan.profile_label} profile again?`}
                description={`A new scan of ${scan.subject.name} starts with the same profile.`}
                confirm="Start scan"
                href={`${base}/rerun`}
            />
            <ConfirmAction
                open={confirm === 'cancel'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title="Cancel this scan?"
                description="Tasks that have not started are skipped. A task that is already running finishes its current tool run."
                confirm="Cancel scan"
                cancel="Keep running"
                destructive
                href={`${base}/cancel`}
            />
            <ConfirmAction
                open={confirm === 'delete'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title="Delete this scan?"
                description="The scan and its task history are removed. Findings stay, linked to the asset."
                confirm="Delete"
                destructive
                method="delete"
                href={base}
            />
        </>
    );
}

export function ScanLink({ scan }: { scan: Scan }) {
    return (
        <Link href={scanHref(scan)} className="font-mono text-xs hover:underline">
            {shortId(scan.id)}
        </Link>
    );
}
