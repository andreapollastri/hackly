import { Link, usePage } from '@inertiajs/react';
import {
    BookOpenText,
    Bug,
    ChevronsUpDown,
    ClipboardCheck,
    Crosshair,
    Fingerprint,
    FolderGit2,
    Globe,
    KeyRound,
    LayoutDashboard,
    LifeBuoy,
    ListChecks,
    LogOut,
    Monitor,
    Moon,
    RefreshCw,
    ScrollText,
    Sun,
    UserRound,
    Users,
    Wrench,
} from 'lucide-react';
import type { ComponentType } from 'react';

import { AppLogo } from '@/components/app-logo';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
    useSidebar,
} from '@/components/ui/sidebar';
import { useAppearance, type Appearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

type NavItem = {
    title: string;
    href: string;
    icon: ComponentType<{ className?: string }>;
    match?: string[];
    badge?: { value: number; tone: 'high' | 'medium' | 'low' | 'muted'; label: string };
};

export function isActive(url: string, item: Pick<NavItem, 'href' | 'match'>): boolean {
    const path = url.split('?')[0];
    const prefixes = [item.href, ...(item.match ?? [])];

    return prefixes.some((prefix) => (prefix === '/' ? path === '/' : path === prefix || path.startsWith(`${prefix}/`)));
}

export function AppSidebar() {
    const { url, props } = usePage<SharedProps>();
    const nav = props.nav;

    const groups: { label?: string; items: NavItem[] }[] = [
        {
            items: [{ title: 'Overview', href: '/', icon: LayoutDashboard }],
        },
        {
            label: 'Attack surface',
            items: [
                {
                    title: 'Targets',
                    href: '/targets',
                    icon: Globe,
                    badge: nav?.unverified_targets ? { value: nav.unverified_targets, tone: 'medium', label: 'waiting for DNS verification' } : undefined,
                },
                { title: 'Repositories', href: '/repositories', icon: FolderGit2 },
                { title: 'Penetration tests', href: '/penetration-tests', icon: Crosshair },
            ],
        },
        {
            label: 'Security',
            items: [
                {
                    title: 'Scans',
                    href: '/scans',
                    icon: ListChecks,
                    match: ['/repo-scans'],
                    badge: nav?.running_scans ? { value: nav.running_scans, tone: 'low', label: 'running' } : undefined,
                },
                {
                    title: 'Findings',
                    href: '/findings',
                    icon: Bug,
                    badge: nav?.open_high ? { value: nav.open_high, tone: 'high', label: 'open high-severity' } : undefined,
                },
                { title: 'Compliance', href: '/compliance', icon: ClipboardCheck },
            ],
        },
        {
            label: 'Settings',
            items: [
                { title: 'GitHub tokens', href: '/github-tokens', icon: KeyRound },
                { title: 'Users', href: '/users', icon: Users },
                { title: 'Single sign-on', href: '/settings/sso', icon: Fingerprint },
                { title: 'Audit log', href: '/audit-log', icon: ScrollText },
                {
                    title: 'Scanner health',
                    href: '/scanner-health',
                    icon: Wrench,
                    badge: nav?.missing_scanners ? { value: nav.missing_scanners, tone: 'medium', label: 'scanner binaries missing' } : undefined,
                },
                { title: 'Updates', href: '/updates', icon: RefreshCw },
            ],
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/" prefetch>
                                <AppLogo version={props.app.version} />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                {groups.map((group, index) => (
                    <SidebarGroup key={group.label ?? index} className="py-1">
                        {group.label && <SidebarGroupLabel>{group.label}</SidebarGroupLabel>}
                        <SidebarMenu>
                            {group.items.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton asChild isActive={isActive(url, item)} tooltip={item.title}>
                                        <Link href={item.href} prefetch>
                                            <item.icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                    {item.badge && (
                                        <SidebarMenuBadge
                                            title={`${item.badge.value} ${item.badge.label}`}
                                            className={cn(
                                                'rounded-full px-1.5 text-[11px]',
                                                item.badge.tone === 'high' && 'bg-high-soft text-high',
                                                item.badge.tone === 'medium' && 'bg-medium-soft text-medium',
                                                item.badge.tone === 'low' && 'bg-low-soft text-low',
                                                item.badge.tone === 'muted' && 'bg-muted text-muted-foreground',
                                            )}
                                        >
                                            {item.badge.value}
                                        </SidebarMenuBadge>
                                    )}
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>
            <SidebarFooter>
                <UserMenu />
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    );
}

function UserMenu() {
    const { props } = usePage<SharedProps>();
    const { isMobile } = useSidebar();
    const { appearance, update } = useAppearance();
    const user = props.auth.user;

    if (!user) {
        return null;
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton size="lg" className="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground">
                            <Avatar className="size-8 rounded-lg">
                                <AvatarFallback className="rounded-lg bg-brand-soft text-brand">{user.initials}</AvatarFallback>
                            </Avatar>
                            <div className="grid flex-1 text-left text-sm leading-tight">
                                <span className="truncate font-medium">{user.name}</span>
                                <span className="truncate text-xs text-muted-foreground">{user.email}</span>
                            </div>
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg" side={isMobile ? 'bottom' : 'right'} align="end" sideOffset={4}>
                        <DropdownMenuLabel className="p-0 font-normal">
                            <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <Avatar className="size-8 rounded-lg">
                                    <AvatarFallback className="rounded-lg bg-brand-soft text-brand">{user.initials}</AvatarFallback>
                                </Avatar>
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-medium">{user.name}</span>
                                    <span className="truncate text-xs text-muted-foreground">{user.two_factor ? 'Two-factor on' : 'Two-factor off'}</span>
                                </div>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href="/profile">
                                <UserRound />
                                Profile &amp; security
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <a href="https://hackly.web.ap.it/docs/" target="_blank" rel="noopener">
                                <LifeBuoy />
                                Documentation
                            </a>
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <a href="/api/docs" target="_blank" rel="noopener">
                                <BookOpenText />
                                API reference
                            </a>
                        </DropdownMenuItem>
                        <DropdownMenuSub>
                            <DropdownMenuSubTrigger className="gap-2 [&_svg:not([class*='text-'])]:text-muted-foreground">
                                {appearance === 'dark' ? <Moon className="size-4" /> : appearance === 'light' ? <Sun className="size-4" /> : <Monitor className="size-4" />}
                                Theme
                            </DropdownMenuSubTrigger>
                            <DropdownMenuSubContent>
                                <DropdownMenuRadioGroup value={appearance} onValueChange={(value) => update(value as Appearance)}>
                                    <DropdownMenuRadioItem value="light">Light</DropdownMenuRadioItem>
                                    <DropdownMenuRadioItem value="dark">Dark</DropdownMenuRadioItem>
                                    <DropdownMenuRadioItem value="system">System</DropdownMenuRadioItem>
                                </DropdownMenuRadioGroup>
                            </DropdownMenuSubContent>
                        </DropdownMenuSub>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href="/logout" method="post" as="button" className="w-full">
                                <LogOut />
                                Sign out
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
