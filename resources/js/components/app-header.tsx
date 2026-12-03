import { Link } from '@inertiajs/react';
import { Moon, Search, Sun } from 'lucide-react';
import { Fragment, useEffect, useState } from 'react';

import { CommandPalette } from '@/components/command-palette';
import { NotificationsMenu } from '@/components/notifications-menu';
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { Kbd } from '@/components/ui/kbd';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useAppearance } from '@/hooks/use-appearance';

export type Crumb = { title: string; href?: string };

export function AppHeader({ breadcrumbs = [] }: { breadcrumbs?: Crumb[] }) {
    const [searchOpen, setSearchOpen] = useState(false);
    const { resolved, update } = useAppearance();
    const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setSearchOpen((open) => !open);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    return (
        <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-2 border-b bg-background/85 px-4 backdrop-blur supports-[backdrop-filter]:bg-background/70 md:rounded-t-xl">
            <SidebarTrigger className="-ml-1" />
            <Separator orientation="vertical" className="mr-1 data-[orientation=vertical]:h-4" />
            <Breadcrumb className="min-w-0 flex-1">
                <BreadcrumbList className="flex-nowrap">
                    {breadcrumbs.map((crumb, index) => {
                        const last = index === breadcrumbs.length - 1;

                        return (
                            <Fragment key={`${crumb.title}-${index}`}>
                                <BreadcrumbItem className={last ? 'min-w-0' : 'hidden md:inline-flex'}>
                                    {last || !crumb.href ? (
                                        <BreadcrumbPage className="truncate">{crumb.title}</BreadcrumbPage>
                                    ) : (
                                        <BreadcrumbLink asChild>
                                            <Link href={crumb.href}>{crumb.title}</Link>
                                        </BreadcrumbLink>
                                    )}
                                </BreadcrumbItem>
                                {!last && <BreadcrumbSeparator className="hidden md:block" />}
                            </Fragment>
                        );
                    })}
                </BreadcrumbList>
            </Breadcrumb>
            <div className="ml-auto flex items-center gap-1">
                <Button
                    variant="outline"
                    size="sm"
                    className="hidden w-56 justify-start gap-2 font-normal text-muted-foreground shadow-none sm:flex"
                    onClick={() => setSearchOpen(true)}
                >
                    <Search className="size-4" />
                    <span className="flex-1 text-left">Search…</span>
                    <Kbd>{isMac ? '⌘' : 'Ctrl'} K</Kbd>
                </Button>
                <Button variant="ghost" size="icon-sm" className="sm:hidden" onClick={() => setSearchOpen(true)} aria-label="Search">
                    <Search />
                </Button>
                <NotificationsMenu />
                <Tooltip>
                    <TooltipTrigger asChild>
                        <Button variant="ghost" size="icon-sm" onClick={() => update(resolved === 'dark' ? 'light' : 'dark')} aria-label="Toggle theme">
                            {resolved === 'dark' ? <Sun /> : <Moon />}
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>{resolved === 'dark' ? 'Light mode' : 'Dark mode'}</TooltipContent>
                </Tooltip>
            </div>
            <CommandPalette open={searchOpen} onOpenChange={setSearchOpen} />
        </header>
    );
}
