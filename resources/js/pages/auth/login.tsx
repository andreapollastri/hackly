import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';

import { Field } from '@/components/form';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Sign in" description="Welcome back. Sign in to your Hackly workspace.">
            <form onSubmit={submit} className="grid gap-5">
                <Field label="Email" htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="username"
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
                <p className="text-center text-xs text-balance text-muted-foreground">Forgot your password? An administrator can reset it from the server with hackly:user.</p>
            </form>
        </AuthLayout>
    );
}
