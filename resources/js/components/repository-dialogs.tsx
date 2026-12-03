import { useForm } from '@inertiajs/react';
import { ExternalLink, FolderGit2, GitBranch } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Field } from '@/components/form';
import { MultiSelect } from '@/components/multi-select';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectSeparator, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { Option, Repository } from '@/types';

type CredentialOption = { id: string; name: string; hint: string | null; status: string };

export function AddRepositoryDialog({ open, onOpenChange, credentials, targets }: { open: boolean; onOpenChange: (open: boolean) => void; credentials: CredentialOption[]; targets: (Option & { verified: boolean })[] }) {
    const [newToken, setNewToken] = useState(credentials.length === 0);
    const form = useForm({
        full_name: '',
        github_credential_id: credentials.length === 1 ? credentials[0].id : '',
        token_name: 'Security scanning (read-only)',
        token: '',
        default_branch: '',
        target_ids: [] as string[],
    });

    useEffect(() => {
        if (open) {
            form.clearErrors();
            setNewToken(credentials.length === 0);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            github_credential_id: newToken ? null : data.github_credential_id,
            token: newToken ? data.token : null,
            token_name: newToken ? data.token_name : null,
        }));
        form.post('/repositories', { onSuccess: () => onOpenChange(false) });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>Add a GitHub repository</DialogTitle>
                        <DialogDescription>Visibility, default branch and language are fetched from GitHub when you save.</DialogDescription>
                    </DialogHeader>
                    <Field label="Repository" htmlFor="repo-name" error={form.errors.full_name}>
                        <div className="relative">
                            <FolderGit2 className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input id="repo-name" className="pl-9" autoFocus placeholder="owner/repo or https://github.com/owner/repo" value={form.data.full_name} onChange={(e) => form.setData('full_name', e.target.value)} aria-invalid={!!form.errors.full_name} />
                        </div>
                    </Field>
                    {!newToken ? (
                        <Field label="GitHub token" error={form.errors.github_credential_id} description="Needs read access: fine-grained “Contents: Read” and “Metadata: Read”, or classic “repo”.">
                            <Select
                                value={form.data.github_credential_id}
                                onValueChange={(value) => (value === '__new' ? setNewToken(true) : form.setData('github_credential_id', value))}
                            >
                                <SelectTrigger className="w-full" aria-invalid={!!form.errors.github_credential_id}>
                                    <SelectValue placeholder="Choose a token" />
                                </SelectTrigger>
                                <SelectContent>
                                    {credentials.map((credential) => (
                                        <SelectItem key={credential.id} value={credential.id}>
                                            {credential.name}
                                            {credential.hint && <span className="font-mono text-xs text-muted-foreground">{credential.hint}</span>}
                                        </SelectItem>
                                    ))}
                                    <SelectSeparator />
                                    <SelectItem value="__new">Add a new token…</SelectItem>
                                </SelectContent>
                            </Select>
                        </Field>
                    ) : (
                        <div className="grid gap-4 rounded-lg border bg-muted/30 p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <p className="text-sm font-medium">New GitHub token</p>
                                    <p className="text-xs text-muted-foreground">Stored encrypted with APP_KEY and reusable for other repositories.</p>
                                </div>
                                {credentials.length > 0 && (
                                    <Button type="button" variant="ghost" size="xs" onClick={() => setNewToken(false)}>
                                        Use an existing one
                                    </Button>
                                )}
                            </div>
                            <Field label="Label" htmlFor="token-name" error={form.errors.token_name}>
                                <Input id="token-name" value={form.data.token_name} onChange={(e) => form.setData('token_name', e.target.value)} />
                            </Field>
                            <Field
                                label="Personal access token"
                                htmlFor="token-value"
                                error={form.errors.token}
                                description={
                                    <>
                                        Prefer a{' '}
                                        <a href="https://github.com/settings/personal-access-tokens/new" target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-0.5 underline underline-offset-2">
                                            fine-grained token <ExternalLink className="size-3" />
                                        </a>{' '}
                                        limited to the repositories you scan.
                                    </>
                                }
                            >
                                <Input id="token-value" type="password" autoComplete="off" placeholder="github_pat_… or ghp_…" value={form.data.token} onChange={(e) => form.setData('token', e.target.value)} aria-invalid={!!form.errors.token} />
                            </Field>
                        </div>
                    )}
                    <Field label="Branch to scan" htmlFor="repo-branch" optional error={form.errors.default_branch} description="Empty: the repository's default branch.">
                        <div className="relative">
                            <GitBranch className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input id="repo-branch" className="pl-9 font-mono" placeholder="main" value={form.data.default_branch} onChange={(e) => form.setData('default_branch', e.target.value)} />
                        </div>
                    </Field>
                    {targets.length > 0 && (
                        <Field label="Linked targets" optional description="The domains this code runs on, to combine SAST with live DAST probes.">
                            <MultiSelect options={targets} value={form.data.target_ids} onChange={(value) => form.setData('target_ids', value)} placeholder="Choose targets" />
                        </Field>
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Add repository
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function EditRepositoryDialog({ open, onOpenChange, repository, credentials }: { open: boolean; onOpenChange: (open: boolean) => void; repository: Repository; credentials: CredentialOption[] }) {
    const form = useForm({ github_credential_id: repository.credential?.id ?? '', default_branch: repository.default_branch, status: repository.status });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.patch(`/repositories/${repository.id}`, { preserveScroll: true, onSuccess: () => onOpenChange(false) });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>Edit {repository.full_name}</DialogTitle>
                        <DialogDescription>The repository name comes from GitHub and cannot change here.</DialogDescription>
                    </DialogHeader>
                    <Field label="GitHub token" error={form.errors.github_credential_id}>
                        <Select value={form.data.github_credential_id} onValueChange={(value) => form.setData('github_credential_id', value)}>
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="Choose a token" />
                            </SelectTrigger>
                            <SelectContent>
                                {credentials.map((credential) => (
                                    <SelectItem key={credential.id} value={credential.id}>
                                        {credential.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Field>
                    <Field label="Branch to scan" htmlFor="edit-branch" error={form.errors.default_branch}>
                        <Input id="edit-branch" className="font-mono" value={form.data.default_branch} onChange={(e) => form.setData('default_branch', e.target.value)} />
                    </Field>
                    <Field label="Status" description="Paused repositories are kept but left out of the scan pickers.">
                        <Select value={form.data.status} onValueChange={(value) => form.setData('status', value as Repository['status'])}>
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">Active</SelectItem>
                                <SelectItem value="paused">Paused</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Save
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
