import { Link } from '@inertiajs/react';
import { ExternalLink, Globe, KeyRound, MoreHorizontal, Pencil, Play, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { OwnershipBadge, PrivateBadge, ScanStatusBadge } from '@/components/badges';
import { ConfirmAction } from '@/components/confirm-action';
import { CopyButton } from '@/components/copy-button';
import { EmptyState } from '@/components/empty-state';
import { FindingsPanel } from '@/components/findings/findings-panel';
import { LinkManager } from '@/components/link-manager';
import { McpPanel } from '@/components/mcp-panel';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { EditRepositoryDialog } from '@/components/repository-dialogs';
import { ScansTable } from '@/components/scans/scans-table';
import { StartScanDialog } from '@/components/scans/start-scan-dialog';
import { RelativeTime } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useLivePoll } from '@/hooks/use-live-poll';
import AppLayout from '@/layouts/app-layout';
import type { Finding, FindingFilters, Mcp, Option, Paginated, Profile, Repository, Scan, StatusCounts } from '@/types';

type Props = {
    repository: Repository;
    findings: Paginated<Finding>;
    findingCounts: StatusCounts;
    filters: FindingFilters;
    sources: string[];
    scans: Paginated<Scan>;
    targets: { id: string; value: string; verified: boolean; status: string }[];
    allTargets: (Option & { verified: boolean })[];
    credentials: { id: string; name: string; hint: string | null; status: string }[];
    profiles: Profile[];
    mcp: Mcp | null;
    tab: 'findings' | 'scans' | 'targets' | 'mcp';
};

