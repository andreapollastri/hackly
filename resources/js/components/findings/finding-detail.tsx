import { Link, router } from '@inertiajs/react';
import { Bot, ClipboardCopy, ExternalLink, FolderGit2, Globe, Link2, Link2Off, ListChecks } from 'lucide-react';
import { toast } from 'sonner';

import { FindingStatusBadge, ReachabilityBadge } from '@/components/badges';
import { CopyButton, CopyField } from '@/components/copy-button';
import { availableTransitions, useTriage } from '@/components/findings/triage';
import { SeverityBadge } from '@/components/severity';
import { RelativeTime } from '@/components/time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { formatDateTime, shortId } from '@/lib/format';
import { copyText } from '@/lib/http';
import type { FindingDetail } from '@/types';

export function FindingDetailView({ finding, onChange }: { finding: FindingDetail; onChange?: () => void }) {
    const { apply, dialog } = useTriage(onChange);
    const subjectHref = finding.subject.id ? (finding.subject.kind === 'repository' ? `/repositories/${finding.subject.id}` : `/targets/${finding.subject.id}`) : null;
    const scanHref = finding.scan ? (finding.scan.kind === 'repository' ? `/repo-scans/${finding.scan.id}` : `/scans/${finding.scan.id}`) : null;
    const cveHref = finding.cve?.toUpperCase().startsWith('CVE-') ? `https://nvd.nist.gov/vuln/detail/${finding.cve.toUpperCase()}` : finding.cve?.toUpperCase().startsWith('GHSA-') ? `https://github.com/advisories/${finding.cve}` : null;

    const share = () =>
        router.post(`/findings/${finding.id}/share`, {}, { preserveScroll: true, preserveState: true, onSuccess: () => onChange?.() });
    const unshare = () =>
        router.delete(`/findings/${finding.id}/share`, { preserveScroll: true, preserveState: true, onSuccess: () => onChange?.() });

    return (
        <div className="grid gap-6">
            <div className="grid gap-3">
                <div className="flex flex-wrap items-center gap-2">
                    <SeverityBadge severity={finding.severity} />
                    <FindingStatusBadge status={finding.status} />
                    <Badge variant="outline" className="font-mono font-normal">
                        {finding.source}
                    </Badge>
                    {finding.category && <Badge variant="muted">{finding.category_label}</Badge>}
                </div>
                <h2 className="text-lg leading-snug font-semibold tracking-tight">{finding.title}</h2>
                {finding.description ? (
                    <p className="text-sm leading-relaxed whitespace-pre-line text-muted-foreground">{finding.description}</p>
                ) : (
                    <p className="text-sm text-muted-foreground italic">No description provided by the scanner.</p>
                )}
            </div>

            <div className="flex flex-wrap gap-2">
                {availableTransitions(finding.status).map((t) => (
                    <Button key={t.to} size="sm" variant={t.to === 'fixed' ? 'default' : 'outline'} onClick={() => apply([finding.id], t.to)}>
                        <t.icon />
                        {t.label.replace('…', '')}
                    </Button>
                ))}
            </div>

            {finding.false_positive_note && (
                <div className="rounded-lg border bg-muted/40 p-4">
                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">False positive note</p>
                    <p className="mt-1.5 text-sm whitespace-pre-line">{finding.false_positive_note}</p>
                    {(finding.false_positive_noted_by || finding.false_positive_noted_at) && (
                        <p className="mt-2 text-xs text-muted-foreground">
                            {finding.false_positive_noted_by ?? 'Someone'} · {formatDateTime(finding.false_positive_noted_at)}
                        </p>
                    )}
                </div>
            )}

            <dl className="grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <Meta label={finding.subject.kind === 'repository' ? 'Repository' : 'Target'}>
                    {subjectHref ? (
                        <Link href={subjectHref} className="inline-flex items-center gap-1.5 font-medium hover:underline">
                            {finding.subject.kind === 'repository' ? <FolderGit2 className="size-3.5 text-muted-foreground" /> : <Globe className="size-3.5 text-muted-foreground" />}
                            {finding.subject.name}
                        </Link>
                    ) : (
                        finding.subject.name
                    )}
                </Meta>
                <Meta label="Last detected by">
                    {scanHref ? (
                        <Link href={scanHref} className="inline-flex items-center gap-1.5 font-mono hover:underline">
                            <ListChecks className="size-3.5 text-muted-foreground" />
                            Scan {shortId(finding.scan?.id)}
                        </Link>
                    ) : (
                        '—'
                    )}
                </Meta>
                <Meta label="First seen">
                    <RelativeTime value={finding.created_at} />
                </Meta>
                <Meta label="Last updated">
                    <RelativeTime value={finding.updated_at} />
                </Meta>
                {finding.cve && (
                    <Meta label="CVE / advisory">
                        <span className="inline-flex items-center gap-1">
                            {cveHref ? (
                                <a href={cveHref} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 font-mono hover:underline">
                                    {finding.cve}
                                    <ExternalLink className="size-3" />
                                </a>
                            ) : (
                                <span className="font-mono">{finding.cve}</span>
                            )}
                            <CopyButton value={finding.cve} label="Copy CVE" />
                        </span>
                    </Meta>
                )}
                {finding.reachability && (
                    <Meta label="Reachability" hint="Is the vulnerable code or package actually used by the application?">
                        <ReachabilityBadge value={finding.reachability} />
                    </Meta>
                )}
                {finding.confidence !== null && <Meta label="Confidence">{finding.confidence}%</Meta>}
                {finding.subject.kind === 'repository' && <Meta label="Noise filter">{finding.noise_filtered ? <Badge variant="medium">Likely noise</Badge> : <Badge variant="success">Kept as signal</Badge>}</Meta>}
            </dl>

            <div className="grid gap-2">
                <div className="flex items-center justify-between">
                    <p className="text-sm font-medium">Evidence</p>
                    {finding.evidence && <CopyButton value={finding.evidence} label="Copy evidence" message="Evidence copied" showLabel />}
                </div>
                {finding.evidence ? (
                    <pre className="max-h-80 overflow-auto rounded-lg border bg-muted/40 p-4 font-mono text-xs leading-relaxed whitespace-pre-wrap">{finding.evidence}</pre>
                ) : (
                    <p className="text-sm text-muted-foreground">No evidence captured.</p>
                )}
                {finding.curl_command && (
                    <div className="grid gap-1.5">
                        <p className="text-xs text-muted-foreground">Reproduce</p>
                        <CopyField value={finding.curl_command} label="command" />
                    </div>
                )}
            </div>

            <Separator />

            <div className="grid gap-3">
                <p className="text-sm font-medium">Share</p>
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" onClick={async () => (await copyText(finding.markdown)) && toast.success('Markdown copied')}>
                        <ClipboardCopy /> Copy Markdown
                    </Button>
                    <Button size="sm" variant="outline" onClick={async () => (await copyText(finding.prompt)) && toast.success('AI prompt copied')}>
                        <Bot /> Copy AI prompt
                    </Button>
                    {finding.published ? (
                        <Button size="sm" variant="outline" onClick={unshare}>
                            <Link2Off /> Remove public link
                        </Button>
                    ) : (
                        <Button size="sm" variant="outline" onClick={share}>
                            <Link2 /> Create public link
                        </Button>
                    )}
                </div>
                {finding.public_url && (
                    <div className="grid gap-1.5">
                        <CopyField value={finding.public_url} label="public link" />
                        <p className="text-xs text-muted-foreground">Anyone with this address can read the finding, without signing in.</p>
                    </div>
                )}
            </div>
            {dialog}
        </div>
    );
}

function Meta({ label, children, hint }: { label: string; children: React.ReactNode; hint?: string }) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs text-muted-foreground" title={hint}>
                {label}
            </dt>
            <dd className="min-w-0 truncate">{children}</dd>
        </div>
    );
}
