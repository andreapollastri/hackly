import { router, usePage } from '@inertiajs/react';
import { Bot, KeyRound, LoaderCircle, ShieldCheck, Trash2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';

import { CopyButton, CopyField } from '@/components/copy-button';
import { RelativeTime } from '@/components/time';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import type { Mcp } from '@/types';

const TOOLS: [string, string][] = [
    ['security-posture', 'Findings by status and severity, where they come from, the last scan'],
    ['list-findings', 'The findings, the most severe first, filtered'],
    ['get-finding', 'One finding: where it is, the evidence, what was done to it'],
    ['finding-history', 'What was fixed, accepted or dismissed, and the scans that ran'],
    ['prepare-fix', 'The brief to fix a finding in the repository'],
    ['update-finding-status', 'Fixed, acknowledged, false positive or open, with a note'],
    ['list-scans · start-scan', 'The scans, and a new one after a fix'],
];

function Code({ code, title }: { code: string; title: string }) {
    return (
        <div className="overflow-hidden rounded-lg border bg-zinc-950 text-zinc-100 dark:bg-zinc-900">
            <div className="flex items-center justify-between gap-2 border-b border-white/10 px-3 py-1">
                <span className="font-mono text-[11px] text-zinc-400">{title}</span>
                <CopyButton value={code} className="text-zinc-300 hover:bg-white/10 hover:text-white" />
            </div>
            <pre className="overflow-x-auto px-4 py-3 font-mono text-[12.5px] leading-relaxed">
                <code>{code}</code>
            </pre>
        </div>
    );
}

function Step({ n, title, description, children }: { n: number; title: string; description: ReactNode; children: ReactNode }) {
    return (
        <li className="relative grid grid-cols-[2rem_1fr] gap-x-4">
            <span className="z-10 flex size-8 items-center justify-center rounded-full border bg-background text-sm font-semibold tabular-nums">{n}</span>
            <div className="min-w-0 pb-8">
                <h3 className="pt-1 text-sm font-semibold">{title}</h3>
                <p className="mt-0.5 mb-3 text-sm text-muted-foreground">{description}</p>
                {children}
            </div>
        </li>
    );
}

/**
 * The MCP tab of a repository or a target: the endpoint bound to it, a token limited to it, and
 * the snippet for the AI client.
 */
export function McpPanel({ mcp }: { mcp: Mcp }) {
    const page = usePage();
    const issued = ((page.flash ?? {}) as { token?: { name: string; value: string } }).token ?? null;
    const [creating, setCreating] = useState(false);
    const token = issued?.value ?? 'YOUR_TOKEN';
    const isRepository = mcp.kind === 'repository';
    const linked = mcp.linked.length > 0 ? mcp.linked.join(', ') : null;

    const createToken = () =>
        router.post(
            '/profile/tokens',
            { name: `MCP · ${mcp.name}`, ability: 'mcp', subject_kind: mcp.kind, subject_id: mcp.id },
            { preserveScroll: true, preserveState: true, onStart: () => setCreating(true), onFinish: () => setCreating(false) },
        );

    const claude = `claude mcp add --transport http hackly ${mcp.endpoint} \\\n  --header "Authorization: Bearer ${token}"`;
    const cursor = JSON.stringify({ mcpServers: { hackly: { url: mcp.endpoint, headers: { Authorization: `Bearer ${token}` } } } }, null, 2);
    const vscode = JSON.stringify({ servers: { hackly: { type: 'http', url: mcp.endpoint, headers: { Authorization: `Bearer ${token}` } } } }, null, 2);

    return (
        <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <Card className="xl:col-span-2">
                <CardHeader>
                    <CardTitle>Fix findings from your AI client</CardTitle>
                    <CardDescription>
                        Claude Code, Cursor or VS Code read the findings of {mcp.name}
                        {linked ? ` and of ${linked}, linked to it` : ''}, open the files they point to, fix them in the repository and report back. On your server, with a token that
                        opens nothing else.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <ol className="relative before:absolute before:top-4 before:bottom-8 before:left-4 before:w-px before:bg-border">
                        <Step
                            n={1}
                            title={`Make a token for this ${mcp.kind}`}
                            description="It is yours, it opens the MCP server for this application and nothing of the REST API, and what is done with it goes into the audit log under your name."
                        >
                            {issued ? (
                                <div className="grid gap-3 rounded-lg border border-success/30 bg-success-soft p-4">
                                    <p className="text-sm">
                                        <strong>{issued.name}</strong> is ready. Copy it now: it will not be shown again. It is already in the snippets below.
                                    </p>
                                    <CopyField value={issued.value} label="token" />
                                </div>
                            ) : (
                                <Button type="button" onClick={createToken} disabled={creating}>
                                    {creating ? <LoaderCircle className="animate-spin" /> : <KeyRound />}
                                    Create a token
                                </Button>
                            )}
                        </Step>

                        <Step
                            n={2}
                            title="Add the server to your AI client"
                            description={
                                isRepository
                                    ? 'In your checkout of this repository: the files the findings name are then files the client can open.'
                                    : 'In the repository of the application behind this target, if you have it: that is where most fixes go.'
                            }
                        >
                            <Tabs defaultValue="claude">
                                <TabsList>
                                    <TabsTrigger value="claude">Claude Code</TabsTrigger>
                                    <TabsTrigger value="cursor">Cursor</TabsTrigger>
                                    <TabsTrigger value="vscode">VS Code</TabsTrigger>
                                </TabsList>
                                <TabsContent value="claude">
                                    <Code code={claude} title="Terminal" />
                                </TabsContent>
                                <TabsContent value="cursor">
                                    <Code code={cursor} title=".cursor/mcp.json" />
                                </TabsContent>
                                <TabsContent value="vscode">
                                    <Code code={vscode} title=".vscode/mcp.json" />
                                </TabsContent>
                            </Tabs>
                            <p className="mt-3 text-xs text-muted-foreground">Any client that speaks MCP over HTTP works the same way. Keep the token out of the repository.</p>
                        </Step>

                        <Step n={3} title="Ask" description="In plain words: the client picks the tools.">
                            <ul className="grid gap-1.5">
                                {['What are the open high findings here?', 'Fix the most severe finding that is reachable from the code.', 'Triage the unresolved findings and tell me what to fix first.', 'What did we fix or dismiss this month, and why?'].map((line) => (
                                    <li key={line} className="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-sm">
                                        <Bot className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                        {line}
                                    </li>
                                ))}
                            </ul>
                        </Step>
                    </ol>
                </CardContent>
            </Card>

            <div className="grid content-start gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Endpoints</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 text-xs">
                        <div className="grid gap-1.5">
                            <p className="text-muted-foreground">This {mcp.kind} and what is linked to it</p>
                            <CopyField value={mcp.endpoint} label="address" />
                        </div>
                        <div className="grid gap-1.5">
                            <p className="text-muted-foreground">The whole workspace</p>
                            <CopyField value={mcp.workspace_endpoint} label="address" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Tools</CardTitle>
                        <CardDescription>Two prompts come with them: fix-finding and triage.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ul className="grid gap-2.5">
                            {TOOLS.map(([tool, what]) => (
                                <li key={tool} className="text-xs">
                                    <span className="font-mono font-medium">{tool}</span>
                                    <p className="text-muted-foreground">{what}</p>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                <div className="flex gap-3 rounded-lg border bg-muted/40 p-4 text-sm">
                    <ShieldCheck className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                    <div className="grid gap-1 text-muted-foreground">
                        <p className="font-medium text-foreground">What a token for this {mcp.kind} can do</p>
                        <p>Read its findings and scans, and change the status of a finding with a note. Secrets found by the scanners are already redacted, and tokens for GitHub never leave.</p>
                        <p>{mcp.scans ? 'Starting a scan takes a token that can write to the API.' : 'Scans are not started from AI clients on this installation.'}</p>
                    </div>
                </div>

                {mcp.tokens.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Your tokens for this {mcp.kind}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y rounded-lg border">
                                {mcp.tokens.map((item) => (
                                    <li key={item.id} className="flex items-center gap-3 px-3 py-2.5">
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-medium">{item.name}</p>
                                            <p className="text-xs text-muted-foreground">{item.last_used_at ? <>Used <RelativeTime value={item.last_used_at} /></> : 'Never used'}</p>
                                        </div>
                                        <Button variant="ghost" size="icon-sm" aria-label={`Revoke ${item.name}`} onClick={() => router.delete(`/profile/tokens/${item.id}`, { preserveScroll: true })}>
                                            <Trash2 />
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}
