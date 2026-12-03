import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { formatDateTime, timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';

export function RelativeTime({ value, empty = '—', className }: { value: string | null | undefined; empty?: string; className?: string }) {
    if (!value) {
        return <span className={cn('text-muted-foreground', className)}>{empty}</span>;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <time dateTime={value} className={cn('whitespace-nowrap', className)}>
                    {timeAgo(value)}
                </time>
            </TooltipTrigger>
            <TooltipContent>{formatDateTime(value)}</TooltipContent>
        </Tooltip>
    );
}
