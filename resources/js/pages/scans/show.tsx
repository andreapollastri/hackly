import { Link, router } from '@inertiajs/react';
import { CircleAlert, Clock, Crosshair, Download, FileText, FolderGit2, Globe, RotateCw, Square } from 'lucide-react';
import { useState } from 'react';

import { ScanStatusBadge } from '@/components/badges';
import { ConfirmAction } from '@/components/confirm-action';
import { CopyButton } from '@/components/copy-button';
import { FindingsPanel } from '@/components/findings/findings-panel';
import { PageHeader } from '@/components/page-header';
import { ScanActionsMenu, scanHref } from '@/components/scans/scans-table';
import { TaskTimeline } from '@/components/scans/task-timeline';
import { RelativeTime } from '@/components/time';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Progress } from '@/components/ui/progress';
import { useLivePoll } from '@/hooks/use-live-poll';
import AppLayout from '@/layouts/app-layout';
import { shortId } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Finding, FindingFilters, Paginated, Scan, StatusCounts } from '@/types';

type Props = {
    scan: Scan;
    findings: Paginated<Finding>;
    findingCounts: StatusCounts;
    filters: FindingFilters;
    sources: string[];
    penetrationTest: { id: string; label: string } | null;
};

export default function ScanShow({ scan, findings, findingCounts, filters, sources, penetrationTest }: Props) {
    const [confirm, setConfirm] = useState<'cancel' | 'rerun' | null>(null);
    const base = scanHref(scan);
    const isRepo = scan.kind === 'repository';
    const subjectHref = scan.subject.id ? (isRepo ? `/repositories/${scan.subject.id}` : `/targets/${scan.subject.id}`) : null;

    useLivePoll(scan.active, ['scan', 'findings', 'findingCounts', 'sources', 'nav'], 3_000);

    const tone = scan.status === 'failed' ? 'bg-high' : scan.status === 'cancelled' ? 'bg-medium' : scan.status === 'completed' ? 'bg-success' : 'bg-low';

    return (
        <AppLayout
            title={`Scan ${shortId(scan.id)}`}
            breadcrumbs={[{ title: 'Scans', href: isRepo ? '/scans?tab=repositories' : '/scans' }, { title: scan.subject.name, href: subjectHref ?? undefined }, { title: `Scan ${shortId(scan.id)}` }]}
        >
            <PageHeader
                title={
                    <span className="inline-flex items-center gap-3">
                        {isRepo ? <FolderGit2 className="size-6 text-muted-foreground" /> : <Globe className="size-6 text-muted-foreground" />}
                        {subjectHref ? (
                            <Link href={subjectHref} className="hover:underline">
                                {scan.subject.name}
                            </Link>
                        ) : (
                            scan.subject.name
                        )}
                    </span>
                }
                meta={
                    <>
                        <ScanStatusBadge status={scan.status} />
                        <span>
                            {scan.profile_label} {isRepo ? 'repository' : 'target'} scan
                        </span>
                        <span className="inline-flex items-center gap-0.5 font-mono text-xs">
                            {shortId(scan.id)}
                            <CopyButton value={scan.id} label="Copy scan id" />
                        </span>
                        {penetrationTest && (
                            <Link href={`/penetration-tests/${penetrationTest.id}`} className="inline-flex items-center gap-1 hover:underline">
                                <Crosshair className="size-3.5" />
                                {penetrationTest.label}
                            </Link>
                        )}
                    </>
                }
                actions={
                    <>
                        {scan.can_cancel && (
                            <Button variant="outline" onClick={() => setConfirm('cancel')}>
                                <Square /> Cancel
                            </Button>
                        )}
                        {scan.can_rerun && (
                            <Button variant="outline" onClick={() => setConfirm('rerun')}>
                                <RotateCw /> Run again
                            </Button>
                        )}
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline">
                                    <Download /> Export
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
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
                            </DropdownMenuContent>
                        </DropdownMenu>
                        <ScanActionsMenu scan={scan} variant="button" />
                    </>
                }
            />

            <Card className="gap-5">
                <CardContent className="grid gap-5">
                    <div className="grid gap-2">
                        <div className="flex items-center justify-between text-sm">
                            <span className="font-medium">
                                {scan.finished_tasks} of {scan.total_tasks} tasks finished
                            </span>
                            <span className="font-mono text-muted-foreground tabular-nums">{scan.progress}%</span>
                        </div>
                        <Progress value={scan.progress} className="h-2" indicatorClassName={cn(tone, scan.active && 'animate-pulse')} />
                    </div>
                    <dl className="grid grid-cols-2 gap-4 text-sm md:grid-cols-4 lg:grid-cols-7">
                        <Stat label={scan.active ? 'Running for' : 'Duration'}>{scan.duration ?? '—'}</Stat>
                        <Stat label="Started">
                            <RelativeTime value={scan.started_at ?? scan.created_at} />
                        </Stat>
                        <Stat label={isRepo ? 'Commit' : 'Requested by'}>
                            {isRepo ? <span className="font-mono">{scan.commit_sha ? scan.commit_sha.slice(0, 10) : '—'}</span> : (scan.requester ?? 'CLI / API')}
                        </Stat>
                        <Stat label="Profile">{scan.profile_label}</Stat>
                        <Stat label="High" className="text-high">
                            {scan.summary.high}
                        </Stat>
                        <Stat label="Medium" className="text-medium">
                            {scan.summary.medium}
                        </Stat>
                        <Stat label="Low" className="text-low">
                            {scan.summary.low}
                        </Stat>
                    </dl>
                    {scan.error_message && (
                        <Alert variant="destructive">
                            <CircleAlert />
                            <AlertTitle>The scan reported an error</AlertTitle>
                            <AlertDescription>{scan.error_message}</AlertDescription>
                        </Alert>
                    )}
                    {scan.waiting_for_worker && (
                        <Alert variant="warning">
                            <Clock />
                            <AlertTitle>No task has started yet</AlertTitle>
                            <AlertDescription>
                                <p>
                                    Is a queue worker running? Start one with <code className="rounded bg-background px-1 font-mono text-foreground">php artisan queue:work</code>.
                                </p>
                            </AlertDescription>
                        </Alert>
                    )}
                </CardContent>
            </Card>

            <Card className="gap-0 py-0">
                <CardHeader className="border-b py-4">
                    <CardTitle>Tasks</CardTitle>
                    <CardDescription>Each scanner runs as its own queued job, spaced out by the soft rate limits.</CardDescription>
                </CardHeader>
                <TaskTimeline tasks={scan.tasks ?? []} />
            </Card>

            <div className="grid gap-3">
                <h2 className="text-base font-semibold tracking-tight">Findings from this scan</h2>
                <FindingsPanel findings={findings} counts={findingCounts} filters={filters} sources={sources} pageName="findings_page" showSubject={false} showReachability={isRepo} emptyHint={scan.active ? 'Findings appear as tasks finish.' : undefined} />
            </div>

            <ConfirmAction
                open={confirm === 'cancel'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title="Cancel this scan?"
                description="Tasks that have not started are skipped. A task that is already running finishes its current tool run."
                confirm="Cancel scan"
                cancel="Keep running"
                destructive
                href={`${base}/cancel`}
                onSuccess={() => router.reload()}
            />
            <ConfirmAction
                open={confirm === 'rerun'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title={`Run the ${scan.profile_label} profile again?`}
                description={`A new scan of ${scan.subject.name} starts with the same profile.`}
                confirm="Start scan"
                href={`${base}/rerun`}
            />
        </AppLayout>
    );
}

function Stat({ label, children, className }: { label: string; children: React.ReactNode; className?: string }) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className={cn('truncate font-medium tabular-nums', className)}>{children}</dd>
        </div>
    );
}
