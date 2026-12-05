import { router, useForm } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { Fingerprint, KeyRound, LoaderCircle, Mail, Smartphone } from 'lucide-react';
import { useState } from 'react';

import { Field } from '@/components/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InputOTP, InputOTPGroup, InputOTPSlot } from '@/components/ui/input-otp';
import AuthLayout from '@/layouts/auth-layout';

type Method = 'app' | 'email' | 'recovery' | 'passkey';

export default function Challenge({ methods, email }: { methods: Record<Method, boolean>; email: string }) {
    const [method, setMethod] = useState<Method>(methods.app ? 'app' : methods.passkey ? 'passkey' : 'email');
    const form = useForm({ method, code: '' });
    const passkey = usePasskeyVerify({
        routes: { options: '/login/challenge/passkey/options', submit: '/login/challenge/passkey' },
        onSuccess: (response) => router.visit((response as { redirect?: string }).redirect ?? '/'),
    });

    const choose = (next: Method) => {
        setMethod(next);
        form.setData({ method: next, code: '' });
        form.clearErrors();
    };

    const submit = (event?: React.FormEvent) => {
        event?.preventDefault();
        form.transform((data) => data);
        form.post('/login/challenge', { onError: () => form.setData('code', '') });
    };

    const descriptions: Record<Method, string> = {
        app: 'Enter the six-digit code from your authenticator app.',
        email: `Enter the six-digit code we sent to ${email}.`,
        recovery: 'Enter one of the recovery codes you saved when you set up the authenticator app. Each works once.',
        passkey: 'Use a passkey or a security key of this account.',
    };

    return (
        <AuthLayout title="Two-factor authentication" description={descriptions[method]}>
            <form onSubmit={submit} className="grid gap-5">
                {method === 'passkey' ? (
                    <div className="grid gap-2">
                        <Button type="button" className="w-full" onClick={passkey.verify} disabled={passkey.isLoading || !passkey.isSupported} autoFocus>
                            {passkey.isLoading ? <LoaderCircle className="animate-spin" /> : <Fingerprint />}
                            Use a passkey
                        </Button>
                        {!passkey.isSupported && <p className="text-center text-xs text-muted-foreground">This browser cannot use passkeys.</p>}
                        {passkey.error && <p className="text-center text-sm text-destructive">{passkey.error}</p>}
                    </div>
                ) : method === 'recovery' ? (
                    <Field label="Recovery code" htmlFor="code" error={form.errors.code}>
                        <Input id="code" autoFocus autoComplete="one-time-code" value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} className="font-mono" placeholder="abcde-12345" />
                    </Field>
                ) : (
                    <div className="grid justify-center gap-2">
                        <InputOTP
                            maxLength={6}
                            value={form.data.code}
                            onChange={(value) => form.setData('code', value)}
                            onComplete={(value: string) => {
                                form.transform((data) => ({ ...data, method, code: value }));
                                form.post('/login/challenge', { onError: () => form.setData('code', '') });
                            }}
                            autoFocus
                            inputMode="numeric"
                            autoComplete="one-time-code"
                        >
                            <InputOTPGroup>
                                {[0, 1, 2, 3, 4, 5].map((index) => (
                                    <InputOTPSlot key={index} index={index} aria-invalid={!!form.errors.code} />
                                ))}
                            </InputOTPGroup>
                        </InputOTP>
                        {form.errors.code && <p className="text-center text-sm text-destructive">{form.errors.code}</p>}
                    </div>
                )}
                {method !== 'passkey' && (
                    <Button type="submit" className="w-full" disabled={form.processing || form.data.code.length < 6}>
                        {form.processing && <LoaderCircle className="animate-spin" />}
                        Verify
                    </Button>
                )}
                <div className="grid gap-1 text-sm">
                    {method !== 'app' && methods.app && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => choose('app')}>
                            <Smartphone /> Use the authenticator app
                        </Button>
                    )}
                    {method !== 'passkey' && methods.passkey && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => choose('passkey')}>
                            <Fingerprint /> Use a passkey or a security key
                        </Button>
                    )}
                    {method !== 'email' && methods.email && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => {
                            choose('email');
                            router.post('/login/challenge/email', {}, { preserveState: true });
                        }}>
                            <Mail /> Send a code by email
                        </Button>
                    )}
                    {method === 'email' && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => router.post('/login/challenge/email', {}, { preserveState: true })}>
                            <Mail /> Send a new code
                        </Button>
                    )}
                    {method !== 'recovery' && methods.recovery && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => choose('recovery')}>
                            <KeyRound /> Use a recovery code
                        </Button>
                    )}
                </div>
            </form>
        </AuthLayout>
    );
}
