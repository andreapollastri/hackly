import { Link, router } from '@inertiajs/react';
import { Crosshair, FolderGit2, KeyRound, Lock, MoreHorizontal, Pause, Pencil, Play, ShieldAlert, ShieldCheck, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { OwnershipBadge, ScanStatusBadge, TargetStatusBadge } from '@/components/badges';
import { ConfirmAction } from '@/components/confirm-action';
import { EmptyState } from '@/components/empty-state';
import { FindingsPanel } from '@/components/findings/findings-panel';
import { LinkManager } from '@/components/link-manager';
import { McpPanel } from '@/components/mcp-panel';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { ScansTable } from '@/components/scans/scans-table';
import { StartScanDialog } from '@/components/scans/start-scan-dialog';
import { TargetFormDialog } from '@/components/targets/target-dialogs';
import { VerificationSteps } from '@/components/targets/verification-steps';
import { RelativeTime } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useLivePoll } from '@/hooks/use-live-poll';
import AppLayout from '@/layouts/app-layout';
import { formatNumber } from '@/lib/format';
import type { Finding, FindingFilters, Mcp, Option, Paginated, Profile, Scan, StatusCounts, Target } from '@/types';

type Props = {
    target: Target;
    verification: { host: string; token: string } | null;
    scannerIp: string | null;
    findings: Paginated<Finding>;
    findingCounts: StatusCounts;
    filters: FindingFilters;
    sources: string[];
    scans: Paginated<Scan>;
    repositories: { id: string; full_name: string; default_branch: string; is_private: boolean; last_scanned_at: string | null }[];
    allRepositories: Option[];
    profiles: Profile[];
    mcp: Mcp | null;
    tab: 'findings' | 'scans' | 'repositories' | 'mcp';
};

