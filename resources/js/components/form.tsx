import type { ReactNode } from 'react';

import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export function Field({ label, htmlFor, description, error, children, className, optional }: { label?: ReactNode; htmlFor?: string; description?: ReactNode; error?: string; children: ReactNode; className?: string; optional?: boolean }) {
    return (
        <div className={cn('grid gap-2', className)}>
            {label && (
                <Label htmlFor={htmlFor} className="gap-1.5">
                    {label}
                    {optional && <span className="text-xs font-normal text-muted-foreground">optional</span>}
                </Label>
            )}
            {children}
            {error ? <p className="text-sm text-destructive">{error}</p> : description ? <p className="text-xs text-muted-foreground">{description}</p> : null}
        </div>
    );
}

export function InputError({ message }: { message?: string }) {
    return message ? <p className="text-sm text-destructive">{message}</p> : null;
}
