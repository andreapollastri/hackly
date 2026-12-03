import { Link } from '@inertiajs/react';
import { Flame, Info, TriangleAlert } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import type { Counts, Severity } from '@/types';

export const severityLabel: Record<Severity, string> = { high: 'High', medium: 'Medium', low: 'Low' };

const icons = { high: Flame, medium: TriangleAlert, low: Info };

export function SeverityBadge({ severity, className }: { severity: Severity; className?: string }) {
    const Icon = icons[severity];

    return (
        <Badge variant={severity} className={cn('gap-1', className)}>
            <Icon />
            {severityLabel[severity]}
        </Badge>
    );
}

export function SeverityDot({ severity, className }: { severity: Severity; className?: string }) {
    return (
        <span
            className={cn(
                'inline-block size-2 shrink-0 rounded-full',
                severity === 'high' && 'bg-high',
                severity === 'medium' && 'bg-medium',
                severity === 'low' && 'bg-low',
                className,
            )}
        />
    );
}

/**
 * Open issues as three compact counters (H · M · L). Zero counts fade out.
 */
export function SeverityCounts({ counts, href, className, empty = 'Not scanned' }: { counts: Counts | null; href?: (severity: Severity) => string; className?: string; empty?: string }) {
    if (counts === null) {
        return <span className="text-xs text-muted-foreground">{empty}</span>;
    }

    const total = counts.high + counts.medium + counts.low;

    if (total === 0) {
        return (
            <span className={cn('inline-flex items-center gap-1.5 text-xs text-success', className)}>
                <span className="size-1.5 rounded-full bg-success" />
                No open issues
            </span>
        );
    }

    return (
        <span className={cn('inline-flex items-center gap-1', className)}>
            {(['high', 'medium', 'low'] as Severity[]).map((severity) => {
                const value = counts[severity];
                const pill = (
                    <span
                        className={cn(
                            'inline-flex h-5 min-w-7 items-center justify-center gap-1 rounded-md px-1.5 font-mono text-[11px] font-medium tabular-nums',
                            value === 0 && 'bg-muted text-muted-foreground/60',
                            value > 0 && severity === 'high' && 'bg-high-soft text-high',
                            value > 0 && severity === 'medium' && 'bg-medium-soft text-medium',
                            value > 0 && severity === 'low' && 'bg-low-soft text-low',
                        )}
                    >
                        {severity[0].toUpperCase()}
                        <span>{value}</span>
                    </span>
                );

                return (
                    <Tooltip key={severity}>
                        <TooltipTrigger asChild>
                            {href && value > 0 ? (
                                <Link href={href(severity)} onClick={(e) => e.stopPropagation()}>
                                    {pill}
                                </Link>
                            ) : (
                                pill
                            )}
                        </TooltipTrigger>
                        <TooltipContent>
                            {value} open {severityLabel[severity].toLowerCase()}
                        </TooltipContent>
                    </Tooltip>
                );
            })}
        </span>
    );
}
