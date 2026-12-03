import { Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import type { ReactNode } from 'react';

import { AppLogoMark } from '@/components/app-logo';

export default function AuthLayout({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <div className="grid min-h-svh lg:grid-cols-[1fr_1.1fr]">
            <Head title={title} />
            <div className="flex flex-col gap-4 p-6 md:p-10">
                <div className="flex items-center gap-2.5 font-semibold tracking-tight">
                    <AppLogoMark />
                    Hackly
                </div>
                <div className="flex flex-1 items-center justify-center">
                    <div className="w-full max-w-sm">
                        <div className="mb-6 space-y-1.5">
                            <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                            {description && <p className="text-sm text-balance text-muted-foreground">{description}</p>}
                        </div>
                        {children}
                    </div>
                </div>
                <p className="flex items-start gap-2 text-xs text-muted-foreground">
                    <ShieldCheck className="mt-px size-3.5 shrink-0" />
                    Only scan targets and repositories you are authorized to assess. Hackly enforces DNS ownership before any target scan.
                </p>
            </div>
            <div className="relative hidden overflow-hidden border-l bg-muted/40 lg:block">
                <AuthArt />
            </div>
        </div>
    );
}

function AuthArt() {
    return (
        <div className="absolute inset-0 flex items-center justify-center">
            <div className="absolute inset-0 bg-[radial-gradient(circle_at_50%_45%,var(--brand-soft),transparent_60%)]" />
            <div
                className="absolute inset-0 opacity-[0.35] dark:opacity-20"
                style={{
                    backgroundImage: 'linear-gradient(var(--border) 1px, transparent 1px), linear-gradient(90deg, var(--border) 1px, transparent 1px)',
                    backgroundSize: '40px 40px',
                    maskImage: 'radial-gradient(circle at 50% 45%, black, transparent 70%)',
                }}
            />
            <div className="relative grid max-w-md gap-6 p-10">
                <svg viewBox="0 0 240 240" className="mx-auto size-56 text-brand" aria-hidden="true">
                    <circle cx="120" cy="120" r="110" fill="none" stroke="currentColor" strokeOpacity=".18" />
                    <circle cx="120" cy="120" r="78" fill="none" stroke="currentColor" strokeOpacity=".28" />
                    <circle cx="120" cy="120" r="46" fill="none" stroke="currentColor" strokeOpacity=".4" />
                    <path d="M120 120 L120 10 A110 110 0 0 1 215 175 Z" fill="currentColor" fillOpacity=".1">
                        <animateTransform attributeName="transform" type="rotate" from="0 120 120" to="360 120 120" dur="8s" repeatCount="indefinite" />
                    </path>
                    <circle cx="120" cy="120" r="7" fill="currentColor" />
                    <circle cx="170" cy="78" r="4" className="fill-high" />
                    <circle cx="72" cy="150" r="3.5" className="fill-medium" />
                    <circle cx="160" cy="172" r="3" className="fill-low" />
                </svg>
                <div className="space-y-2 text-center">
                    <p className="text-lg font-semibold tracking-tight">Prove you own it. Scan it. Triage what matters.</p>
                    <p className="text-sm text-muted-foreground">Domains and GitHub repositories in one calm place, on your own server.</p>
                </div>
            </div>
        </div>
    );
}
