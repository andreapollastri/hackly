import { router } from '@inertiajs/react';
import { CircleAlert, Download, FileText, FolderGit2, Globe, Link2, ShieldCheck } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectSeparator, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type Framework = {
    id: string;
    name: string;
    citation?: string;
    summary: string;
    score: number | null;
    grade: string | null;
    counts: { met: number; partial: number; gap: number; not_assessed: number; out_of_scope: number };
};

type Posture = {
    score: number;
    grade: string;
    method: string;
    subject: { label: string } | null;
    open: { high: number; medium: number; low: number };
    acknowledged: { high: number; medium: number; low: number };
    assets: { targets: number; verified_targets: number; repositories: number };
    scans: { running: number; last_30_days: number; last_completed_at: string | null; stale: boolean };
    compliance: Framework[];
};

type Subject = { value: string; label: string; kind: 'target' | 'repository' | 'pair' };

function gradeTone(score: number | null): string {
    if (score === null) {
        return 'text-muted-foreground';
    }

    return score >= 85 ? 'text-success' : score >= 65 ? 'text-medium' : 'text-high';
}

export default function Compliance({ subject, subjects, posture }: { subject: string; subjects: Subject[]; posture: Posture }) {
    const query = subject ? `?subject=${encodeURIComponent(subject)}` : '';
    const groups = [
        { kind: 'pair', label: 'Linked target + repository', icon: Link2 },
        { kind: 'target', label: 'Targets', icon: Globe },
        { kind: 'repository', label: 'Repositories', icon: FolderGit2 },
    ] as const;

    return (
        <AppLayout title="Compliance" breadcrumbs={[{ title: 'Security' }, { title: 'Compliance' }]}>
            <PageHeader
                title="Compliance"
                description="Evidence packs from scans you already ran. A gap is an open finding; out of scope means Hackly cannot see that requirement. Not a certification."
                actions={
                    <Select value={subject || 'all'} onValueChange={(value) => router.get('/compliance', value === 'all' ? {} : { subject: value }, { preserveScroll: true, preserveState: true })}>
                        <SelectTrigger className="w-72">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All — the whole workspace</SelectItem>
                            {groups.map((group) => {
                                const items = subjects.filter((s) => s.kind === group.kind);

                                return items.length === 0 ? null : (
                                    <SelectGroup key={group.kind}>
                                        <SelectSeparator />
                                        <SelectLabel>{group.label}</SelectLabel>
                                        {items.map((item) => (
                                            <SelectItem key={item.value} value={item.value}>
                                                <group.icon className="size-3.5" />
                                                {item.label}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                );
                            })}
                        </SelectContent>
                    </Select>
                }
            />

            <Card>
                <CardContent className="grid gap-6 md:grid-cols-[auto_1fr_auto] md:items-center">
                    <div className="flex items-center gap-5">
                        <ScoreRing score={posture.score} />
                        <div>
                            <p className="text-sm text-muted-foreground">Security posture</p>
                            <p className={cn('text-4xl font-semibold tracking-tight', gradeTone(posture.score))}>{posture.grade}</p>
                            <p className="text-xs text-muted-foreground">{posture.subject?.label ?? 'All'}</p>
                        </div>
                    </div>
                    <div className="grid gap-3">
                        <div className="flex flex-wrap gap-2 text-sm">
                            <Badge variant="high">{posture.open.high} open high</Badge>
                            <Badge variant="medium">{posture.open.medium} medium</Badge>
                            <Badge variant="low">{posture.open.low} low</Badge>
                            <Badge variant="outline" className="font-normal">
                                {posture.assets.verified_targets}/{posture.assets.targets} targets verified
                            </Badge>
                            <Badge variant="outline" className="font-normal">
                                {formatNumber(posture.assets.repositories)} repositories
                            </Badge>
                            <Badge variant="outline" className="font-normal">
                                {formatNumber(posture.scans.last_30_days)} scans in 30 days
                            </Badge>
                        </div>
                        <p className="text-xs text-muted-foreground">{posture.method}</p>
                        {posture.scans.stale && (
                            <p className="flex items-center gap-1.5 text-xs text-medium">
                                <CircleAlert className="size-3.5" /> No scan completed in the last 30 days: the score loses 10 points.
                            </p>
                        )}
                    </div>
                    <div className="flex gap-2 md:flex-col">
                        <Button variant="outline" size="sm" asChild>
                            <a href={`/compliance-reports/posture/pdf${query}`}>
                                <Download /> Posture PDF
                            </a>
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <a href={`/compliance-reports/posture/markdown${query}`}>
                                <FileText /> Markdown
                            </a>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {posture.compliance.map((framework) => {
                    const total = framework.counts.met + framework.counts.partial + framework.counts.gap + framework.counts.not_assessed;

                    return (
                        <Card key={framework.id} className="gap-4">
                            <CardHeader>
                                <div className="flex items-start justify-between gap-3">
                                    <CardTitle className="leading-snug">{framework.name}</CardTitle>
                                    <span className={cn('font-mono text-lg font-semibold tabular-nums', gradeTone(framework.score))}>
                                        {framework.grade ?? '—'}
                                        {framework.score !== null && <span className="ml-1 text-xs font-normal text-muted-foreground">{framework.score}</span>}
                                    </span>
                                </div>
                                <CardDescription className="line-clamp-3">{framework.summary}</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                {total > 0 && (
                                    <div className="flex h-1.5 overflow-hidden rounded-full bg-muted">
                                        <span className="bg-success" style={{ width: `${(framework.counts.met / total) * 100}%` }} />
                                        <span className="bg-medium" style={{ width: `${(framework.counts.partial / total) * 100}%` }} />
                                        <span className="bg-high" style={{ width: `${(framework.counts.gap / total) * 100}%` }} />
                                    </div>
                                )}
                                <div className="flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                    <span className="inline-flex items-center gap-1">
                                        <ShieldCheck className="size-3 text-success" />
                                        {framework.counts.met} met
                                    </span>
                                    <span>{framework.counts.partial} partial</span>
                                    <span className={framework.counts.gap > 0 ? 'text-high' : ''}>{framework.counts.gap} gap</span>
                                    <span>{framework.counts.not_assessed} not assessed</span>
                                    <span>{framework.counts.out_of_scope} out of scope</span>
                                </div>
                            </CardContent>
                            <CardFooter className="mt-auto gap-2">
                                <Button variant="outline" size="xs" asChild>
                                    <a href={`/compliance-reports/${framework.id}/pdf${query}`}>
                                        <Download /> PDF
                                    </a>
                                </Button>
                                <Button variant="ghost" size="xs" asChild>
                                    <a href={`/compliance-reports/${framework.id}/markdown${query}`}>
                                        <FileText /> Markdown
                                    </a>
                                </Button>
                            </CardFooter>
                        </Card>
                    );
                })}
            </div>
        </AppLayout>
    );
}

function ScoreRing({ score }: { score: number }) {
    const radius = 34;
    const circumference = 2 * Math.PI * radius;

    return (
        <svg viewBox="0 0 80 80" className="size-20 -rotate-90" aria-label={`Score ${score} of 100`}>
            <circle cx="40" cy="40" r={radius} fill="none" stroke="var(--muted)" strokeWidth="7" />
            <circle
                cx="40"
                cy="40"
                r={radius}
                fill="none"
                stroke={score >= 85 ? 'var(--success)' : score >= 65 ? 'var(--medium)' : 'var(--high)'}
                strokeWidth="7"
                strokeLinecap="round"
                strokeDasharray={circumference}
                strokeDashoffset={circumference * (1 - score / 100)}
            />
            <text x="40" y="40" textAnchor="middle" dominantBaseline="central" className="rotate-90 fill-foreground font-mono text-[15px] font-semibold" style={{ transformOrigin: '40px 40px' }}>
                {score}
            </text>
        </svg>
    );
}
