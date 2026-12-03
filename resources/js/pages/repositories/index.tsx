import { Link, router } from '@inertiajs/react';
import { ExternalLink, FolderGit2, KeyRound, Lock, MoreHorizontal, Play, Plus, Search, Trash2, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { ConfirmAction } from '@/components/confirm-action';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination, withQuery } from '@/components/pagination';
import { AddRepositoryDialog } from '@/components/repository-dialogs';
import { StartScanDialog } from '@/components/scans/start-scan-dialog';
import { SeverityCounts } from '@/components/severity';
import { RelativeTime } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import type { Option, Paginated, Profile, Repository } from '@/types';

type Props = {
    repositories: Paginated<Repository>;
    filters: { q: string; visibility: string | null; token: string | null; sort: string };
    total: number;
    credentials: { id: string; name: string; hint: string | null; status: string }[];
    targets: (Option & { verified: boolean })[];
    profiles: Profile[];
};

export default function RepositoriesIndex({ repositories, filters, total, credentials, targets, profiles }: Props) {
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

    return (
        <AppLayout title="Repositories" breadcrumbs={[{ title: 'Attack surface' }, { title: 'Repositories' }]}>
            <PageHeader
                title="Repositories"
                description="GitHub repositories scanned for vulnerable code, dependencies, secrets and misconfigurations."
                actions={
                    <Button onClick={() => setCreating(true)}>
                        <Plus /> Add repository
                    </Button>
                }
            />

            {total === 0 ? (
                <div className="rounded-xl border border-dashed">
                    <EmptyState
                        icon={FolderGit2}
                        title="Add a GitHub repository"
                        description="Hackly clones it with a read-only token and runs Semgrep, Trivy, Gitleaks, Composer audit, Checkpoint and Laravel-specific checks."
                        action={
                            <Button onClick={() => setCreating(true)}>
                                <Plus /> Add repository
                            </Button>
                        }
                    />
                </div>
            ) : (
                <div className="grid gap-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative w-full sm:w-72">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search repositories…" className="h-8 pl-8" />
                        </div>
                        <Select value={filters.visibility ?? 'all'} onValueChange={(value) => visit({ visibility: value === 'all' ? null : value })}>
                            <SelectTrigger size="sm">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Any visibility</SelectItem>
                                <SelectItem value="private">Private</SelectItem>
                                <SelectItem value="public">Public</SelectItem>
                            </SelectContent>
                        </Select>
                        {credentials.length > 1 && (
                            <Select value={filters.token ?? 'all'} onValueChange={(value) => visit({ token: value === 'all' ? null : value })}>
                                <SelectTrigger size="sm">
                                    <KeyRound className="size-3.5" />
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Any token</SelectItem>
                                    {credentials.map((c) => (
                                        <SelectItem key={c.id} value={c.id}>
                                            {c.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        )}
                        {(filters.q || filters.visibility || filters.token) && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => {
                                    setQ('');
                                    visit({ q: null, visibility: null, token: null });
                                }}
                            >
                                <X /> Reset
                            </Button>
                        )}
                    </div>
                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        {repositories.data.length === 0 ? (
                            <EmptyState icon={Search} title="No repositories match" description="Try another search or reset the filters." />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead>Repository</TableHead>
                                        <TableHead className="hidden md:table-cell">Language</TableHead>
                                        <TableHead className="hidden lg:table-cell">Branch</TableHead>
                                        <TableHead>Open issues</TableHead>
                                        <TableHead className="hidden lg:table-cell">Last scan</TableHead>
                                        <TableHead className="w-10" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {repositories.data.map((repository) => (
                                        <RepositoryRow key={repository.id} repository={repository} profiles={profiles} />
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                        <div className="border-t">
                            <Pagination meta={repositories.meta} noun="repositories" />
                        </div>
                    </div>
                </div>
            )}
            <AddRepositoryDialog open={creating} onOpenChange={setCreating} credentials={credentials} targets={targets} />
        </AppLayout>
    );
}

function RepositoryRow({ repository, profiles }: { repository: Repository; profiles: Profile[] }) {
    const [dialog, setDialog] = useState<'scan' | 'delete' | null>(null);

    return (
        <TableRow className="cursor-pointer" onClick={() => router.visit(`/repositories/${repository.id}`)}>
            <TableCell className="max-w-96">
                <div className="flex items-center gap-3">
                    <div className="flex size-8 shrink-0 items-center justify-center rounded-md border bg-muted/40">
                        {repository.is_private ? <Lock className="size-4 text-muted-foreground" /> : <FolderGit2 className="size-4 text-muted-foreground" />}
                    </div>
                    <div className="min-w-0">
                        <Link href={`/repositories/${repository.id}`} className="block truncate font-medium hover:underline" onClick={(e) => e.stopPropagation()}>
                            {repository.full_name}
                        </Link>
                        <p className="truncate text-xs text-muted-foreground">{repository.description ?? (repository.targets_count > 0 ? `${repository.targets_count} linked target(s)` : 'No description on GitHub')}</p>
                    </div>
                </div>
            </TableCell>
            <TableCell className="hidden md:table-cell">{repository.language ? <Badge variant="outline" className="font-normal">{repository.language}</Badge> : <span className="text-muted-foreground">—</span>}</TableCell>
            <TableCell className="hidden font-mono text-xs text-muted-foreground lg:table-cell">{repository.default_branch}</TableCell>
            <TableCell>
                <SeverityCounts counts={repository.scanned ? repository.open : null} href={(severity) => `/repositories/${repository.id}?severity[]=${severity}`} />
            </TableCell>
            <TableCell className="hidden text-muted-foreground lg:table-cell">
                <RelativeTime value={repository.last_scanned_at} empty="Never" />
            </TableCell>
            <TableCell onClick={(e) => e.stopPropagation()}>
                <div className="flex items-center justify-end gap-1">
                    <Button variant="outline" size="xs" onClick={() => setDialog('scan')} disabled={repository.status !== 'active'}>
                        <Play /> Scan
                    </Button>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="ghost" size="icon-sm" aria-label="More">
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem asChild>
                                <a href={repository.html_url} target="_blank" rel="noopener noreferrer">
                                    <ExternalLink /> Open on GitHub
                                </a>
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" onSelect={() => setDialog('delete')}>
                                <Trash2 /> Delete
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
                <StartScanDialog
                    kind="repository"
                    open={dialog === 'scan'}
                    onOpenChange={(open) => !open && setDialog(null)}
                    profiles={profiles}
                    subject={{ id: repository.id, name: repository.full_name, linked: repository.targets_count > 0 }}
                />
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
            </TableCell>
        </TableRow>
    );
}