export default function TargetShow(props: Props) {
    const { target, verification, scannerIp, scans, repositories, allRepositories, profiles } = props;
    const [tab, setTab] = useState(props.tab);
    const [dialog, setDialog] = useState<'scan' | 'edit' | 'delete' | 'token' | null>(null);
    const running = scans.data.some((scan) => scan.active);

    useLivePoll(running, ['target', 'scans', 'findings', 'findingCounts', 'nav'], 5_000);

    return (
        <AppLayout title={target.value} breadcrumbs={[{ title: 'Targets', href: '/targets' }, { title: target.value }]}>
            <PageHeader
                title={target.value}
                meta={
                    <>
                        <OwnershipBadge verified={target.verified} />
                        <TargetStatusBadge status={target.status} />
                        {target.verified_at && (
                            <span className="text-xs">
                                Verified <RelativeTime value={target.verified_at} />
                            </span>
                        )}
                    </>
                }
                actions={
                    <>
                        {target.verified && (
                            <Button onClick={() => setDialog('scan')} disabled={target.status !== 'active'}>
                                <Play /> Start scan
                            </Button>
                        )}
                        {target.verified && (
                            <Button variant="outline" asChild>
                                <Link href={`/penetration-tests/create?target=${target.id}`}>
                                    <Crosshair /> Penetration test
                                </Link>
                            </Button>
                        )}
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
                                    <Trash2 /> Delete target
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </>
                }
            />

            {verification && (
                <Card className="border-medium/40">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ShieldAlert className="size-5 text-medium" />
                            Verify ownership to unlock scanning
                        </CardTitle>
                        <CardDescription>Hackly only scans domains you prove you control, by publishing a DNS TXT record.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <VerificationSteps targetId={target.id} host={verification.host} token={verification.token} scannerIp={scannerIp} />
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-4 md:grid-cols-3">
                <Card className="gap-4 md:col-span-2">
                    <CardHeader>
                        <CardTitle>Overview</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                            <Item label="Ownership">
                                {target.verified ? (
                                    <span className="inline-flex items-center gap-1.5">
                                        <ShieldCheck className="size-4 text-success" /> Verified via DNS TXT
                                    </span>
                                ) : (
                                    'Not verified yet'
                                )}
                            </Item>
                            <Item label="Last scan">
                                {target.last_scan ? (
                                    <Link href={`/scans/${target.last_scan.id}`} className="inline-flex items-center gap-2 hover:underline">
                                        <RelativeTime value={target.last_scan.created_at} />
                                        <ScanStatusBadge status={target.last_scan.status} />
                                    </Link>
                                ) : (
                                    <span className="text-muted-foreground">Never scanned</span>
                                )}
                            </Item>
                            <Item label="Linked repositories">{repositories.length > 0 ? formatNumber(repositories.length) : <span className="text-muted-foreground">None</span>}</Item>
                            <Item label="Scanner IP">{scannerIp ? <code className="font-mono">{scannerIp}</code> : <span className="text-muted-foreground">Set HACKLY_EGRESS_IP</span>}</Item>
                            <Item label="Authorization reference" className="sm:col-span-2">
                                {target.authorization_note ? <span className="whitespace-pre-line">{target.authorization_note}</span> : <span className="text-muted-foreground">Not documented</span>}
                            </Item>
                        </dl>
                    </CardContent>
                </Card>
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle>Open issues</CardTitle>
                        <CardDescription>Unresolved findings on this target.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {target.scanned && target.open ? (
                            <div className="grid grid-cols-3 gap-2">
                                {(['high', 'medium', 'low'] as const).map((severity) => (
                                    <Link
                                        key={severity}
                                        href={`/targets/${target.id}?severity[]=${severity}`}
                                        preserveState
                                        className="rounded-lg border p-3 transition-colors hover:bg-muted/50"
                                    >
                                        <p className="text-xs text-muted-foreground capitalize">{severity}</p>
                                        <p className={`text-2xl font-semibold tabular-nums ${target.open![severity] > 0 ? `text-${severity}` : ''}`}>{target.open![severity]}</p>
                                    </Link>
                                ))}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">{target.verified ? 'Run a first scan to see open issues.' : 'Verify ownership, then run a first scan.'}</p>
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
                    <TabsTrigger value="repositories">
                        Linked repositories <Badge variant="muted" className="h-5 px-1.5 font-mono">{repositories.length}</Badge>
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
                        emptyHint={target.scanned ? undefined : 'Findings appear here after the first scan.'}
                    />
                </TabsContent>
                <TabsContent value="scans">
                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        {scans.data.length === 0 ? (
                            <EmptyState icon={Play} title="No scans yet" description={target.verified ? 'Start a quick, standard or deep scan.' : 'Verify ownership first.'} />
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
                <TabsContent value="repositories">
                    <Card className="gap-0 py-0">
                        <div className="flex items-center justify-between gap-4 border-b px-6 py-4">
                            <p className="text-sm text-muted-foreground">Link the repository that deploys here. Compliance then scores them together, and DAST and penetration tests cover that code.</p>
                            <LinkManager
                                title="Linked repositories"
                                description={`The GitHub repositories whose code runs on ${target.value}.`}
                                options={allRepositories}
                                value={repositories.map((r) => r.id)}
                                href={`/targets/${target.id}/repositories`}
                                field="repository_ids"
                                placeholder="Choose repositories"
                            />
                        </div>
                        {repositories.length === 0 ? (
                            <EmptyState icon={FolderGit2} title="No linked repositories" description="Optional: link the GitHub repository that powers this domain to correlate SAST and DAST results." />
                        ) : (
                            <ul className="divide-y">
                                {repositories.map((repository) => (
                                    <li key={repository.id}>
                                        <Link href={`/repositories/${repository.id}`} className="flex items-center gap-3 px-6 py-3 transition-colors hover:bg-muted/50">
                                            {repository.is_private ? <Lock className="size-4 text-muted-foreground" /> : <FolderGit2 className="size-4 text-muted-foreground" />}
                                            <span className="flex-1 truncate font-medium">{repository.full_name}</span>
                                            <Badge variant="outline" className="font-mono font-normal">
                                                {repository.default_branch}
                                            </Badge>
                                            <span className="hidden w-28 text-right text-xs text-muted-foreground sm:block">
                                                <RelativeTime value={repository.last_scanned_at} empty="Never scanned" />
                                            </span>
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

            <StartScanDialog kind="target" open={dialog === 'scan'} onOpenChange={(open) => !open && setDialog(null)} profiles={profiles} subject={{ id: target.id, name: target.value, linked: repositories.length > 0 }} />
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
        </AppLayout>
    );
}

function Item({ label, children, className }: { label: string; children: React.ReactNode; className?: string }) {
    return (
        <div className={className}>
            <dt className="mb-1 text-xs text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}

