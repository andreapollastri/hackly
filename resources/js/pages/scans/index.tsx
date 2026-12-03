import { Link, router } from '@inertiajs/react';
import { FolderGit2, Globe, ListChecks, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { scanStatusLabel } from '@/components/badges';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination, withQuery } from '@/components/pagination';
import { ScansTable } from '@/components/scans/scans-table';
import { NewScanMenu } from '@/components/scans/start-scan-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useLivePoll } from '@/hooks/use-live-poll';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import type { Paginated, Profile, Scan, ScanStatus, ScanSubjects } from '@/types';

type Props = {
    tab: 'targets' | 'repositories';
    scans: Paginated<Scan>;
    counts: { targets: number; repositories: number };
    filters: { status: ScanStatus[]; profile: string | null; q: string };
    profiles: Profile[];
    subjects: ScanSubjects;
};

export default function ScansIndex({ tab, scans, counts, filters, profiles, subjects }: Props) {
    const [q, setQ] = useState(filters.q);
    const first = useRef(true);
    const active = scans.data.some((scan) => scan.active);

    useLivePoll(active, ['scans', 'counts', 'nav'], 5_000);

    const visit = (params: Record<string, string | null | string[]>) => router.get(withQuery({ ...params, page: null }), {}, { preserveState: true, preserveScroll: true, replace: true });

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(() => q !== filters.q && visit({ q: q || null }), 300);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const tabs = [
        { value: 'targets', label: 'Targets', icon: Globe, count: counts.targets },
        { value: 'repositories', label: 'Repositories', icon: FolderGit2, count: counts.repositories },
    ] as const;

    return (
        <AppLayout title="Scans" breadcrumbs={[{ title: 'Security' }, { title: 'Scans' }]}>
            <PageHeader
                title="Scans"
                description="Live progress of attack-surface (DAST) and repository (SAST / SCA) scans. Each scanner runs as its own queued job."
                actions={<NewScanMenu profiles={profiles} subjects={subjects} />}
            />

            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div className="flex gap-1">
                    {tabs.map((item) => (
                        <Link
                            key={item.value}
                            href={item.value === 'targets' ? '/scans' : '/scans?tab=repositories'}
                            preserveScroll
                            className={cn(
                                'inline-flex h-8 items-center gap-2 rounded-md px-3 text-sm font-medium transition-colors',
                                tab === item.value ? 'bg-secondary text-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                            )}
                        >
                            <item.icon className="size-4" />
                            {item.label}
                            <Badge variant="muted" className="h-5 px-1.5 font-mono">
                                {item.count}
                            </Badge>
                        </Link>
                    ))}
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder={tab === 'targets' ? 'Search domain or scan id…' : 'Search repository or scan id…'} className="h-8 pl-8" />
                    </div>
                    <Select value={filters.status[0] ?? 'all'} onValueChange={(value) => visit({ status: value === 'all' ? [] : [value] })}>
                        <SelectTrigger size="sm">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Any status</SelectItem>
                            {(Object.keys(scanStatusLabel) as ScanStatus[]).map((status) => (
                                <SelectItem key={status} value={status}>
                                    {scanStatusLabel[status]}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select value={filters.profile ?? 'all'} onValueChange={(value) => visit({ profile: value === 'all' ? null : value })}>
                        <SelectTrigger size="sm">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Any profile</SelectItem>
                            {profiles.map((profile) => (
                                <SelectItem key={profile.value} value={profile.value}>
                                    {profile.label}
                                </SelectItem>
                            ))}
                            {tab === 'targets' && <SelectItem value="pentest">Penetration test</SelectItem>}
                        </SelectContent>
                    </Select>
                    {(filters.q || filters.status.length > 0 || filters.profile) && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                setQ('');
                                visit({ q: null, status: [], profile: null });
                            }}
                        >
                            <X /> Reset
                        </Button>
                    )}
                </div>
            </div>

            <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                {scans.data.length === 0 ? (
                    <EmptyState
                        icon={ListChecks}
                        title={tab === 'targets' ? 'No target scans' : 'No repository scans'}
                        description={
                            filters.q || filters.status.length || filters.profile
                                ? 'Nothing matches the current filters.'
                                : tab === 'targets'
                                  ? 'Verify a target, then start a quick, standard or deep scan. Progress shows up here live.'
                                  : 'Connect a GitHub token, add a repository and press Scan now.'
                        }
                    />
                ) : (
                    <ScansTable scans={scans.data} />
                )}
                <div className="border-t">
                    <Pagination meta={scans.meta} noun="scans" />
                </div>
            </div>
        </AppLayout>
    );
}
