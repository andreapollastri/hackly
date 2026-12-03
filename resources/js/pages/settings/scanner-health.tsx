import { router } from '@inertiajs/react';
import { CircleCheck, CircleX, Database, RefreshCw, ShieldCheck, TriangleAlert } from 'lucide-react';

import { CopyField } from '@/components/copy-button';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';

type Binary = { name: string; path: string; available: boolean; resolved: string | null; hint: string | null; used_by: string[]; group: 'target' | 'repository' };

type Props = {
    binaries: Binary[];
    queue: { connection: string; pending: number | null; failed: number | null; stalled: number };
    databases: { ran_at: string; results: { tool: string; status: string; detail: string }[] } | null;
    scannerIp: string | null;
    safety: { label: string; value: string; ok: boolean }[];
};

export default function ScannerHealth({ binaries, queue, databases, scannerIp, safety }: Props) {
    const missing = binaries.filter((b) => !b.available).length;

    return (
        <AppLayout title="Scanner health" breadcrumbs={[{ title: 'Settings' }, { title: 'Scanner health' }]}>
            <PageHeader
                title="Scanner health"
                description="Tools the queue worker can run on this host, the queue itself, and the safety limits in force."
                actions={
                    <Button variant="outline" onClick={() => router.post('/scanner-health/recheck', {}, { preserveScroll: true })}>
                        <RefreshCw /> Re-check
                    </Button>
                }
            />

            {missing > 0 ? (
                <Alert variant="warning">
                    <TriangleAlert />
                    <AlertTitle>{missing} of {binaries.length} tools not found</AlertTitle>
                    <AlertDescription>
                        <p>
                            Tasks that need them are skipped and the rest of the scan runs. On Ubuntu, run <code className="font-mono text-foreground">sudo bash scripts/install-scanner-binaries-ubuntu.sh</code> and{' '}
                            <code className="font-mono text-foreground">sudo bash scripts/install-repo-scanners.sh</code>, then re-check.
                        </p>
                    </AlertDescription>
                </Alert>
            ) : (
                <Alert variant="success">
                    <ShieldCheck />
                    <AlertTitle>Every scanner is available</AlertTitle>
                    <AlertDescription>All {binaries.length} tools were found on the PATH of this host.</AlertDescription>
                </Alert>
            )}

            <div className="grid gap-4 lg:grid-cols-2">
                <BinaryCard title="Target scanners" description="DAST and attack surface." binaries={binaries.filter((b) => b.group === 'target')} />
                <BinaryCard title="Repository scanners" description="SAST, SCA, secrets and IaC." binaries={binaries.filter((b) => b.group === 'repository')} />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle>Queue</CardTitle>
                        <CardDescription>Scans only progress while a worker runs.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 text-sm">
                        <Row label="Connection">
                            <code className="font-mono">{queue.connection}</code>
                        </Row>
                        <Row label="Waiting jobs">{queue.pending ?? '—'}</Row>
                        <Row label="Failed jobs">
                            <span className={cn(queue.failed ? 'text-high' : '')}>{queue.failed ?? '—'}</span>
                        </Row>
                        <Row label="Stalled (5 min+)">
                            <span className={cn(queue.stalled ? 'text-medium' : '')}>{queue.stalled}</span>
                        </Row>
                        {queue.stalled > 0 && <p className="text-xs text-medium">Jobs are waiting and nobody picks them up: is <code className="font-mono">php artisan queue:work</code> running?</p>}
                    </CardContent>
                </Card>
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Database className="size-4" /> Vulnerability data
                        </CardTitle>
                        <CardDescription>Nuclei templates, the Trivy database and Semgrep rules, refreshed every night.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-2 text-sm">
                        {databases ? (
                            <>
                                {databases.results.map((result) => (
                                    <div key={result.tool} className="flex items-start justify-between gap-3">
                                        <span className="font-mono">{result.tool}</span>
                                        <Badge variant={result.status === 'ok' || result.status === 'updated' ? 'success' : result.status === 'skipped' ? 'muted' : 'high'} title={result.detail}>
                                            {result.status}
                                        </Badge>
                                    </div>
                                ))}
                                <p className="pt-1 text-xs text-muted-foreground">Last run {timeAgo(databases.ran_at)}</p>
                            </>
                        ) : (
                            <p className="text-muted-foreground">Not refreshed yet. The scheduler runs it daily; or run <code className="font-mono">php artisan hackly:update-databases</code>.</p>
                        )}
                    </CardContent>
                </Card>
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle>Scanner IP</CardTitle>
                        <CardDescription>The address targets see. Allowlist it on firewalls and WAFs.</CardDescription>
                    </CardHeader>
                    <CardContent>{scannerIp ? <CopyField value={scannerIp} label="scanner IP" /> : <p className="text-sm text-muted-foreground">Set HACKLY_EGRESS_IP, or let Hackly detect it.</p>}</CardContent>
                </Card>
            </div>

            <Card className="gap-0 pb-0">
                <CardHeader className="pb-4">
                    <CardTitle>Safety limits</CardTitle>
                    <CardDescription>From config/hackly.php and the environment. Change them in .env.</CardDescription>
                </CardHeader>
                <ul className="divide-y border-t">
                    {safety.map((item) => (
                        <li key={item.label} className="flex items-center justify-between gap-4 px-6 py-3 text-sm">
                            <span>{item.label}</span>
                            <span className={cn('inline-flex items-center gap-1.5', item.ok ? 'text-foreground' : 'text-medium')}>
                                {item.ok ? <CircleCheck className="size-4 text-success" /> : <TriangleAlert className="size-4" />}
                                {item.value}
                            </span>
                        </li>
                    ))}
                </ul>
            </Card>
        </AppLayout>
    );
}

function BinaryCard({ title, description, binaries }: { title: string; description: string; binaries: Binary[] }) {
    return (
        <Card className="gap-0 pb-0">
            <CardHeader className="pb-4">
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <ul className="divide-y border-t">
                {binaries.map((binary) => (
                    <li key={binary.name} className="flex items-start gap-3 px-6 py-3">
                        {binary.available ? <CircleCheck className="mt-0.5 size-4 shrink-0 text-success" /> : <CircleX className="mt-0.5 size-4 shrink-0 text-high" />}
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-baseline gap-x-2">
                                <span className="font-mono text-sm font-medium">{binary.name}</span>
                                <span className="truncate font-mono text-xs text-muted-foreground">{binary.resolved ?? binary.path}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">{binary.used_by.join(' · ')}</p>
                            {!binary.available && binary.hint && <p className="mt-1 text-xs text-medium">{binary.hint}</p>}
                        </div>
                    </li>
                ))}
            </ul>
        </Card>
    );
}

function Row({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="flex items-center justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span className="tabular-nums">{children}</span>
        </div>
    );
}
