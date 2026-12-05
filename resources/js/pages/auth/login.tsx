import { Link, router, useForm, usePage } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { Building2, Fingerprint, LoaderCircle } from 'lucide-react';

import { Field, InputError } from '@/components/form';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

interface Props {
    providers?: Array<{ slug: string; name: string; preset: string }>;
    ssoOnly?: boolean;
    passwordSignIn?: boolean;
}

export default function Login({ providers = [], ssoOnly = false, passwordSignIn = true }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const form = useForm({ email: '', password: '', remember: false });
    const passkey = usePasskeyVerify({
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? '/'),
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Sign in" description={passwordSignIn ? 'Welcome back. Sign in to your Hackly workspace.' : 'Use the account of your organisation to continue.'}>
            {providers.length > 0 && (
                <div className="mb-5 grid gap-2">
                    {providers.map((provider) => (
                        <Button key={provider.slug} variant="outline" className="w-full" asChild>
                            <a href={`/auth/sso/${provider.slug}`}>
                                <Building2 />
                                Continue with {provider.name}
                            </a>
                        </Button>
                    ))}
                    <InputError message={errors.sso} />
                </div>
            )}

            {passwordSignIn && (
                <>
                    {providers.length > 0 && (
                        <div className="mb-5 flex items-center gap-3 text-xs text-muted-foreground uppercase">
                            <span className="h-px flex-1 bg-border" />
                            or
                            <span className="h-px flex-1 bg-border" />
                        </div>
                    )}
                    <form onSubmit={submit} className="grid gap-5">
                        <Field label="Email" htmlFor="email" error={form.errors.email}>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username webauthn"
                                autoFocus
                                required
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                aria-invalid={!!form.errors.email}
                                placeholder="you@example.com"
                            />
                        </Field>
                        <Field label="Password" htmlFor="password" error={form.errors.password}>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                aria-invalid={!!form.errors.password}
                            />
                        </Field>
                        <div className="flex items-center gap-2">
                            <Checkbox id="remember" checked={form.data.remember} onCheckedChange={(value) => form.setData('remember', value === true)} />
                            <Label htmlFor="remember" className="font-normal">
                                Remember me on this device
                            </Label>
                        </div>
                        <Button type="submit" className="w-full" disabled={form.processing}>
                            {form.processing && <LoaderCircle className="animate-spin" />}
                            Sign in
                        </Button>
                    </form>
                    {passkey.isSupported && (
                        <div className="mt-3 grid gap-2">
                            <Button type="button" variant="ghost" className="w-full" onClick={passkey.verify} disabled={passkey.isLoading}>
                                {passkey.isLoading ? <LoaderCircle className="animate-spin" /> : <Fingerprint />}
                                Sign in with a passkey
                            </Button>
                            {passkey.error && <p className="text-center text-sm text-destructive">{passkey.error}</p>}
                        </div>
                    )}
                    <p className="mt-5 text-center text-xs text-balance text-muted-foreground">Forgot your password? An administrator can reset it from the server with hackly:user.</p>
                </>
            )}

            {ssoOnly && (
                <p className="mt-5 text-center text-xs text-muted-foreground">
                    {passwordSignIn ? (
                        <Link href="/login" className="underline-offset-4 hover:underline">
                            Back to single sign-on
                        </Link>
                    ) : (
                        <Link href="/login?local=1" className="underline-offset-4 hover:underline">
                            Sign in with a password instead
                        </Link>
                    )}
                </p>
            )}
        </AuthLayout>
    );
}
