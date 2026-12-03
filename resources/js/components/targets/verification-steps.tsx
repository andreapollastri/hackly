import { router } from '@inertiajs/react';
import { LoaderCircle, ShieldCheck } from 'lucide-react';
import { useState } from 'react';

import { CopyButton } from '@/components/copy-button';
import { Button } from '@/components/ui/button';

export function VerificationSteps({ targetId, host, token, scannerIp }: { targetId: string; host: string; token: string; scannerIp: string | null }) {
    const [checking, setChecking] = useState(false);

    const rows = [
        { label: 'Type', value: 'TXT' },
        { label: 'Host / name', value: host, hint: 'Use “@” if your DNS provider expects a name relative to the zone.' },
        { label: 'Value', value: token },
        { label: 'Scanner IP', value: scannerIp ?? 'Set HACKLY_EGRESS_IP', hint: 'Allowlist this address if the target only accepts known IPs. DAST and penetration tests leave from it.' },
    ];

    const check = () => {
        setChecking(true);
        router.post(`/targets/${targetId}/verify`, {}, { preserveScroll: true, onFinish: () => setChecking(false) });
    };

    return (
        <ol className="grid gap-5">
            <li className="grid grid-cols-[1.5rem_1fr] gap-3">
                <span className="flex size-6 items-center justify-center rounded-full bg-foreground text-xs font-semibold text-background">1</span>
                <div className="grid gap-3">
                    <p className="font-medium">Add this TXT record at your DNS provider</p>
                    <div className="divide-y overflow-hidden rounded-lg border">
                        {rows.map((row) => (
                            <div key={row.label} className="grid gap-1 px-3 py-2.5 sm:grid-cols-[8rem_1fr_auto] sm:items-center sm:gap-3">
                                <span className="text-xs text-muted-foreground">{row.label}</span>
                                <div className="min-w-0">
                                    <code className="block truncate font-mono text-sm" title={row.value}>
                                        {row.value}
                                    </code>
                                    {row.hint && <p className="mt-0.5 text-xs text-muted-foreground">{row.hint}</p>}
                                </div>
                                <CopyButton value={row.value} label={`Copy ${row.label.toLowerCase()}`} />
                            </div>
                        ))}
                    </div>
                </div>
            </li>
            <li className="grid grid-cols-[1.5rem_1fr] gap-3">
                <span className="flex size-6 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">2</span>
                <div>
                    <p className="font-medium">Wait for DNS propagation</p>
                    <p className="text-sm text-muted-foreground">Usually a few minutes, up to an hour with some providers. Existing TXT records (SPF and others) can stay: add a new one.</p>
                </div>
            </li>
            <li className="grid grid-cols-[1.5rem_1fr] gap-3">
                <span className="flex size-6 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">3</span>
                <div className="grid gap-3">
                    <div>
                        <p className="font-medium">Check DNS</p>
                        <p className="text-sm text-muted-foreground">
                            Hackly looks up the TXT records of <strong className="text-foreground">{host}</strong>. Once the token is found the target is unlocked. You can remove the record afterwards.
                        </p>
                    </div>
                    <Button onClick={check} disabled={checking} className="w-fit">
                        {checking ? <LoaderCircle className="animate-spin" /> : <ShieldCheck />}
                        Check DNS now
                    </Button>
                </div>
            </li>
        </ol>
    );
}
