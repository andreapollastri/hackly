import { TaskStatusIcon } from '@/components/badges';
import { Badge } from '@/components/ui/badge';
import { durationBetween, timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ScanTask } from '@/types';

export function TaskTimeline({ tasks }: { tasks: ScanTask[] }) {
    if (tasks.length === 0) {
        return <p className="px-6 py-8 text-center text-sm text-muted-foreground">No tasks were created for this scan.</p>;
    }

    return (
        <ol className="divide-y">
            {tasks.map((task) => (
                <li key={task.id} className={cn('flex gap-4 px-6 py-3.5', task.status === 'running' && 'bg-low-soft/40')}>
                    <div className="pt-0.5">
                        <TaskStatusIcon status={task.status} />
                    </div>
                    <div className="min-w-0 flex-1">
                        <div className="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                            <p className="font-medium">{task.label}</p>
                            <span className="font-mono text-xs text-muted-foreground">{task.tool}</span>
                        </div>
                        <p className="text-sm text-muted-foreground">{task.description}</p>
                        {task.error_message && (
                            <p className={cn('mt-1.5 rounded-md px-2 py-1 text-xs', task.status === 'failed' ? 'bg-high-soft text-high' : 'bg-medium-soft text-foreground')}>
                                {task.error_message}
                            </p>
                        )}
                    </div>
                    <div className="flex shrink-0 flex-col items-end gap-1 text-right">
                        {task.findings_count !== null && task.status === 'completed' && (
                            <Badge variant={task.findings_count > 0 ? 'secondary' : 'muted'} className="font-mono">
                                {task.findings_count} {task.findings_count === 1 ? 'result' : 'results'}
                            </Badge>
                        )}
                        <span className="text-xs text-muted-foreground">{timing(task)}</span>
                    </div>
                </li>
            ))}
        </ol>
    );
}

function timing(task: ScanTask): string {
    if (task.status === 'running' && task.started_at) {
        return `running for ${durationBetween(task.started_at, null)}`;
    }

    if (task.status === 'pending' || task.status === 'queued') {
        if (task.scheduled_at && new Date(task.scheduled_at).getTime() > Date.now()) {
            return `starts ${timeAgo(task.scheduled_at)}`;
        }

        return 'waiting for a worker';
    }

    return durationBetween(task.started_at, task.finished_at) ?? task.status;
}
