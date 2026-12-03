import { Progress } from '@/components/ui/progress';
import { cn } from '@/lib/utils';
import type { Scan } from '@/types';

export function ScanProgress({ scan, className, compact = false }: { scan: Pick<Scan, 'status' | 'progress' | 'finished_tasks' | 'total_tasks'>; className?: string; compact?: boolean }) {
    const tone =
        scan.status === 'failed'
            ? 'bg-high'
            : scan.status === 'cancelled'
              ? 'bg-medium'
              : scan.status === 'completed'
                ? 'bg-success'
                : 'bg-low';

    return (
        <div className={cn('flex items-center gap-2', className)}>
            <Progress value={scan.progress} className={cn('h-1.5', compact ? 'w-16' : 'w-24')} indicatorClassName={cn(tone, scan.status === 'running' && 'animate-pulse')} />
            <span className="font-mono text-xs text-muted-foreground tabular-nums">
                {scan.finished_tasks}/{scan.total_tasks}
            </span>
        </div>
    );
}