export default function RepositoryShow(props: Props) {
    const { repository, scans, targets, allTargets, credentials, profiles } = props;
    const [tab, setTab] = useState(props.tab);
    const [dialog, setDialog] = useState<'scan' | 'edit' | 'delete' | null>(null);
    const running = scans.data.some((scan) => scan.active);

    useLivePoll(running, ['repository', 'scans', 'findings', 'findingCounts', 'nav'], 5_000);

    return (
        <AppLayout title={repository.full_name} breadcrumbs={[{ title: 'Repositories', href: '/repositories' }, { title: repository.full_name }]}>
            <PageHeader
                title={repository.full_name}
                description={repository.description ?? undefined}
                meta={
                    <>
                        {repository.is_private ? <PrivateBadge /> : <Badge variant="outline" className="font-normal text-muted-foreground">Public</Badge>}
                        {repository.language && <Badge variant="outline" className="font-normal">{repository.language}</Badge>}
                        <Badge variant="outline" className="font-mono font-normal">
                            {repository.default_branch}
                        </Badge>
                        {repository.status === 'paused' && <Badge variant="muted">Paused</Badge>}
                    </>
                }
                actions={
                    <>
                        <Button onClick={() => setDialog('scan')} disabled={repository.status !== 'active'}>
                            <Play /> Scan now
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={repository.html_url} target="_blank" rel="noopener noreferrer">
                                <ExternalLink /> GitHub
                            </a>
                        </Button>
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline" size="icon" aria-label="More">
                                    <MoreHorizontal />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem onSelect={() => setDialog('edit')}>
                                    <Pencil /> Edit
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem variant="destructive" onSelect={() => setDialog('delete')}>
                                    <Trash2 /> Delete repository
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </>
                }
            />

            <div className="grid gap-4 md:grid-cols-3">
                <Card className="gap-4 md:col-span-2">
                    <CardHeader>
                        <CardTitle>Overview</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="mb-1 text-xs text-muted-foreground">GitHub token</dt>
                                <dd>
                                    {repository.credential ? (
                                        <Link href="/github-tokens" className="inline-flex items-center gap-1.5 hover:underline">
                                            <KeyRound className="size-3.5 text-muted-foreground" />
                                            {repository.credential.name}
                                            {repository.credential.hint && <span className="font-mono text-xs text-muted-foreground">{repository.credential.hint}</span>}
                                        </Link>
                                    ) : (
                                        '—'
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="mb-1 text-xs text-muted-foreground">Last scan</dt>
                                <dd>
                                    {repository.last_scan ? (
                                        <Link href={`/repo-scans/${repository.last_scan.id}`} className="inline-flex items-center gap-2 hover:underline">
                                            <RelativeTime value={repository.last_scan.created_at} />
                                            <ScanStatusBadge status={repository.last_scan.status} />
                                        </Link>
                                    ) : (
                                        <span className="text-muted-foreground">Never scanned</span>
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="mb-1 text-xs text-muted-foreground">Last commit scanned</dt>
                                <dd className="flex items-center gap-1">
                                    {repository.last_commit_sha ? (
                                        <>
                                            <a href={`${repository.html_url}/commit/${repository.last_commit_sha}`} target="_blank" rel="noopener noreferrer" className="font-mono hover:underline">
                                                {repository.last_commit_sha.slice(0, 10)}
                                            </a>
                                            <CopyButton value={repository.last_commit_sha} label="Copy commit" />
                                        </>
                                    ) : (
                                        <span className="text-muted-foreground">—</span>
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="mb-1 text-xs text-muted-foreground">Linked targets</dt>
                                <dd>{targets.length > 0 ? targets.map((t) => t.value).join(', ') : <span className="text-muted-foreground">None</span>}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle>Open issues</CardTitle>
                        <CardDescription>Unresolved findings in this repository.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {repository.scanned && repository.open ? (
                            <div className="grid grid-cols-3 gap-2">
                                {(['high', 'medium', 'low'] as const).map((severity) => (
                                    <Link key={severity} href={`/repositories/${repository.id}?severity[]=${severity}`} preserveState className="rounded-lg border p-3 transition-colors hover:bg-muted/50">
                                        <p className="text-xs text-muted-foreground capitalize">{severity}</p>
                                        <p className={`text-2xl font-semibold tabular-nums ${repository.open![severity] > 0 ? `text-${severity}` : ''}`}>{repository.open![severity]}</p>
                                    </Link>
                                ))}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">Run a first scan to see open issues.</p>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Tabs value={tab} onValueChange={(value) => setTab(value as Props['tab'])} className="gap-4">
                <TabsList>
                    <TabsTrigger value="findings">
                        Findings <Badge variant="muted" className="h-5 px-1.5 font-mono">{props.findingCounts.open}</Badge>
                    </TabsTrigger>
                    <TabsTrigger value="scans">
                        Scans <Badge variant="muted" className="h-5 px-1.5 font-mono">{scans.meta.total}</Badge>
                    </TabsTrigger>
                    <TabsTrigger value="targets">
                        Linked targets <Badge variant="muted" className="h-5 px-1.5 font-mono">{targets.length}</Badge>
                    </TabsTrigger>
                    {props.mcp && <TabsTrigger value="mcp">MCP</TabsTrigger>}
                </TabsList>
                <TabsContent value="findings">
                    <FindingsPanel
                        findings={props.findings}
                        counts={props.findingCounts}
                        filters={props.filters}
                        sources={props.sources}
                        pageName="findings_page"
                        showSubject={false}
                        showReachability
                        emptyHint={repository.scanned ? undefined : 'Findings appear here after the first scan.'}
                    />
                </TabsContent>
                <TabsContent value="scans">
                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        {scans.data.length === 0 ? (
                            <EmptyState icon={Play} title="No scans yet" description="Press Scan now: the repository is cloned, scanned and the clone removed." />
                        ) : (
                            <>
                                <ScansTable scans={scans.data} showSubject={false} />
                                <div className="border-t">
                                    <Pagination meta={scans.meta} pageName="scans_page" noun="scans" />
                                </div>
                            </>
                        )}
                    </div>
                </TabsContent>
                <TabsContent value="targets">
                    <Card className="gap-0 py-0">
                        <div className="flex items-center justify-between gap-4 border-b px-6 py-4">
                            <p className="text-sm text-muted-foreground">The domains this code runs on. A scan can also deep-scan them, and compliance scores the pair together.</p>
                            <LinkManager
                                title="Linked targets"
                                description={`The domains where ${repository.full_name} is deployed.`}
                                options={allTargets}
                                value={targets.map((t) => t.id)}
                                href={`/repositories/${repository.id}/targets`}
                                field="target_ids"
                                placeholder="Choose targets"
                            />
                        </div>
                        {targets.length === 0 ? (
                            <EmptyState icon={Globe} title="No linked targets" description="Link the domains this code runs on to combine SAST with live DAST probes." />
                        ) : (
                            <ul className="divide-y">
                                {targets.map((target) => (
                                    <li key={target.id}>
                                        <Link href={`/targets/${target.id}`} className="flex items-center gap-3 px-6 py-3 transition-colors hover:bg-muted/50">
                                            <Globe className="size-4 text-muted-foreground" />
                                            <span className="flex-1 truncate font-medium">{target.value}</span>
                                            <OwnershipBadge verified={target.verified} />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                </TabsContent>
                {props.mcp && (
                    <TabsContent value="mcp">
                        <McpPanel mcp={props.mcp} />
                    </TabsContent>
                )}
            </Tabs>

            <StartScanDialog
                kind="repository"
                open={dialog === 'scan'}
                onOpenChange={(open) => !open && setDialog(null)}
                profiles={profiles}
                subject={{ id: repository.id, name: repository.full_name, linked: targets.some((t) => t.verified) }}
            />
            <EditRepositoryDialog open={dialog === 'edit'} onOpenChange={(open) => !open && setDialog(null)} repository={repository} credentials={credentials} />
            <ConfirmAction
                open={dialog === 'delete'}
                onOpenChange={(open) => !open && setDialog(null)}
                title={`Delete ${repository.full_name}?`}
                description="Its scans and findings are deleted too. Nothing changes on GitHub."
                confirm="Delete repository"
                destructive
                method="delete"
                href={`/repositories/${repository.id}`}
            />
        </AppLayout>
    );
}
