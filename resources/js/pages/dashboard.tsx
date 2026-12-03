import { Link, router, usePoll } from '@inertiajs/react';
import { ArrowRight, Bug, CircleCheck, FolderGit2, Globe, ListChecks, Wrench } from 'lucide-react';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip as ChartTooltip, XAxis, YAxis } from 'recharts';

import { FindingStatusBadge } from '@/components/badges';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { NewScanMenu } from '@/components/scans/start-scan-dialog';
import { scanHref } from '@/components/scans/scans-table';
import { ScanStatusBadge } from '@/components/badges';
import { SeverityBadge, SeverityCounts } from '@/components/severity';
import { Sparkline } from '@/components/sparkline';
import { RelativeTime } from '@/components/time';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatNumber, plural } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Finding, Profile, Scan, ScanSubjects } from '@/types';

type Step = { key: string; title: string; text: string; done: boolean; href: string; cta: string };
type Stats = {
    high: number;
    medium: number;
    low: number;
    new_high_week: number;
    targets: number;
    verified_targets: number;
    repositories: number;
    running: number;
    scans_30: number;
    spark: { high: number[]; other: number[]; scans: number[] };
    missing_scanners: number;
};

type Props = {
    days: number;
    steps: Step[] | null;
    stats: Stats;
    trend: { date: string; high: number; medium: number; low: number }[];
    bySource: { source: string; count: number }[];
    priority: Finding[];
    recentScans: Scan[];
    profiles: Profile[];
    subjects: ScanSubjects;
};

