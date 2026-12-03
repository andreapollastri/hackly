import { router, usePage } from '@inertiajs/react';
import { Bell, CheckCheck, Inbox, Trash2 } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { timeAgo } from '@/lib/format';
import { http } from '@/lib/http';
import { cn } from '@/lib/utils';
import type { AppNotification, SharedProps } from '@/types';

export function NotificationsMenu() {
    const { props } = usePage<SharedProps>();
    const [open, setOpen] = useState(false);
    const [items, setItems] = useState<AppNotification[] | null>(null);
    const [unread, setUnread] = useState(props.nav?.unread_notifications ?? 0);

    useEffect(() => setUnread(props.nav?.unread_notifications ?? 0), [props.nav?.unread_notifications]);

    const load = useCallback(() => {
        http.get<{ unread: number; data: AppNotification[] }>('/notifications')
            .then((data) => {
                setItems(data.data);
                setUnread(data.unread);
            })
            .catch(() => setItems([]));
    }, []);

    useEffect(() => {
        if (open) {
            load();
        }
    }, [open, load]);

    // Scans finish in the background: look for new notifications now and then.
    useEffect(() => {
        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                http.get<{ unread: number; data: AppNotification[] }>('/notifications')
                    .then((data) => setUnread(data.unread))
                    .catch(() => undefined);
            }
        }, 60_000);

        return () => window.clearInterval(timer);
    }, []);

    const markAll = () => {
        http.post<{ unread: number }>('/notifications/read').then(() => {
            setUnread(0);
            setItems((current) => current?.map((n) => ({ ...n, read: true })) ?? current);
        });
    };

    const clear = () => {
        http.delete<{ unread: number }>('/notifications').then(() => {
            setUnread(0);
            setItems([]);
        });
    };

    const openItem = (item: AppNotification) => {
        if (!item.read) {
            void http.post(`/notifications/${item.id}/read`).then(() => setUnread((n) => Math.max(0, n - 1)));
        }

        setOpen(false);

        if (item.url) {
            const url = new URL(item.url, window.location.origin);
            router.visit(url.origin === window.location.origin ? url.pathname + url.search : item.url);
        }
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <Tooltip>
                <TooltipTrigger asChild>
                    <PopoverTrigger asChild>
                        <Button variant="ghost" size="icon-sm" className="relative" aria-label="Notifications">
                            <Bell />
                            {unread > 0 && (
                                <span className="absolute top-1 right-1 flex size-4 items-center justify-center rounded-full bg-high text-[10px] font-semibold text-white tabular-nums">
                                    {unread > 9 ? '9+' : unread}
                                </span>
                            )}
                        </Button>
                    </PopoverTrigger>
                </TooltipTrigger>
                <TooltipContent>Notifications</TooltipContent>
            </Tooltip>
            <PopoverContent align="end" className="w-96 p-0">
                <div className="flex items-center justify-between border-b px-4 py-2.5">
                    <p className="text-sm font-medium">Notifications</p>
                    <div className="flex items-center gap-1">
                        <Button variant="ghost" size="xs" onClick={markAll} disabled={unread === 0}>
                            <CheckCheck /> Mark all read
                        </Button>
                        <Button variant="ghost" size="icon-xs" onClick={clear} disabled={!items?.length} aria-label="Clear notifications">
                            <Trash2 />
                        </Button>
                    </div>
                </div>
                <ScrollArea className="max-h-96">
                    {items === null ? (
                        <p className="px-4 py-8 text-center text-sm text-muted-foreground">Loading…</p>
                    ) : items.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-10 text-center text-sm text-muted-foreground">
                            <Inbox className="size-6" />
                            Nothing new. Finished scans and the Sunday digest show up here.
                        </div>
                    ) : (
                        <ul className="divide-y">
                            {items.map((item) => (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => openItem(item)}
                                        className={cn('flex w-full gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/60', !item.read && 'bg-muted/30')}
                                    >
                                        <span
                                            className={cn(
                                                'mt-1.5 size-2 shrink-0 rounded-full',
                                                item.tone === 'danger' && 'bg-high',
                                                item.tone === 'warning' && 'bg-medium',
                                                item.tone === 'success' && 'bg-success',
                                                (item.tone === 'info' || item.tone === 'neutral') && 'bg-low',
                                                item.read && 'opacity-30',
                                            )}
                                        />
                                        <span className="grid min-w-0 flex-1 gap-0.5">
                                            <span className={cn('text-sm', !item.read && 'font-medium')}>{item.title}</span>
                                            {item.body && <span className="line-clamp-2 text-xs text-muted-foreground">{item.body}</span>}
                                            <span className="text-[11px] text-muted-foreground">{timeAgo(item.created_at)}</span>
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </ScrollArea>
            </PopoverContent>
        </Popover>
    );
}
