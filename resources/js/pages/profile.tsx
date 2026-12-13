import { router, useForm, usePage } from '@inertiajs/react';
import { usePasskeyRegister } from '@laravel/passkeys/react';
import { BookOpenText, Building2, Fingerprint, KeyRound, LoaderCircle, Mail, Plus, ShieldCheck, Smartphone, Trash2, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';

import { CopyButton, CopyField } from '@/components/copy-button';
import { Field } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { RelativeTime } from '@/components/time';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSlot } from '@/components/ui/input-otp';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';

type Props = {
    profile: { name: string; email: string };
    twoFactor: { app: boolean; email: boolean; recovery_codes_left: number; setup: { secret: string; qr: string } | null; mail_configured: boolean };
    tokens: { id: number; name: string; abilities: string; subject: string | null; last_used_at: string | null; created_at: string }[];
    abilities: { value: string; label: string; description: string }[];
    apiDocs: string;
    passkeys: { id: number; name: string; created_at: string | null; last_used_at: string | null }[];
    identities: { id: number; provider: string; email: string | null; last_login_at: string | null }[];
    confirmed: boolean;
};

type Flash = { recoveryCodes?: string[]; token?: { name: string; value: string } };

export default function Profile({ profile, twoFactor, tokens, abilities, apiDocs, passkeys = [], identities = [], confirmed = false }: Props) {
    const page = usePage();
    const flash = (page.flash ?? {}) as Flash;
    const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
    const [issued, setIssued] = useState<{ name: string; value: string } | null>(null);

    useEffect(() => {
        if (flash.recoveryCodes) {
            setRecoveryCodes(flash.recoveryCodes);
        }

        if (flash.token) {
            setIssued(flash.token);
        }
    }, [flash.recoveryCodes, flash.token]);

    return (
        <AppLayout title="Profile" breadcrumbs={[{ title: 'Profile & security' }]}>
            <PageHeader title="Profile & security" description="Your account, two-factor authentication and personal API tokens." />
            <div className="grid gap-6 lg:grid-cols-[14rem_1fr]">
                <nav className="hidden flex-col gap-1 text-sm lg:sticky lg:top-20 lg:flex lg:self-start">
                    {[
                        ['#account', 'Account'],
                        ['#password', 'Password'],
                        ['#two-factor', 'Two-factor authentication'],
                        ['#passkeys', 'Passkeys'],
                        ...(identities.length > 0 ? [['#single-sign-on', 'Single sign-on']] : []),
                        ['#tokens', 'API tokens'],
                    ].map(([href, label]) => (
                        <a key={href} href={href} className="rounded-md px-3 py-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground">
                            {label}
                        </a>
                    ))}
                </nav>
                <div className="grid gap-6">
                    <AccountCard profile={profile} />
                    <PasswordCard />
                    <TwoFactorCard twoFactor={twoFactor} recoveryCodes={recoveryCodes} onDismissCodes={() => setRecoveryCodes(null)} />
                    <PasskeysCard passkeys={passkeys} confirmed={confirmed} />
                    {identities.length > 0 && <SignInsCard identities={identities} />}
                    <TokensCard tokens={tokens} abilities={abilities} apiDocs={apiDocs} issued={issued} onDismiss={() => setIssued(null)} />
                </div>
            </div>
        </AppLayout>
    );
}

function AccountCard({ profile }: { profile: Props['profile'] }) {
    const form = useForm({ name: profile.name, email: profile.email, current_password: '' });
    const emailChanged = form.data.email !== profile.email;

    return (
        <Card id="account" className="scroll-mt-20">
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch('/profile', { preserveScroll: true, onSuccess: () => form.reset('current_password') });
                }}
                className="grid gap-6"
            >
                <CardHeader>
                    <CardTitle>Account</CardTitle>
                    <CardDescription>Your name and the email you sign in with. Email codes are sent there too.</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-5 sm:grid-cols-2">
                    <Field label="Name" htmlFor="name" error={form.errors.name}>
                        <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </Field>
                    <Field label="Email" htmlFor="email" error={form.errors.email}>
                        <Input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </Field>
                    {emailChanged && (
                        <Field label="Current password" htmlFor="account-password" error={form.errors.current_password} description="Needed to change your email." className="sm:col-span-2">
                            <Input id="account-password" type="password" autoComplete="current-password" value={form.data.current_password} onChange={(e) => form.setData('current_password', e.target.value)} />
                        </Field>
                    )}
                </CardContent>
                <CardFooter className="justify-end border-t">
                    <Button type="submit" disabled={form.processing || !form.isDirty}>
                        Save
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
}

