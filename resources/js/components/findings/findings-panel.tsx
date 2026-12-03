import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Ban, CircleCheck, Download, Eye, FolderGit2, Globe, ListFilter, Search, ShieldCheck, Undo2, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';

import { findingStatusLabel, FindingStatusBadge } from '@/components/badges';
import { EmptyState } from '@/components/empty-state';
import { FindingSheet } from '@/components/findings/finding-sheet';
import { TriageMenu, useTriage } from '@/components/findings/triage';
import { Pagination, withQuery } from '@/components/pagination';
import { SeverityBadge } from '@/components/severity';
import { RelativeTime } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Finding, FindingFilters, FindingStatus, Option, Paginated, StatusCounts } from '@/types';

type Props = {
    findings: Paginated<Finding>;
    counts: StatusCounts;
    filters: FindingFilters;
    sources: string[];
    targets?: Option[];
    repositories?: Option[];
    pageName?: string;
    showSubject?: boolean;
    showReachability?: boolean;
    exportable?: boolean;
    only?: string[];
    emptyHint?: string;
};

const STATUS_TABS: (FindingStatus | 'all')[] = ['open', 'ack', 'fixed', 'false_positive', 'all'];

export function FindingsPanel({
    findings,
    counts,
    filters,
    sources,
    targets,
    repositories,
    pageName = 'page',
    showSubject = true,
    showReachability = false,
    exportable = false,
    only,
    emptyHint,
}: Props) {
    const [selected, setSelected] = useState<string[]>([]);
    const [openId, setOpenId] = useState<string | null>(null);
    const [q, setQ] = useState(filters.q);
    const { apply, dialog } = useTriage(() => setSelected([]));
    const first = useRef(true);

    useEffect(() => setSelected([]), [findings.data]);

    const visit = (params: Record<string, string | number | null | (string | number)[]>) => {
        router.get(withQuery({ ...params, [pageName]: null }), {}, { preserveScroll: true, preserveState: true, replace: true, only });
    };

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(() => {
            if (q !== filters.q) {
                visit({ q: q || null });
            }
        }, 300);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const allSelected = findings.data.length > 0 && selected.length === findings.data.length;
    const toggleAll = () => setSelected(allSelected ? [] : findings.data.map((f) => f.id));
    const toggle = (id: string) => setSelected((current) => (current.includes(id) ? current.filter((v) => v !== id) : [...current, id]));

    const activeFilters = useMemo(
        () => filters.severity.length + filters.source.length + (filters.target ? 1 : 0) + (filters.repository ? 1 : 0) + (filters.reachability ? 1 : 0) + (filters.passed !== 'hide' ? 1 : 0),
        [filters],
    );

    const sortBy = (column: 'severity' | 'title' | 'created_at') => {
        const current = filters.sort.replace('-', '');
        const desc = filters.sort.startsWith('-');
        visit({ sort: current === column ? (desc ? column : `-${column}`) : column === 'title' ? column : `-${column}` });
    };

    const SortIcon = ({ column }: { column: string }) =>
        filters.sort.replace('-', '') === column ? filters.sort.startsWith('-') ? <ArrowDown className="size-3" /> : <ArrowUp className="size-3" /> : null;

    const exportUrl = () => {
        const url = new URL(window.location.href);
        url.pathname = '/findings/export';
        url.searchParams.delete('page');

        return url.pathname + url.search;
    };

    return (
        <div className="grid gap-4">
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div className="-mx-1 flex gap-1 overflow-x-auto px-1">
                    {STATUS_TABS.map((status) => (
                        <button
                            key={status}
                            type="button"
                            onClick={() => visit({ status: status === 'open' ? null : status })}
                            className={cn(
                                'inline-flex h-8 shrink-0 items-center gap-2 rounded-md px-3 text-sm font-medium transition-colors',
                                filters.status === status ? 'bg-secondary text-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                            )}
                        >
                            {status === 'all' ? 'All' : findingStatusLabel[status]}
                            <span
                                className={cn(
                                    'rounded px-1.5 font-mono text-[11px] tabular-nums',
                                    status === 'open' && counts.open > 0 ? 'bg-high-soft text-high' : 'bg-muted text-muted-foreground',
                                )}
                            >
                                {formatNumber(counts[status])}
                            </span>
                        </button>
                    ))}
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search title, CVE, asset…" className="h-8 pl-8" />
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="outline" size="sm" className="gap-1.5">
                                <ListFilter />
                                Filters
                                {activeFilters > 0 && (
                                    <Badge variant="secondary" className="h-5 min-w-5 rounded-full px-1.5 font-mono text-[11px]">
                                        {activeFilters}
                                    </Badge>
                                )}
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-64">
                            <DropdownMenuLabel className="text-xs text-muted-foreground">Severity</DropdownMenuLabel>
                            {(['high', 'medium', 'low'] as const).map((severity) => (
                                <DropdownMenuCheckboxItem
                                    key={severity}
                                    checked={filters.severity.includes(severity)}
                                    onSelect={(e) => e.preventDefault()}
                                    onCheckedChange={(checked) =>
                                        visit({ severity: checked ? [...filters.severity, severity] : filters.severity.filter((s) => s !== severity) })
                                    }
                                >
                                    <span className={cn('size-2 rounded-full', severity === 'high' ? 'bg-high' : severity === 'medium' ? 'bg-medium' : 'bg-low')} />
                                    {severity[0].toUpperCase() + severity.slice(1)}
                                </DropdownMenuCheckboxItem>
                            ))}
                            {sources.length > 0 && (
                                <>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuLabel className="text-xs text-muted-foreground">Scanner</DropdownMenuLabel>
                                    <div className="max-h-48 overflow-y-auto">
                                        {sources.map((source) => (
                                            <DropdownMenuCheckboxItem
                                                key={source}
                                                checked={filters.source.includes(source)}
                                                onSelect={(e) => e.preventDefault()}
                                                onCheckedChange={(checked) =>
                                                    visit({ source: checked ? [...filters.source, source] : filters.source.filter((s) => s !== source) })
                                                }
                                            >
                                                <span className="truncate font-mono text-xs">{source}</span>
                                            </DropdownMenuCheckboxItem>
                                        ))}
                                    </div>
                                </>
                            )}
                            {showReachability && (
                                <>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuLabel className="text-xs text-muted-foreground">Reachability</DropdownMenuLabel>
                                    <DropdownMenuRadioGroup value={filters.reachability ?? 'any'} onValueChange={(value) => visit({ reachability: value === 'any' ? null : value })}>
                                        <DropdownMenuRadioItem value="any" onSelect={(e) => e.preventDefault()}>Any</DropdownMenuRadioItem>
                                        <DropdownMenuRadioItem value="reachable" onSelect={(e) => e.preventDefault()}>Reachable</DropdownMenuRadioItem>
                                        <DropdownMenuRadioItem value="unreachable" onSelect={(e) => e.preventDefault()}>Unreachable</DropdownMenuRadioItem>
                                        <DropdownMenuRadioItem value="unknown" onSelect={(e) => e.preventDefault()}>Unknown</DropdownMenuRadioItem>
                                    </DropdownMenuRadioGroup>
                                </>
                            )}
                            <DropdownMenuSeparator />
                            <DropdownMenuLabel className="text-xs text-muted-foreground">Passed checks</DropdownMenuLabel>
                            <DropdownMenuRadioGroup value={filters.passed} onValueChange={(value) => visit({ passed: value === 'hide' ? null : value })}>
                                <DropdownMenuRadioItem value="hide" onSelect={(e) => e.preventDefault()}>Hide passed checks</DropdownMenuRadioItem>
                                <DropdownMenuRadioItem value="show" onSelect={(e) => e.preventDefault()}>Show them too</DropdownMenuRadioItem>
                                <DropdownMenuRadioItem value="only" onSelect={(e) => e.preventDefault()}>Only passed checks</DropdownMenuRadioItem>
                            </DropdownMenuRadioGroup>
                        </DropdownMenuContent>
                    </DropdownMenu>
                    {targets && targets.length > 0 && (
                        <Select value={filters.target ?? 'all'} onValueChange={(value) => visit({ target: value === 'all' ? null : value })}>
                            <SelectTrigger size="sm" className="max-w-48">
                                <Globe className="size-3.5" />
                                <SelectValue placeholder="Target" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All targets</SelectItem>
                                {targets.map((t) => (
                                    <SelectItem key={t.id} value={t.id}>
                                        {t.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    {repositories && repositories.length > 0 && (
                        <Select value={filters.repository ?? 'all'} onValueChange={(value) => visit({ repository: value === 'all' ? null : value })}>
                            <SelectTrigger size="sm" className="max-w-56">
                                <FolderGit2 className="size-3.5" />
                                <SelectValue placeholder="Repository" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All repositories</SelectItem>
                                {repositories.map((r) => (
                                    <SelectItem key={r.id} value={r.id}>
                                        {r.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    {(activeFilters > 0 || filters.q) && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                setQ('');
                                visit({ severity: [], source: [], target: null, repository: null, reachability: null, passed: null, q: null });
                            }}
                        >
                            <X /> Reset
                        </Button>
                    )}
                    {exportable && (
                        <Button variant="outline" size="sm" asChild>
                            <a href={exportUrl()}>
                                <Download /> CSV
                            </a>
                        </Button>
                    )}
                </div>
            </div>

            <div className="relative overflow-hidden rounded-xl border bg-card shadow-xs">
                {selected.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2 border-b bg-muted/50 px-4 py-2 text-sm">
                        <span className="font-medium">{selected.length} selected</span>
                        <span className="text-muted-foreground">·</span>
                        <Button size="xs" variant="ghost" onClick={() => apply(selected, 'ack')}>
                            <Eye /> Acknowledge
                        </Button>
                        <Button size="xs" variant="ghost" onClick={() => apply(selected, 'fixed')}>
                            <CircleCheck /> Mark as fixed
                        </Button>
                        <Button size="xs" variant="ghost" onClick={() => apply(selected, 'false_positive')}>
                            <Ban /> False positive
                        </Button>
                        <Button size="xs" variant="ghost" onClick={() => apply(selected, 'open')}>
                            <Undo2 /> Reopen
                        </Button>
                        <Button size="xs" variant="ghost" className="ml-auto" onClick={() => setSelected([])}>
                            Clear
                        </Button>
                    </div>
                )}
                {findings.data.length === 0 ? (
                    <EmptyState
                        icon={ShieldCheck}
                        title={filters.status === 'open' && activeFilters === 0 && !filters.q ? 'No open findings' : 'No findings here'}
                        description={emptyHint ?? (activeFilters > 0 || filters.q ? 'Nothing matches the current view. Try another tab or reset the filters.' : 'Nothing to triage in this view.')}
                    />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <TableHead className="w-10">
                                    <Checkbox checked={allSelected ? true : selected.length > 0 ? 'indeterminate' : false} onCheckedChange={toggleAll} aria-label="Select all" />
                                </TableHead>
                                <TableHead className="w-28">
                                    <button type="button" className="inline-flex items-center gap-1 hover:text-foreground" onClick={() => sortBy('severity')}>
                                        Severity <SortIcon column="severity" />
                                    </button>
                                </TableHead>
                                <TableHead>
                                    <button type="button" className="inline-flex items-center gap-1 hover:text-foreground" onClick={() => sortBy('title')}>
                                        Finding <SortIcon column="title" />
                                    </button>
                                </TableHead>
                                {showSubject && <TableHead className="hidden lg:table-cell">Asset</TableHead>}
                                <TableHead className="hidden md:table-cell">Scanner</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead className="hidden xl:table-cell">
                                    <button type="button" className="inline-flex items-center gap-1 hover:text-foreground" onClick={() => sortBy('created_at')}>
                                        First seen <SortIcon column="created_at" />
                                    </button>
                                </TableHead>
                                <TableHead className="w-10" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {findings.data.map((finding) => (
                                <TableRow
                                    key={finding.id}
                                    data-state={selected.includes(finding.id) ? 'selected' : undefined}
                                    className="cursor-pointer"
                                    onClick={() => setOpenId(finding.id)}
                                >
                                    <TableCell onClick={(e) => e.stopPropagation()}>
                                        <Checkbox checked={selected.includes(finding.id)} onCheckedChange={() => toggle(finding.id)} aria-label="Select finding" />
                                    </TableCell>
                                    <TableCell>
                                        <SeverityBadge severity={finding.severity} />
                                    </TableCell>
                                    <TableCell className="max-w-0 min-w-64 whitespace-normal">
                                        <p className="truncate font-medium">{finding.title}</p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {finding.status === 'false_positive' && finding.false_positive_note ? `Note: ${finding.false_positive_note}` : (finding.description ?? finding.category_label)}
                                        </p>
                                    </TableCell>
                                    {showSubject && (
                                        <TableCell className="hidden max-w-56 lg:table-cell">
                                            <span className="inline-flex max-w-full items-center gap-1.5 text-muted-foreground">
                                                {finding.subject.kind === 'repository' ? <FolderGit2 className="size-3.5 shrink-0" /> : <Globe className="size-3.5 shrink-0" />}
                                                <span className="truncate">{finding.subject.name}</span>
                                            </span>
                                        </TableCell>
                                    )}
                                    <TableCell className="hidden md:table-cell">
                                        <span className="font-mono text-xs text-muted-foreground">{finding.source}</span>
                                    </TableCell>
                                    <TableCell>
                                        <FindingStatusBadge status={finding.status} />
                                    </TableCell>
                                    <TableCell className="hidden text-muted-foreground xl:table-cell">
                                        <RelativeTime value={finding.created_at} />
                                    </TableCell>
                                    <TableCell onClick={(e) => e.stopPropagation()}>
                                        <TriageMenu id={finding.id} status={finding.status} />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
                <div className="border-t">
                    <Pagination meta={findings.meta} pageName={pageName} only={only} noun="findings" />
                </div>
            </div>
            <FindingSheet id={openId} onOpenChange={(open) => !open && setOpenId(null)} />
            {dialog}
        </div>
    );
}
