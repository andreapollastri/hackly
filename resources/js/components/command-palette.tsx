import { router } from '@inertiajs/react';
import {
    Bug,
    ClipboardCheck,
    Crosshair,
    FolderGit2,
    Globe,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    Loader2,
    Plus,
    RefreshCw,
    UserRound,
    Users,
    Wrench,
} from 'lucide-react';
import { useEffect, useRef, useState, type ComponentType } from 'react';

import { SeverityDot } from '@/components/severity';
import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator, CommandShortcut } from '@/components/ui/command';
import { http } from '@/lib/http';
import type { Severity } from '@/types';

type Result = { id: string; title: string; meta: string; href: string; severity?: Severity };
type Results = { targets: Result[]; repositories: Result[]; findings: Result[]; pentests: Result[] };

const EMPTY: Results = { targets: [], repositories: [], findings: [], pentests: [] };

const pages: { title: string; href: string; icon: ComponentType<{ className?: string }>; keywords?: string }[] = [
    { title: 'Overview', href: '/', icon: LayoutDashboard, keywords: 'dashboard home posture' },
    { title: 'Targets', href: '/targets', icon: Globe, keywords: 'domains dast' },
    { title: 'Repositories', href: '/repositories', icon: FolderGit2, keywords: 'github sast sca code' },
    { title: 'Penetration tests', href: '/penetration-tests', icon: Crosshair, keywords: 'pentest engagement' },
    { title: 'Scans', href: '/scans', icon: ListChecks, keywords: 'runs jobs' },
    { title: 'Findings', href: '/findings', icon: Bug, keywords: 'issues vulnerabilities triage' },
    { title: 'Compliance', href: '/compliance', icon: ClipboardCheck, keywords: 'dora soc2 nis2 iso pci gdpr report' },
    { title: 'GitHub tokens', href: '/github-tokens', icon: KeyRound, keywords: 'credentials pat' },
    { title: 'Users', href: '/users', icon: Users, keywords: 'team people' },
    { title: 'Scanner health', href: '/scanner-health', icon: Wrench, keywords: 'binaries nmap nuclei zap queue' },
    { title: 'Updates', href: '/updates', icon: RefreshCw, keywords: 'version release upgrade' },
    { title: 'Profile & security', href: '/profile', icon: UserRound, keywords: 'password two-factor 2fa api tokens' },
];

const actions = [
    { title: 'Add a target', href: '/targets?new=1', icon: Plus, keywords: 'new domain' },
    { title: 'Add a repository', href: '/repositories?new=1', icon: Plus, keywords: 'new github' },
    { title: 'New penetration test', href: '/penetration-tests/create', icon: Plus, keywords: 'pentest' },
];

export function CommandPalette({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<Results>(EMPTY);
    const [loading, setLoading] = useState(false);
    const seq = useRef(0);

    useEffect(() => {
        if (!open) {
            setQuery('');
            setResults(EMPTY);
        }
    }, [open]);

    useEffect(() => {
        const term = query.trim();

        if (term.length < 2) {
            setResults(EMPTY);
            setLoading(false);

            return;
        }

        const id = ++seq.current;
        setLoading(true);
        const timer = window.setTimeout(() => {
            http.get<Results>(`/search?q=${encodeURIComponent(term)}`)
                .then((data) => id === seq.current && setResults(data))
                .catch(() => id === seq.current && setResults(EMPTY))
                .finally(() => id === seq.current && setLoading(false));
        }, 180);

        return () => window.clearTimeout(timer);
    }, [query]);

    const go = (href: string) => {
        onOpenChange(false);
        router.visit(href);
    };

    const groups: { heading: string; items: Result[]; icon: ComponentType<{ className?: string }> }[] = [
        { heading: 'Targets', items: results.targets, icon: Globe },
        { heading: 'Repositories', items: results.repositories, icon: FolderGit2 },
        { heading: 'Findings', items: results.findings, icon: Bug },
        { heading: 'Penetration tests', items: results.pentests, icon: Crosshair },
    ];

    return (
        <CommandDialog
            open={open}
            onOpenChange={onOpenChange}
            title="Search Hackly"
            description="Jump to a page, or find a target, a repository or a finding."
            commandProps={{ shouldFilter: false }}
        >
            <CommandInput placeholder="Search targets, repositories, findings…" value={query} onValueChange={setQuery} />
            <CommandList>
                {loading && (
                    <div className="flex items-center gap-2 px-4 py-3 text-sm text-muted-foreground">
                        <Loader2 className="size-4 animate-spin" /> Searching…
                    </div>
                )}
                {query.trim().length >= 2 && !loading && groups.every((g) => g.items.length === 0) && <CommandEmpty>No results for “{query}”.</CommandEmpty>}
                {groups
                    .filter((group) => group.items.length > 0)
                    .map((group) => (
                        <CommandGroup key={group.heading} heading={group.heading}>
                            {group.items.map((item) => (
                                <CommandItem key={item.id} value={`${group.heading}-${item.id}`} onSelect={() => go(item.href)}>
                                    {item.severity ? <SeverityDot severity={item.severity} /> : <group.icon />}
                                    <span className="truncate">{item.title}</span>
                                    <span className="ml-auto max-w-[40%] truncate text-xs text-muted-foreground">{item.meta}</span>
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    ))}
                {query.trim().length < 2 && (
                    <>
                        <CommandGroup heading="Go to">
                            {pages.map((page) => (
                                <CommandItem key={page.href} value={`${page.title} ${page.keywords ?? ''}`} onSelect={() => go(page.href)}>
                                    <page.icon />
                                    {page.title}
                                </CommandItem>
                            ))}
                        </CommandGroup>
                        <CommandSeparator />
                        <CommandGroup heading="Actions">
                            {actions.map((action) => (
                                <CommandItem key={action.href} value={`${action.title} ${action.keywords}`} onSelect={() => go(action.href)}>
                                    <action.icon />
                                    {action.title}
                                    <CommandShortcut>↵</CommandShortcut>
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </>
                )}
            </CommandList>
        </CommandDialog>
    );
}