export default function Dashboard({ days, steps, stats, trend, bySource, priority, recentScans, profiles, subjects }: Props) {
    usePoll(30_000, { only: ['stats', 'recentScans', 'priority', 'bySource', 'nav'] }, { keepAlive: false });

    const assets = stats.targets + stats.repositories;

    return (
        <AppLayout title="Overview" breadcrumbs={[{ title: 'Overview' }]}>
            <PageHeader
                title="Overview"
                description={
                    assets === 0
                        ? 'Welcome to Hackly — let’s get your first asset under watch.'
                        : `Security posture across ${plural(stats.targets, 'target')} and ${plural(stats.repositories, 'repository', 'repositories')}.`
                }
                actions={<NewScanMenu profiles={profiles} subjects={subjects} />}
            />

            {steps && <GettingStarted steps={steps} missing={stats.missing_scanners} />}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    title="Open high-severity"
                    value={stats.high}
                    tone={stats.high > 0 ? 'high' : 'success'}
                    icon={Bug}
                    note={stats.new_high_week > 0 ? `+${stats.new_high_week} in the last 7 days` : 'Nothing new this week'}
                    spark={stats.spark.high}
                    href="/findings?severity[]=high"
                />
                <StatCard
                    title="Open medium & low"
                    value={stats.medium + stats.low}
                    tone={stats.medium > 0 ? 'medium' : 'muted'}
                    icon={Bug}
                    note={`${formatNumber(stats.medium)} medium · ${formatNumber(stats.low)} low`}
                    spark={stats.spark.other}
                    href="/findings?severity[]=medium&severity[]=low"
                />
                <StatCard
                    title="Assets monitored"
                    value={assets}
                    tone={stats.verified_targets < stats.targets ? 'medium' : 'muted'}
                    icon={Globe}
                    note={`${stats.verified_targets}/${stats.targets} targets verified · ${plural(stats.repositories, 'repo')}`}
                    href="/targets"
                />
                <StatCard
                    title="Scans · last 30 days"
                    value={stats.scans_30}
                    tone={stats.running > 0 ? 'low' : 'muted'}
                    icon={ListChecks}
                    note={stats.running > 0 ? `${stats.running} running right now` : 'No scan running'}
                    spark={stats.spark.scans}
                    href="/scans"
                />
            </div>

            <div className="grid gap-4 xl:grid-cols-3">
                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle>New issues</CardTitle>
                        <CardDescription>Issues first detected per day, by severity.</CardDescription>
                        <CardAction>
                            <Tabs value={String(days)} onValueChange={(value) => router.get('/', { days: value === '30' ? undefined : value }, { only: ['trend', 'days'], preserveScroll: true, preserveState: true, replace: true })}>
                                <TabsList className="h-8">
                                    <TabsTrigger value="14" className="text-xs">14d</TabsTrigger>
                                    <TabsTrigger value="30" className="text-xs">30d</TabsTrigger>
                                    <TabsTrigger value="90" className="text-xs">90d</TabsTrigger>
                                </TabsList>
                            </Tabs>
                        </CardAction>
                    </CardHeader>
                    <CardContent>
                        <TrendChart data={trend} />
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Open issues by scanner</CardTitle>
                        <CardDescription>Where the open work comes from.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {bySource.length === 0 ? (
                            <p className="py-10 text-center text-sm text-muted-foreground">No open issues.</p>
                        ) : (
                            <ul className="grid gap-3">
                                {bySource.map((row) => {
                                    const max = bySource[0].count;

                                    return (
                                        <li key={row.source} className="grid gap-1.5">
                                            <div className="flex items-center justify-between text-sm">
                                                {row.source === 'other' ? (
                                                    <span className="text-muted-foreground">Other</span>
                                                ) : (
                                                    <Link href={`/findings?source[]=${encodeURIComponent(row.source)}`} className="font-mono text-xs hover:underline">
                                                        {row.source}
                                                    </Link>
                                                )}
                                                <span className="font-mono text-xs tabular-nums">{formatNumber(row.count)}</span>
                                            </div>
                                            <Progress value={(row.count / max) * 100} className="h-1.5 bg-muted" indicatorClassName="bg-foreground/70" />
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Card className="gap-0 pb-0">
                <CardHeader className="pb-4">
                    <CardTitle>Needs attention</CardTitle>
                    <CardDescription>Unresolved high and medium issues, most severe and most recent first.</CardDescription>
                    <CardAction>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/findings">
                                All findings <ArrowRight />
                            </Link>
                        </Button>
                    </CardAction>
                </CardHeader>
                {priority.length === 0 ? (
                    <EmptyState icon={CircleCheck} title="Nothing urgent" description="No open high or medium issues. Keep scanning regularly to keep it that way." className="border-t" />
                ) : (
                    <ul className="divide-y border-t">
                        {priority.map((finding) => (
                            <li key={finding.id}>
                                <Link href={`/findings/${finding.id}`} className="flex items-center gap-4 px-6 py-3 transition-colors hover:bg-muted/50">
                                    <SeverityBadge severity={finding.severity} className="w-[4.5rem] justify-start" />
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">{finding.title}</p>
                                        <p className="flex items-center gap-1.5 truncate text-xs text-muted-foreground">
                                            {finding.subject.kind === 'repository' ? <FolderGit2 className="size-3" /> : <Globe className="size-3" />}
                                            {finding.subject.name}
                                            <span>·</span>
                                            <span className="font-mono">{finding.source}</span>
                                        </p>
                                    </div>
                                    <div className="hidden sm:block">
                                        <FindingStatusBadge status={finding.status} />
                                    </div>
                                    <span className="hidden w-24 text-right text-xs text-muted-foreground md:block">
                                        <RelativeTime value={finding.created_at} />
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>

            <Card className="gap-0 pb-0">
                <CardHeader className="pb-4">
                    <CardTitle>Recent scans</CardTitle>
                    <CardDescription>Targets and repositories, newest first.</CardDescription>
                    <CardAction>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/scans">
                                All scans <ArrowRight />
                            </Link>
                        </Button>
                    </CardAction>
                </CardHeader>
                {recentScans.length === 0 ? (
                    <EmptyState icon={ListChecks} title="No scans yet" description="Verify a target or add a repository, then start a scan." className="border-t" />
                ) : (
                    <ul className="divide-y border-t">
                        {recentScans.map((scan) => (
                            <li key={`${scan.kind}-${scan.id}`}>
                                <Link href={scanHref(scan)} className="flex items-center gap-4 px-6 py-3 transition-colors hover:bg-muted/50">
                                    {scan.kind === 'repository' ? <FolderGit2 className="size-4 shrink-0 text-muted-foreground" /> : <Globe className="size-4 shrink-0 text-muted-foreground" />}
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">{scan.subject.name}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {scan.profile_label} · <RelativeTime value={scan.created_at} />
                                        </p>
                                    </div>
                                    <SeverityCounts counts={scan.status === 'pending' || scan.status === 'running' ? null : scan.summary} empty="" className="hidden sm:inline-flex" />
                                    <ScanStatusBadge status={scan.status} />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>
        </AppLayout>
    );
}

function StatCard({
    title,
    value,
    note,
    icon: Icon,
    tone,
    spark,
    href,
}: {
    title: string;
    value: number;
    note: string;
    icon: React.ComponentType<{ className?: string }>;
    tone: 'high' | 'medium' | 'low' | 'success' | 'muted';
    spark?: number[];
    href: string;
}) {
    const color = { high: 'text-high', medium: 'text-medium', low: 'text-low', success: 'text-success', muted: 'text-muted-foreground' }[tone];

    return (
        <Link href={href} className="group">
            <Card className="h-full gap-3 py-5 transition-shadow group-hover:shadow-md">
                <CardHeader className="px-5">
                    <CardDescription className="flex items-center gap-2">
                        <Icon className={cn('size-4', color)} />
                        {title}
                    </CardDescription>
                    <CardTitle className="text-3xl font-semibold tracking-tight tabular-nums">{formatNumber(value)}</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-2 px-5">
                    {spark && <Sparkline data={spark} className={color} />}
                    <p className="text-xs text-muted-foreground">{note}</p>
                </CardContent>
            </Card>
        </Link>
    );
}

function TrendChart({ data }: { data: Props['trend'] }) {
    const total = data.reduce((sum, d) => sum + d.high + d.medium + d.low, 0);

    if (total === 0) {
        return <div className="flex h-64 items-center justify-center text-sm text-muted-foreground">No new issues in this period.</div>;
    }

    return (
        <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
                <BarChart data={data} margin={{ top: 4, right: 4, bottom: 0, left: -24 }} barCategoryGap={data.length > 40 ? 1 : 3}>
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <XAxis
                        dataKey="date"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
                        minTickGap={24}
                        tick={{ fill: 'var(--muted-foreground)', fontSize: 11 }}
                        tickFormatter={(value: string) => new Date(value).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}
                    />
                    <YAxis allowDecimals={false} tickLine={false} axisLine={false} tick={{ fill: 'var(--muted-foreground)', fontSize: 11 }} />
                    <ChartTooltip
                        cursor={{ fill: 'var(--muted)', opacity: 0.6 }}
                        content={({ active, payload, label }) =>
                            active && payload?.length ? (
                                <div className="rounded-lg border bg-popover px-3 py-2 text-xs shadow-md">
                                    <p className="mb-1 font-medium">{formatDate(String(label))}</p>
                                    {payload
                                        .slice()
                                        .reverse()
                                        .map((item) => (
                                            <p key={String(item.dataKey)} className="flex items-center gap-2">
                                                <span className="size-2 rounded-full" style={{ background: item.color }} />
                                                <span className="capitalize">{String(item.dataKey)}</span>
                                                <span className="ml-auto pl-4 font-mono tabular-nums">{String(item.value)}</span>
                                            </p>
                                        ))}
                                </div>
                            ) : null
                        }
                    />
                    <Bar dataKey="low" stackId="a" fill="var(--low)" />
                    <Bar dataKey="medium" stackId="a" fill="var(--medium)" />
                    <Bar dataKey="high" stackId="a" fill="var(--high)" radius={[3, 3, 0, 0]} />
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}

function GettingStarted({ steps, missing }: { steps: Step[]; missing: number }) {
    const done = steps.filter((s) => s.done).length;
    const next = steps.find((s) => !s.done);

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>Get started</CardTitle>
                <CardDescription>
                    {done} of {steps.length} done. This checklist goes away once your first target and repository are scanned.
                </CardDescription>
                <CardAction>
                    <Progress value={(done / steps.length) * 100} className="mt-2 h-1.5 w-32" indicatorClassName="bg-brand" />
                </CardAction>
            </CardHeader>
            <CardContent className="grid gap-3">
                <ol className="grid gap-2 md:grid-cols-5">
                    {steps.map((step, index) => (
                        <li
                            key={step.key}
                            className={cn('flex flex-col gap-2 rounded-lg border p-3', step.done && 'bg-muted/40', next?.key === step.key && 'border-brand/40 ring-1 ring-brand/20')}
                        >
                            <div className="flex items-center gap-2">
                                <span
                                    className={cn(
                                        'flex size-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold',
                                        step.done ? 'bg-success text-white' : 'bg-muted text-muted-foreground',
                                    )}
                                >
                                    {step.done ? <CircleCheck className="size-3.5" /> : index + 1}
                                </span>
                                <span className={cn('text-sm font-medium', step.done && 'text-muted-foreground line-through decoration-muted-foreground/40')}>{step.title}</span>
                            </div>
                            <p className="flex-1 text-xs text-muted-foreground">{step.text}</p>
                            {!step.done && (
                                <Button size="xs" variant={next?.key === step.key ? 'default' : 'outline'} asChild className="w-fit">
                                    <Link href={step.href}>{step.cta}</Link>
                                </Button>
                            )}
                        </li>
                    ))}
                </ol>
                {missing > 0 && (
                    <Alert variant="warning">
                        <Wrench />
                        <AlertTitle>{plural(missing, 'scanner binary', 'scanner binaries')} not found on this host</AlertTitle>
                        <AlertDescription>
                            <p>
                                Tasks that need them are skipped. <Link href="/scanner-health" className="font-medium text-foreground underline underline-offset-4">Open Scanner health</Link> to see what is missing and how to install it.
                            </p>
                        </AlertDescription>
                    </Alert>
                )}
            </CardContent>
        </Card>
    );
}
