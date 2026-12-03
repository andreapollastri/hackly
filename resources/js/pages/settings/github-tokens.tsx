import { router, useForm } from '@inertiajs/react';
import { CircleCheck, CircleHelp, CircleX, ExternalLink, KeyRound, MoreHorizontal, Pencil, Plus, RefreshCw, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';

import { ConfirmAction } from '@/components/confirm-action';
import { EmptyState } from '@/components/empty-state';
import { Field } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { RelativeTime } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import type { Credential } from '@/types';

export default function GithubTokens({ credentials }: { credentials: Credential[] }) {
    const [editing, setEditing] = useState<Credential | 'new' | null>(() => (new URLSearchParams(window.location.search).has('new') ? 'new' : null));
    const [deleting, setDeleting] = useState<Credential | null>(null);

    return (
        <AppLayout title="GitHub tokens" breadcrumbs={[{ title: 'Settings' }, { title: 'GitHub tokens' }]}>
            <PageHeader
                title="GitHub tokens"
                description="Read-only personal access tokens used to clone repositories. They are encrypted at rest with APP_KEY and never shown again."
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <Plus /> Add token
                    </Button>
                }
            />
            <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                {credentials.length === 0 ? (
                    <EmptyState
                        icon={KeyRound}
                        title="No GitHub tokens yet"
                        description="Add a read-only token to start scanning repositories. A fine-grained token limited to the repositories you scan is best."
                        action={
                            <Button onClick={() => setEditing('new')}>
                                <Plus /> Add token
                            </Button>
                        }
                    />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <TableHead>Label</TableHead>
                                <TableHead className="hidden md:table-cell">Token</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead className="hidden lg:table-cell">Checked</TableHead>
                                <TableHead className="hidden sm:table-cell">Repositories</TableHead>
                                <TableHead className="w-10" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {credentials.map((credential) => (
                                <TableRow key={credential.id}>
                                    <TableCell>
                                        <p className="font-medium">{credential.name}</p>
                                        {credential.login && <p className="text-xs text-muted-foreground">Authenticated as @{credential.login}</p>}
                                    </TableCell>
                                    <TableCell className="hidden font-mono text-xs text-muted-foreground md:table-cell">{credential.hint ?? '—'}</TableCell>
                                    <TableCell>
                                        {credential.status === 'valid' ? (
                                            <Badge variant="success" className="gap-1"><CircleCheck /> Valid</Badge>
                                        ) : credential.status === 'invalid' ? (
                                            <Badge variant="high" className="gap-1"><CircleX /> Invalid</Badge>
                                        ) : (
                                            <Badge variant="muted" className="gap-1"><CircleHelp /> Not checked</Badge>
                                        )}
                                    </TableCell>
                                    <TableCell className="hidden text-muted-foreground lg:table-cell">
                                        <RelativeTime value={credential.last_validated_at} empty="Never" />
                                    </TableCell>
                                    <TableCell className="hidden tabular-nums sm:table-cell">{credential.repositories_count}</TableCell>
                                    <TableCell>
                                        <div className="flex items-center justify-end gap-1">
                                            <Button variant="outline" size="xs" onClick={() => router.post(`/github-tokens/${credential.id}/validate`, {}, { preserveScroll: true })}>
                                                <RefreshCw /> Check
                                            </Button>
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button variant="ghost" size="icon-sm" aria-label="More">
                                                        <MoreHorizontal />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuItem onSelect={() => setEditing(credential)}>
                                                        <Pencil /> Edit
                                                    </DropdownMenuItem>
                                                    <DropdownMenuSeparator />
                                                    <DropdownMenuItem variant="destructive" onSelect={() => setDeleting(credential)}>
                                                        <Trash2 /> Delete
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </div>
            <div className="grid gap-2 rounded-xl border border-dashed p-5 text-sm">
                <p className="font-medium">Permissions</p>
                <ul className="grid gap-1 text-muted-foreground">
                    <li>
                        <strong className="text-foreground">Fine-grained</strong> (recommended): only the repositories you scan, with <em>Contents: Read</em> and <em>Metadata: Read</em>.
                    </li>
                    <li>
                        <strong className="text-foreground">Classic</strong>: <code className="font-mono">repo</code> for private repositories, <code className="font-mono">public_repo</code> for public ones.
                    </li>
                </ul>
            </div>
            <TokenDialog credential={editing === 'new' ? null : editing} open={editing !== null} onOpenChange={(open) => !open && setEditing(null)} />
            <ConfirmAction
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={`Delete ${deleting?.name}?`}
                description={`${deleting?.repositories_count ?? 0} repositories use this token: they are deleted too, with their scans and findings.`}
                confirm="Delete token"
                destructive
                method="delete"
                href={`/github-tokens/${deleting?.id}`}
            />
        </AppLayout>
    );
}

function TokenDialog({ credential, open, onOpenChange }: { credential: Credential | null; open: boolean; onOpenChange: (open: boolean) => void }) {
    const form = useForm({ name: '', token: '' });

    useEffect(() => {
        if (open) {
            form.setData({ name: credential?.name ?? '', token: '' });
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => onOpenChange(false) };

        if (credential) {
            form.patch(`/github-tokens/${credential.id}`, options);
        } else {
            form.post('/github-tokens', options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>{credential ? `Edit ${credential.name}` : 'Add a GitHub token'}</DialogTitle>
                        <DialogDescription>Hackly checks the token against GitHub right away.</DialogDescription>
                    </DialogHeader>
                    <Field label="Label" htmlFor="name" error={form.errors.name}>
                        <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="Security scanning (read-only)" autoFocus />
                    </Field>
                    <Field
                        label="Personal access token"
                        htmlFor="token"
                        error={form.errors.token}
                        description={
                            credential ? (
                                'Leave blank to keep the current token.'
                            ) : (
                                <a href="https://github.com/settings/personal-access-tokens/new" target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 underline underline-offset-2">
                                    Create a fine-grained token on GitHub <ExternalLink className="size-3" />
                                </a>
                            )
                        }
                    >
                        <Input id="token" type="password" autoComplete="off" value={form.data.token} onChange={(e) => form.setData('token', e.target.value)} placeholder={credential ? '••••••••' : 'github_pat_… or ghp_…'} aria-invalid={!!form.errors.token} />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {credential ? 'Save' : 'Add token'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
