import { router } from '@inertiajs/react';
import { ArrowDownToLine, CircleAlert, ExternalLink, Info, LoaderCircle, RefreshCw, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';

import { ConfirmAction } from '@/components/confirm-action';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { timeAgo } from '@/lib/format';
import { http } from '@/lib/http';

type Props = {
    enabled: boolean;
    managed: boolean;
    schedulerRunning: boolean;
    busy: boolean;
    running: boolean;
    version: string;
    installed: string;
    installedUrl: string;
    newest: string | null;
    newestUrl: string | null;
    available: string | null;
    waiting: string | null;
    channel: 'stable' | 'beta';
    automatic: boolean;
    time: string;
    checkedAt: string | null;
    last: { status: string; message: string | null; finishedAt: string | null; automatic: boolean; log: string[] } | null;
    message: string | null;
};

export default function Updates(props: Props) {
    const { managed, busy, channel, automatic, available } = props;
    const [confirm, setConfirm] = useState<'update' | 'force' | null>(null);
    const [switching, setSwitching] = useState(false);
    const [status, setStatus] = useState(props.message);

    // While an update runs the app goes into maintenance (503): keep asking, reload when it is back and done.
    useEffect(() => {
        if (!busy) {
            return;
        }

        const timer = window.setInterval(() => {
            http.get<{ busy: boolean; message: string | null }>('/updates/status')
                .then((data) => {
                    setSwitching(false);
                    setStatus(data.message);

                    if (!data.busy) {
                        window.location.reload();
                    }
                })
                .catch(() => setSwitching(true));
        }, 3000);

        return () => window.clearInterval(timer);
    }, [busy]);

    return (
        <AppLayout title="Updates" breadcrumbs={[{ title: 'Settings' }, { title: 'Updates' }]}>
            <PageHeader
                title="Updates"
                description="The release Hackly runs, the builds it follows and its nightly update."
                actions={
                    <>
                        <Button variant="outline" disabled={!managed} onClick={() => router.post('/updates/check', {}, { preserveScroll: true })}>
                            <RefreshCw /> Check now
                        </Button>
                        <Button variant="outline" disabled={!managed || busy} onClick={() => setConfirm('force')}>
                            <TriangleAlert /> Force update
                        </Button>
                        {available && (
                            <Button disabled={!managed || busy} onClick={() => setConfirm('update')}>
                                <ArrowDownToLine /> Update to {available}
                            </Button>
                        )}
                    </>
                }
            />

            {!managed ? (
                <Alert>
                    <Info />
                    <AlertTitle>Updates are managed elsewhere</AlertTitle>
                    <AlertDescription>
                        {props.enabled ? (
                            <p>
                                Hackly updates itself when it is a git checkout, or a release of a deploy (<code className="font-mono">releases/</code>, <code className="font-mono">current</code>, <code className="font-mono">shared/</code>, as Cipi and Deployer make them). This installation is neither: update it the way it was installed.
                            </p>
                        ) : (
                            <p>
                                Updates are off on this installation (a local environment, or <code className="font-mono">APP_UPDATES=false</code>): update it with git.
                            </p>
                        )}
                    </AlertDescription>
                </Alert>
            ) : (
                !props.schedulerRunning && (
                    <Alert variant="warning">
                        <CircleAlert />
                        <AlertTitle>The scheduler has not run in the last few minutes</AlertTitle>
                        <AlertDescription>
                            <p>
                                Updates asked for here, and the nightly one, start from it: add <code className="font-mono text-foreground">* * * * * php artisan schedule:run</code> to the crontab of the user that runs Hackly.
                            </p>
                        </AlertDescription>
                    </Alert>
                )
            )}

            {busy && (
                <Alert variant="info">
                    <LoaderCircle className="animate-spin" />
                    <AlertTitle>{switching ? 'Hackly is switching to the new build…' : props.running ? (status ?? 'The update is running…') : 'The update starts within a minute…'}</AlertTitle>
                    <AlertDescription>This page reloads itself when it is done.</AlertDescription>
                </Alert>
            )}

            <div className="grid gap-4 md:grid-cols-3">
                <Card className="gap-3">
                    <CardHeader>
                        <CardDescription>Installed</CardDescription>
                        <CardTitle className="font-mono text-2xl">{props.version}</CardTitle>
                    </CardHeader>
                    <CardContent className="text-sm text-muted-foreground">
                        Build{' '}
                        <a href={props.installedUrl} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 font-mono text-foreground hover:underline">
                            {props.installed} <ExternalLink className="size-3" />
                        </a>
                    </CardContent>
                </Card>
                <Card className="gap-3">
                    <CardHeader>
                        <CardDescription>{channel === 'beta' ? 'Newest on main' : 'Newest release'}</CardDescription>
                        <CardTitle className="flex items-center gap-2 font-mono text-2xl">
                            {props.newest && props.newestUrl ? (
                                <a href={props.newestUrl} target="_blank" rel="noopener noreferrer" className="hover:underline">
                                    {props.newest}
                                </a>
                            ) : (
                                '—'
                            )}
                            {available ? <Badge variant="medium">update available</Badge> : props.checkedAt && !props.waiting ? <Badge variant="success">up to date</Badge> : null}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-1 text-sm text-muted-foreground">
                        <span>{props.checkedAt ? `Checked ${timeAgo(props.checkedAt)}` : 'Not checked yet'}</span>
                        {props.waiting && <span className="text-medium">{props.waiting}</span>}
                    </CardContent>
                </Card>
                <Card className="gap-3">
                    <CardHeader>
                        <CardDescription>Automatic updates</CardDescription>
                        <CardTitle className="text-xl">{automatic ? `Every night at ${props.time}` : 'Off'}</CardTitle>
                        <CardAction>
                            <Switch checked={automatic} disabled={!managed} onCheckedChange={(value) => router.put('/updates/automatic', { enabled: value }, { preserveScroll: true })} />
                        </CardAction>
                    </CardHeader>
                    <CardContent className="text-sm text-muted-foreground">The nightly run installs the newest build of the channel when there is one.</CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Channel</CardTitle>
                    <CardDescription>
                        {channel === 'beta'
                            ? 'Beta: Hackly follows the main branch and installs every new commit on it, before it becomes a release.'
                            : 'Stable: Hackly installs the release tags (MAJOR.MINOR.PATCH) and nothing in between.'}
                    </CardDescription>
                    <CardAction>
                        <Tabs value={channel} onValueChange={(value) => router.put('/updates/channel', { channel: value }, { preserveScroll: true })}>
                            <TabsList>
                                <TabsTrigger value="stable" disabled={!managed || busy}>
                                    Stable
                                </TabsTrigger>
                                <TabsTrigger value="beta" disabled={!managed || busy}>
                                    Beta
                                </TabsTrigger>
                            </TabsList>
                        </Tabs>
                    </CardAction>
                </CardHeader>
                <CardContent className="text-sm text-muted-foreground">Neither channel goes backwards: back on stable after beta, Hackly keeps its main build until a release contains it.</CardContent>
            </Card>

            {props.last && (
                <Card>
                    <CardHeader>
                        <CardTitle>Last update</CardTitle>
                        <CardDescription>
                            {props.last.automatic ? 'Nightly run · ' : ''}
                            {props.last.finishedAt ? timeAgo(props.last.finishedAt) : ''}
                        </CardDescription>
                        <CardAction>
                            <Badge variant={props.last.status === 'failed' ? 'high' : props.last.status === 'ok' || props.last.status === 'up-to-date' ? 'success' : 'muted'}>
                                {props.last.status === 'ok' ? 'updated' : props.last.status === 'up-to-date' ? 'up to date' : props.last.status}
                            </Badge>
                        </CardAction>
                    </CardHeader>
                    <CardContent className="grid gap-3 text-sm">
                        {props.last.message && <p>{props.last.message}</p>}
                        {props.last.log.length > 0 && (
                            <Collapsible defaultOpen={props.last.status === 'failed'}>
                                <CollapsibleTrigger asChild>
                                    <Button variant="link" className="h-auto px-0">
                                        Show the log
                                    </Button>
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <pre className="mt-2 max-h-80 overflow-auto rounded-lg border bg-muted/40 p-4 font-mono text-xs whitespace-pre-wrap">{props.last.log.join('\n')}</pre>
                                </CollapsibleContent>
                            </Collapsible>
                        )}
                        {props.last.status === 'failed' && <p className="text-muted-foreground">The previous build and its database are back in place. The full log is in storage/app/updates/update.log.</p>}
                    </CardContent>
                </Card>
            )}

            <p className="text-sm text-muted-foreground">
                Each update backs up the database, installs the new build (in place for a git checkout, next to the running release for a deploy), installs its dependencies, migrates and checks that Hackly boots. If a step fails, the previous build and the database come back.
            </p>

            <ConfirmAction
                open={confirm === 'update'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title={`Update Hackly to ${available} now?`}
                description="It backs up the database, installs and migrates the new build, and puts everything back if a step fails. Hackly is in maintenance for a moment."
                confirm="Update"
                href="/updates/apply"
            />
            <ConfirmAction
                open={confirm === 'force'}
                onOpenChange={(open) => !open && setConfirm(null)}
                title="Force an update now?"
                description="Hackly installs the newest build of its channel even when it is the one already installed, with the same backup and rollback as every update. It never goes back to an older build."
                confirm="Force update"
                href="/updates/apply"
                data={{ force: true }}
            />
        </AppLayout>
    );
}
