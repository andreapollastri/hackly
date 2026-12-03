import { useForm } from '@inertiajs/react';
import { Plus, ShieldCheck, ShieldOff, Trash2, Users as UsersIcon } from 'lucide-react';
import { useState } from 'react';

import { ConfirmAction } from '@/components/confirm-action';
import { Field } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { RelativeTime } from '@/components/time';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';

type User = { id: string; name: string; email: string; initials: string; two_factor: boolean; created_at: string; current: boolean };

export default function Users({ users }: { users: User[] }) {
    const [creating, setCreating] = useState(false);
    const [removing, setRemoving] = useState<User | null>(null);

    return (
        <AppLayout title="Users" breadcrumbs={[{ title: 'Settings' }, { title: 'Users' }]}>
            <PageHeader
                title="Users"
                description="The people who can sign in. Hackly has no roles: everyone here administers the whole workspace."
                actions={
                    <Button onClick={() => setCreating(true)}>
                        <Plus /> Add user
                    </Button>
                }
            />
            <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                <Table>
                    <TableHeader>
                        <TableRow className="hover:bg-transparent">
                            <TableHead>User</TableHead>
                            <TableHead>Two-factor</TableHead>
                            <TableHead className="hidden md:table-cell">Added</TableHead>
                            <TableHead className="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell>
                                    <div className="flex items-center gap-3">
                                        <Avatar className="size-8">
                                            <AvatarFallback className="bg-brand-soft text-brand">{user.initials}</AvatarFallback>
                                        </Avatar>
                                        <div>
                                            <p className="font-medium">
                                                {user.name} {user.current && <Badge variant="muted" className="ml-1">You</Badge>}
                                            </p>
                                            <p className="text-xs text-muted-foreground">{user.email}</p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {user.two_factor ? (
                                        <Badge variant="success" className="gap-1"><ShieldCheck /> On</Badge>
                                    ) : (
                                        <Badge variant="medium" className="gap-1"><ShieldOff /> Off</Badge>
                                    )}
                                </TableCell>
                                <TableCell className="hidden text-muted-foreground md:table-cell">
                                    <RelativeTime value={user.created_at} />
                                </TableCell>
                                <TableCell>
                                    {!user.current && (
                                        <Button variant="ghost" size="icon-sm" onClick={() => setRemoving(user)} aria-label={`Remove ${user.name}`}>
                                            <Trash2 />
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
            <div className="flex items-start gap-3 rounded-xl border border-dashed p-5 text-sm text-muted-foreground">
                <UsersIcon className="mt-0.5 size-4 shrink-0" />
                <p>
                    Someone lost their password or their authenticator? From the server: <code className="font-mono text-foreground">php artisan hackly:user their@email --generate --reset-2fa</code>.
                </p>
            </div>
            <CreateUserDialog open={creating} onOpenChange={setCreating} />
            <ConfirmAction
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title={`Remove ${removing?.name}?`}
                description="They can no longer sign in, and their API tokens are revoked. What they created stays."
                confirm="Remove user"
                destructive
                method="delete"
                href={`/users/${removing?.id}`}
            />
        </AppLayout>
    );
}

function CreateUserDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
    const form = useForm({ name: '', email: '', password: '' });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/users', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
            },
        });
    };

    const generate = () => {
        const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789-_';
        const bytes = crypto.getRandomValues(new Uint8Array(20));
        form.setData('password', Array.from(bytes, (b) => alphabet[b % alphabet.length]).join(''));
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>Add a user</DialogTitle>
                        <DialogDescription>Share the password privately. They should change it and turn on two-factor authentication.</DialogDescription>
                    </DialogHeader>
                    <Field label="Name" htmlFor="user-name" error={form.errors.name}>
                        <Input id="user-name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                    </Field>
                    <Field label="Email" htmlFor="user-email" error={form.errors.email}>
                        <Input id="user-email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </Field>
                    <Field label="Password" htmlFor="user-password" error={form.errors.password} description="At least 12 characters.">
                        <div className="flex gap-2">
                            <Input id="user-password" type="text" autoComplete="new-password" className="font-mono" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                            <Button type="button" variant="outline" onClick={generate}>
                                Generate
                            </Button>
                        </div>
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Add user
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
