import {
    Ban,
    CircleAlert,
    CircleCheck,
    CircleDashed,
    CircleMinus,
    CircleX,
    Clock,
    Eye,
    LoaderCircle,
    Lock,
    Pause,
    ShieldAlert,
    ShieldCheck,
    Zap,
} from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { FindingStatus, ScanStatus, TaskStatus } from '@/types';

export const findingStatusLabel: Record<FindingStatus, string> = {
    open: 'Open',
    ack: 'Acknowledged',
    fixed: 'Fixed',
    false_positive: 'False positive',
};

export function FindingStatusBadge({ status }: { status: FindingStatus }) {
    const map = {
        open: { variant: 'high', icon: CircleAlert },
        ack: { variant: 'medium', icon: Eye },
        fixed: { variant: 'success', icon: CircleCheck },
        false_positive: { variant: 'muted', icon: Ban },
    } as const;
    const { variant, icon: Icon } = map[status];

    return (
        <Badge variant={variant} className="gap-1">
            <Icon />
            {findingStatusLabel[status]}
        </Badge>
    );
}

export const scanStatusLabel: Record<ScanStatus, string> = {
    pending: 'Queued',
    running: 'Running',
    completed: 'Completed',
    failed: 'Failed',
    cancelled: 'Cancelled',
};

export function ScanStatusBadge({ status, className }: { status: ScanStatus; className?: string }) {
    const map = {
        pending: { variant: 'muted', icon: Clock },
        running: { variant: 'low', icon: LoaderCircle },
        completed: { variant: 'success', icon: CircleCheck },
        failed: { variant: 'high', icon: CircleX },
        cancelled: { variant: 'medium', icon: Ban },
    } as const;
    const { variant, icon: Icon } = map[status];

    return (
        <Badge variant={variant} className={cn('gap-1', className)}>
            <Icon className={cn(status === 'running' && 'animate-spin')} />
            {scanStatusLabel[status]}
        </Badge>
    );
}

export function TaskStatusIcon({ status, className }: { status: TaskStatus; className?: string }) {
    const map = {
        pending: { icon: CircleDashed, cls: 'text-muted-foreground' },
        queued: { icon: Clock, cls: 'text-muted-foreground' },
        running: { icon: LoaderCircle, cls: 'animate-spin text-low' },
        completed: { icon: CircleCheck, cls: 'text-success' },
        failed: { icon: CircleX, cls: 'text-high' },
        skipped: { icon: CircleMinus, cls: 'text-medium' },
    } as const;
    const { icon: Icon, cls } = map[status];

    return <Icon className={cn('size-4', cls, className)} aria-label={status} />;
}

export function OwnershipBadge({ verified }: { verified: boolean }) {
    return verified ? (
        <Badge variant="success" className="gap-1">
            <ShieldCheck />
            Verified
        </Badge>
    ) : (
        <Badge variant="medium" className="gap-1">
            <ShieldAlert />
            Pending
        </Badge>
    );
}

export function TargetStatusBadge({ status }: { status: 'active' | 'paused' | 'archived' }) {
    if (status === 'active') {
        return (
            <Badge variant="outline" className="gap-1.5 font-normal text-muted-foreground">
                <span className="size-1.5 rounded-full bg-success" />
                Active
            </Badge>
        );
    }

    return (
        <Badge variant="muted" className="gap-1">
            <Pause />
            {status === 'paused' ? 'Paused' : 'Archived'}
        </Badge>
    );
}

export function ReachabilityBadge({ value }: { value: 'reachable' | 'unreachable' | 'unknown' | null }) {
    if (!value) {
        return <span className="text-muted-foreground">—</span>;
    }

    const map = {
        reachable: { variant: 'high', icon: Zap, label: 'Reachable' },
        unreachable: { variant: 'success', icon: ShieldCheck, label: 'Unreachable' },
        unknown: { variant: 'muted', icon: CircleDashed, label: 'Unknown' },
    } as const;
    const { variant, icon: Icon, label } = map[value];

    return (
        <Badge variant={variant} className="gap-1">
            <Icon />
            {label}
        </Badge>
    );
}

export function PrivateBadge() {
    return (
        <Badge variant="outline" className="gap-1 font-normal text-muted-foreground">
            <Lock />
            Private
        </Badge>
    );
}

export function ProfileBadge({ label }: { label: string }) {
    return (
        <Badge variant="outline" className="font-normal">
            {label}
        </Badge>
    );
}
