import type { ComponentType, ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
    className,
}: {
    icon: ComponentType<{ className?: string }>;
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div className={cn('flex flex-col items-center justify-center gap-3 px-6 py-14 text-center', className)}>
            <div className="flex size-11 items-center justify-center rounded-xl border bg-muted/50 shadow-xs">
                <Icon className="size-5 text-muted-foreground" />
            </div>
            <div className="max-w-sm space-y-1">
                <p className="font-medium">{title}</p>
                {description && <p className="text-sm text-muted-foreground">{description}</p>}
            </div>
            {action && <div className="pt-1">{action}</div>}
        </div>
    );
}