function PasswordCard() {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });

    return (
        <Card id="password" className="scroll-mt-20">
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put('/profile/password', { preserveScroll: true, onSuccess: () => form.reset() });
                }}
                className="grid gap-6"
            >
                <CardHeader>
                    <CardTitle>Password</CardTitle>
                    <CardDescription>At least 12 characters. A passphrase from a password manager is best.</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-5 sm:grid-cols-3">
                    <Field label="Current password" htmlFor="current_password" error={form.errors.current_password}>
                        <Input id="current_password" type="password" autoComplete="current-password" value={form.data.current_password} onChange={(e) => form.setData('current_password', e.target.value)} />
                    </Field>
                    <Field label="New password" htmlFor="new_password" error={form.errors.password}>
                        <Input id="new_password" type="password" autoComplete="new-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                    </Field>
                    <Field label="Confirm" htmlFor="password_confirmation" error={form.errors.password_confirmation}>
                        <Input id="password_confirmation" type="password" autoComplete="new-password" value={form.data.password_confirmation} onChange={(e) => form.setData('password_confirmation', e.target.value)} />
                    </Field>
                </CardContent>
                <CardFooter className="justify-end border-t">
                    <Button type="submit" disabled={form.processing || !form.data.password}>
                        Change password
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
}

function TwoFactorCard({ twoFactor, recoveryCodes, onDismissCodes }: { twoFactor: Props['twoFactor']; recoveryCodes: string[] | null; onDismissCodes: () => void }) {
    const [confirmPassword, setConfirmPassword] = useState<{ title: string; description: string; href: string; method: 'post' | 'delete'; action: string } | null>(null);
    const [emailSetup, setEmailSetup] = useState(false);
    const appForm = useForm({ code: '' });
    const emailForm = useForm({ code: '' });
    const enabled = twoFactor.app || twoFactor.email;

    return (
        <Card id="two-factor" className="scroll-mt-20">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    Two-factor authentication
                    {enabled ? <Badge variant="success">On</Badge> : <Badge variant="medium">Off</Badge>}
                </CardTitle>
                <CardDescription>A second step at every sign-in. Use an authenticator app, a code by email, a passkey (below), or more than one.</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {!enabled && (
                    <Alert variant="warning">
                        <TriangleAlert />
                        <AlertTitle>Your account is protected by a password only</AlertTitle>
                        <AlertDescription>Hackly holds tokens for your repositories and findings about your systems. Turn on at least one method.</AlertDescription>
                    </Alert>
                )}

                {recoveryCodes && (
                    <div className="grid gap-3 rounded-lg border border-success/30 bg-success-soft p-4">
                        <div className="flex items-start justify-between gap-2">
                            <div>
                                <p className="font-medium">Your recovery codes</p>
                                <p className="text-sm text-muted-foreground">Each works once, when your phone is not at hand. Hackly will not show them again.</p>
                            </div>
                            <CopyButton value={recoveryCodes.join('\n')} label="Copy all" showLabel size="sm" />
                        </div>
                        <ul className="grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">
                            {recoveryCodes.map((code) => (
                                <li key={code} className="rounded-md border bg-background px-2 py-1 text-center">
                                    {code}
                                </li>
                            ))}
                        </ul>
                        <Button variant="outline" size="sm" className="w-fit" onClick={onDismissCodes}>
                            I have saved them
                        </Button>
                    </div>
                )}

                <div className="grid gap-4 rounded-lg border p-4">
                    <div className="flex items-start gap-3">
                        <Smartphone className="mt-0.5 size-5 text-muted-foreground" />
                        <div className="flex-1">
                            <p className="font-medium">Authenticator app</p>
                            <p className="text-sm text-muted-foreground">
                                {twoFactor.app ? `On. ${twoFactor.recovery_codes_left} recovery codes left.` : '1Password, Bitwarden, Google Authenticator or any TOTP app.'}
                            </p>
                        </div>
                        {twoFactor.app ? (
                            <div className="flex flex-wrap justify-end gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setConfirmPassword({ title: 'New recovery codes', description: 'The current ones stop working.', href: '/profile/two-factor/recovery-codes', method: 'post', action: 'Create new codes' })}
                                >
                                    <KeyRound /> New recovery codes
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setConfirmPassword({ title: 'Turn off the authenticator app?', description: 'Sign-ins will no longer ask for its codes, and the recovery codes are deleted.', href: '/profile/two-factor/app', method: 'delete', action: 'Turn off' })}
                                >
                                    Turn off
                                </Button>
                            </div>
                        ) : (
                            !twoFactor.setup && (
                                <Button size="sm" onClick={() => router.post('/profile/two-factor/app', {}, { preserveScroll: true })}>
                                    Set up
                                </Button>
                            )
                        )}
                    </div>
                    {twoFactor.setup && (
                        <div className="grid gap-5 border-t pt-4 md:grid-cols-[auto_1fr]">
                            <div className="rounded-lg border bg-white p-3" dangerouslySetInnerHTML={{ __html: twoFactor.setup.qr }} aria-label="QR code for the authenticator app" />
                            <form
                                className="grid content-start gap-4"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    appForm.post('/profile/two-factor/app/confirm', { preserveScroll: true, onSuccess: () => appForm.reset() });
                                }}
                            >
                                <div className="grid gap-1.5">
                                    <p className="text-sm">1. Scan the QR code, or enter this key by hand:</p>
                                    <CopyField value={twoFactor.setup.secret} label="setup key" />
                                </div>
                                <Field label="2. Enter the six-digit code it shows" error={appForm.errors.code}>
                                    <InputOTP maxLength={6} value={appForm.data.code} onChange={(value) => appForm.setData('code', value)} inputMode="numeric" autoComplete="one-time-code">
                                        <InputOTPGroup>
                                            {[0, 1, 2, 3, 4, 5].map((i) => (
                                                <InputOTPSlot key={i} index={i} />
                                            ))}
                                        </InputOTPGroup>
                                    </InputOTP>
                                </Field>
                                <div className="flex gap-2">
                                    <Button type="submit" disabled={appForm.processing || appForm.data.code.length < 6}>
                                        Turn on
                                    </Button>
                                    <Button type="button" variant="ghost" onClick={() => router.delete('/profile/two-factor/app/setup', { preserveScroll: true })}>
                                        Cancel
                                    </Button>
                                </div>
                            </form>
                        </div>
                    )}
                </div>

                <div className="grid gap-4 rounded-lg border p-4">
                    <div className="flex items-start gap-3">
                        <Mail className="mt-0.5 size-5 text-muted-foreground" />
                        <div className="flex-1">
                            <p className="font-medium">Code by email</p>
                            <p className="text-sm text-muted-foreground">
                                {twoFactor.email ? 'On. A six-digit code is emailed at every sign-in.' : 'A six-digit code sent to your email at every sign-in.'}
                                {!twoFactor.mail_configured && ' Mail is not configured on this server (MAIL_MAILER): codes would not arrive.'}
                            </p>
                        </div>
                        {twoFactor.email ? (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setConfirmPassword({ title: 'Turn off email codes?', description: 'Sign-ins will no longer send a code by email.', href: '/profile/two-factor/email', method: 'delete', action: 'Turn off' })}
                            >
                                Turn off
                            </Button>
                        ) : (
                            !emailSetup && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!twoFactor.mail_configured}
                                    onClick={() => router.post('/profile/two-factor/email/send', {}, { preserveScroll: true, onSuccess: () => setEmailSetup(true) })}
                                >
                                    Set up
                                </Button>
                            )
                        )}
                    </div>
                    {emailSetup && !twoFactor.email && (
                        <form
                            className="grid gap-3 border-t pt-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                emailForm.post('/profile/two-factor/email', { preserveScroll: true, onSuccess: () => setEmailSetup(false) });
                            }}
                        >
                            <Field label="Enter the code we just emailed you" error={emailForm.errors.code}>
                                <InputOTP maxLength={6} value={emailForm.data.code} onChange={(value) => emailForm.setData('code', value)} inputMode="numeric">
                                    <InputOTPGroup>
                                        {[0, 1, 2, 3, 4, 5].map((i) => (
                                            <InputOTPSlot key={i} index={i} />
                                        ))}
                                    </InputOTPGroup>
                                </InputOTP>
                            </Field>
                            <div className="flex gap-2">
                                <Button type="submit" disabled={emailForm.processing || emailForm.data.code.length < 6}>
                                    Turn on
                                </Button>
                                <Button type="button" variant="ghost" onClick={() => setEmailSetup(false)}>
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    )}
                </div>
            </CardContent>
            <PasswordConfirmDialog request={confirmPassword} onClose={() => setConfirmPassword(null)} />
        </Card>
    );
}

