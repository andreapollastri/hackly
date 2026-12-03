import { useForm } from '@inertiajs/react';
import { FolderGit2, Globe, Play } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Field } from '@/components/form';
import { SearchSelect } from '@/components/multi-select';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Switch } from '@/components/ui/switch';
import { cn } from '@/lib/utils';
import type { Profile, ScanSubjects } from '@/types';

type Subject = { id: string; name: string; linked: boolean };

export function StartScanDialog({
    kind,
    open,
    onOpenChange,
    profiles,
    subject,
    subjects,
}: {
    kind: 'target' | 'repository';
    open: boolean;
    onOpenChange: (open: boolean) => void;
    profiles: Profile[];
    subject?: Subject;
    subjects?: Subject[];
}) {
    const [picked, setPicked] = useState<string | null>(subject?.id ?? null);
    const current = subject ?? subjects?.find((s) => s.id === picked);
    const includeKey = kind === 'target' ? 'include_repositories' : 'include_targets';
    const form = useForm<{ profile: string; include_repositories: boolean; include_targets: boolean }>({
        profile: 'standard',
        include_repositories: false,
        include_targets: false,
    });

    useEffect(() => {
        if (open) {
            form.setData((data) => ({ ...data, [includeKey]: current?.linked ?? false }));
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, current?.id]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (!current) {
            return;
        }

        form.post(kind === 'target' ? `/targets/${current.id}/scans` : `/repositories/${current.id}/scans`, {
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>{subject ? `Scan ${subject.name}` : kind === 'target' ? 'Start a target scan' : 'Start a repository scan'}</DialogTitle>
                        <DialogDescription>
                            {kind === 'target'
                                ? 'Tasks are queued now and throttled by the soft rate limits. You can follow them live.'
                                : 'The repository is shallow-cloned with its GitHub token, scanned, then the clone is removed.'}
                        </DialogDescription>
                    </DialogHeader>

                    {!subject && (
                        <Field label={kind === 'target' ? 'Target' : 'Repository'} description={kind === 'target' ? 'Only DNS-verified targets can be scanned.' : undefined}>
                            <SearchSelect
                                options={subjects ?? []}
                                value={picked}
                                onChange={setPicked}
                                placeholder={kind === 'target' ? 'Choose a verified target' : 'Choose a repository'}
                                empty={kind === 'target' ? 'No verified target yet.' : 'No repository yet.'}
                            />
                        </Field>
                    )}

                    <div className="grid gap-2">
                        <Label>Profile</Label>
                        <RadioGroup value={form.data.profile} onValueChange={(value) => form.setData('profile', value)} className="gap-2">
                            {profiles.map((profile) => (
                                <label
                                    key={profile.value}
                                    htmlFor={`profile-${profile.value}`}
                                    className={cn(
                                        'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-muted/50',
                                        form.data.profile === profile.value && 'border-primary/50 bg-muted/40 ring-1 ring-primary/20',
                                    )}
                                >
                                    <RadioGroupItem value={profile.value} id={`profile-${profile.value}`} className="mt-0.5" />
                                    <span className="grid gap-0.5">
                                        <span className="text-sm font-medium">{profile.label}</span>
                                        <span className="text-xs text-muted-foreground">{kind === 'target' ? profile.description : profile.repository_description}</span>
                                    </span>
                                </label>
                            ))}
                        </RadioGroup>
                        {form.errors.profile && <p className="text-sm text-destructive">{form.errors.profile}</p>}
                    </div>

                    {current?.linked && (
                        <label className="flex items-start justify-between gap-4 rounded-lg border p-3">
                            <span className="grid gap-0.5">
                                <span className="text-sm font-medium">{kind === 'target' ? 'Also scan linked repositories' : 'Also deep-scan linked targets'}</span>
                                <span className="text-xs text-muted-foreground">
                                    {kind === 'target'
                                        ? 'That code is scanned too, and later DAST checks the routes learned from it.'
                                        : 'Queues a deep DAST scan and live probes on each verified, linked domain.'}
                                </span>
                            </span>
                            <Switch checked={form.data[includeKey]} onCheckedChange={(value) => form.setData(includeKey, value)} />
                        </label>
                    )}

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={!current || form.processing}>
                            <Play /> Start scan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function NewScanMenu({ profiles, subjects }: { profiles: Profile[]; subjects: ScanSubjects }) {
    const [open, setOpen] = useState<'target' | 'repository' | null>(null);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button>
                        <Play /> New scan
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-56">
                    <DropdownMenuItem onSelect={() => setOpen('target')}>
                        <Globe /> Scan a target
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={() => setOpen('repository')}>
                        <FolderGit2 /> Scan a repository
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <StartScanDialog kind="target" open={open === 'target'} onOpenChange={(v) => !v && setOpen(null)} profiles={profiles} subjects={subjects.targets} />
            <StartScanDialog kind="repository" open={open === 'repository'} onOpenChange={(v) => !v && setOpen(null)} profiles={profiles} subjects={subjects.repositories} />
        </>
    );
}
