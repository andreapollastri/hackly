import { Head, usePage } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import type { ReactNode } from 'react';

import { AppLogoMark } from '@/components/app-logo';
import { DoorArt } from '@/components/door/door-art';
import type { SharedProps } from '@/types';

/**
 * The door: the form on one side, an abstract composition in Hackly's colours on the other (from 1024px) — the
 * sign-in of every product of the family looks like this.
 */
export default function AuthLayout({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    const { app } = usePage<SharedProps>().props;

    return (
        <div className="grid min-h-svh lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
            <Head title={title} />
            <div className="flex min-w-0 flex-col gap-4 p-6 md:p-10">
                <header className="flex items-center justify-between gap-3">
                    <span className="inline-flex items-center gap-2 font-semibold tracking-tight">
                        <AppLogoMark />
                        Hackly
                    </span>
                </header>
                <main className="flex flex-1 items-center justify-center">
                    <div className="w-full max-w-sm">
                        <div className="mb-6 space-y-2 text-center">
                            <h1 className="text-2xl font-bold tracking-tight text-balance">{title}</h1>
                            {description && <p className="text-sm text-balance text-muted-foreground">{description}</p>}
                        </div>
                        {children}
                    </div>
                </main>
                <footer className="grid justify-items-center gap-2 text-center text-xs text-muted-foreground">
                    <p className="flex max-w-md items-start gap-2 text-balance">
                        <ShieldCheck className="mt-px size-3.5 shrink-0" />
                        Only scan targets and repositories you are authorized to assess. Hackly enforces DNS ownership before any target scan.
                    </p>
                    <span>Hackly v{app.version}</span>
                </footer>
            </div>
            <DoorArt />
        </div>
    );
}