function PasswordConfirmDialog({ request, onClose }: { request: { title: string; description: string; href: string; method: 'post' | 'delete'; action: string } | null; onClose: () => void }) {
    const form = useForm({ password: '' });

    useEffect(() => {
        form.reset();
        form.clearErrors();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [request]);

    return (
        <Dialog open={request !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <form
                    className="grid gap-5"
                    onSubmit={(e) => {
                        e.preventDefault();

                        if (!request) {
                            return;
                        }

                        const options = { preserveScroll: true, onSuccess: () => onClose() };

                        if (request.method === 'delete') {
                            form.delete(request.href, options);
                        } else {
                            form.post(request.href, options);
                        }
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{request?.title}</DialogTitle>
                        <DialogDescription>{request?.description} Confirm with your password.</DialogDescription>
                    </DialogHeader>
                    <Field label="Password" htmlFor="confirm-password" error={form.errors.password}>
                        <Input id="confirm-password" type="password" autoComplete="current-password" autoFocus value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Cancel
                        </Button>
                        <Button type="submit" variant={request?.method === 'delete' ? 'destructive' : 'default'} disabled={form.processing || !form.data.password}>
                            {request?.action}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function TokensCard({ tokens, abilities, apiDocs, issued, onDismiss }: { tokens: Props['tokens']; abilities: Props['abilities']; apiDocs: string; issued: { name: string; value: string } | null; onDismiss: () => void }) {
    const [creating, setCreating] = useState(false);
    const form = useForm({ name: '', ability: 'read' });

    return (
        <Card id="tokens" className="scroll-mt-20">
            <CardHeader>
                <CardTitle>API tokens</CardTitle>
                <CardDescription>Personal tokens for the Hackly API and, for AI clients, the MCP server. The secret is shown once and stored only as a hash. Send it as <code className="font-mono">Authorization: Bearer hk_…</code>.</CardDescription>
                <CardAction className="flex gap-2">
                    <Button variant="ghost" size="sm" asChild>
                        <a href={apiDocs} target="_blank" rel="noopener">
                            <BookOpenText /> Reference
                        </a>
                    </Button>
                    <Button size="sm" onClick={() => setCreating(true)}>
                        <Plus /> New token
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent className="grid gap-4">
                {issued && (
                    <div className="grid gap-3 rounded-lg border border-success/30 bg-success-soft p-4">
                        <p className="text-sm">
                            <strong>{issued.name}</strong> is ready. Copy it now: it will not be shown again.
                        </p>
                        <CopyField value={issued.value} label="token" />
                        <Button variant="outline" size="sm" className="w-fit" onClick={onDismiss}>
                            I have saved it
                        </Button>
                    </div>
                )}
                {tokens.length === 0 ? (
                    <p className="text-sm text-muted-foreground">No tokens yet. Create one to call /api/v1 from CI, scripts or other tools.</p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {tokens.map((token) => (
                            <li key={token.id} className="flex items-center gap-3 px-4 py-3">
                                <KeyRound className="size-4 text-muted-foreground" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium">{token.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {token.abilities}
                                        {token.subject ? `: ${token.subject}` : ''} · created <RelativeTime value={token.created_at} /> · {token.last_used_at ? <>used <RelativeTime value={token.last_used_at} /></> : 'never used'}
                                    </p>
                                </div>
                                <Button variant="ghost" size="icon-sm" aria-label={`Revoke ${token.name}`} onClick={() => router.delete(`/profile/tokens/${token.id}`, { preserveScroll: true })}>
                                    <Trash2 />
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
            <Dialog open={creating} onOpenChange={setCreating}>
                <DialogContent>
                    <form
                        className="grid gap-5"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/profile/tokens', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setCreating(false);
                                },
                            });
                        }}
                    >
                        <DialogHeader>
                            <DialogTitle>New API token</DialogTitle>
                            <DialogDescription>Give it a name you will recognise, and only the access it needs.</DialogDescription>
                        </DialogHeader>
                        <Field label="Name" htmlFor="token-name" error={form.errors.name}>
                            <Input id="token-name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="CI, laptop, automation" autoFocus />
                        </Field>
                        <Field label="Access" error={form.errors.ability} description={abilities.find((a) => a.value === form.data.ability)?.description}>
                            <Select value={form.data.ability} onValueChange={(value) => form.setData('ability', value)}>
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {abilities.map((ability) => (
                                        <SelectItem key={ability.value} value={ability.value}>
                                            {ability.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setCreating(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                <ShieldCheck /> Create token
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </Card>
    );
}

function PasskeysCard({ passkeys, confirmed }: { passkeys: Props['passkeys']; confirmed: boolean }) {
    const [name, setName] = useState('');
    const passkey = usePasskeyRegister({
        onSuccess: () => {
            setName('');
            router.reload({ only: ['passkeys'] });
        },
    });

    return (
        <Card id="passkeys" className="scroll-mt-20">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    Passkeys and security keys
                    {passkeys.length > 0 && <Badge variant="success">{passkeys.length}</Badge>}
                </CardTitle>
                <CardDescription>Sign in with your fingerprint, your face or a security key instead of the password, and use them as the second factor after it. A passkey cannot be phished.</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {passkeys.length > 0 && (
                    <ul className="divide-y rounded-lg border">
                        {passkeys.map((item) => (
                            <li key={item.id} className="flex items-center justify-between gap-3 px-4 py-3">
                                <div className="flex min-w-0 items-center gap-3">
                                    <Fingerprint className="size-5 shrink-0 text-muted-foreground" />
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">{item.name}</p>
                                        <p className="text-xs text-muted-foreground">{item.last_used_at ? <>Last used <RelativeTime value={item.last_used_at} /></> : 'Never used yet'}</p>
                                    </div>
                                </div>
                                {confirmed && (
                                    <Button variant="ghost" size="icon" aria-label={`Remove ${item.name}`} onClick={() => router.delete(`/user/passkeys/${item.id}`, { preserveScroll: true })}>
                                        <Trash2 />
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                {!passkey.isSupported ? (
                    <p className="text-sm text-muted-foreground">This browser cannot create passkeys.</p>
                ) : confirmed ? (
                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            void passkey.register(name.trim() || 'Passkey');
                        }}
                    >
                        <Field label="Name" htmlFor="passkey_name" className="min-w-48 flex-1">
                            <Input id="passkey_name" placeholder="MacBook, iPhone, YubiKey…" maxLength={255} value={name} onChange={(e) => setName(e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={passkey.isLoading}>
                            {passkey.isLoading ? <LoaderCircle className="animate-spin" /> : <Plus />}
                            Add a passkey
                        </Button>
                        {passkey.error && <p className="basis-full text-sm text-destructive">{passkey.error}</p>}
                    </form>
                ) : (
                    <Button variant="outline" className="w-fit" asChild>
                        <a href="/confirm-password">
                            <ShieldCheck />
                            Confirm it is you to manage passkeys
                        </a>
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function SignInsCard({ identities }: { identities: Props['identities'] }) {
    return (
        <Card id="single-sign-on" className="scroll-mt-20">
            <CardHeader>
                <CardTitle>Single sign-on</CardTitle>
                <CardDescription>The accounts of your organisation that sign you in to Hackly.</CardDescription>
            </CardHeader>
            <CardContent>
                <ul className="divide-y rounded-lg border">
                    {identities.map((identity) => (
                        <li key={identity.id} className="flex items-center justify-between gap-3 px-4 py-3">
                            <div className="flex min-w-0 items-center gap-3">
                                <Building2 className="size-5 shrink-0 text-muted-foreground" />
                                <div className="min-w-0">
                                    <p className="truncate font-medium">{identity.provider}</p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {identity.email ?? '—'}
                                        {identity.last_login_at && (
                                            <>
                                                {' · last sign-in '}
                                                <RelativeTime value={identity.last_login_at} />
                                            </>
                                        )}
                                    </p>
                                </div>
                            </div>
                            <Button variant="ghost" size="icon" aria-label={`Untie ${identity.provider}`} onClick={() => router.delete(`/profile/sign-ins/${identity.id}`, { preserveScroll: true })}>
                                <Trash2 />
                            </Button>
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}
