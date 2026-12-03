import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/http';
import { cn } from '@/lib/utils';

export function CopyButton({ value, label = 'Copy', message, className, size = 'icon-xs', showLabel = false }: { value: string; label?: string; message?: string; className?: string; size?: 'icon-xs' | 'icon-sm' | 'xs' | 'sm'; showLabel?: boolean }) {
    const [copied, setCopied] = useState(false);

    return (
        <Button
            type="button"
            variant="ghost"
            size={showLabel ? (size === 'icon-sm' ? 'sm' : 'xs') : size}
            className={cn('text-muted-foreground hover:text-foreground', className)}
            aria-label={label}
            onClick={async (event) => {
                event.stopPropagation();
                await copyText(value);
                setCopied(true);

                if (message) {
                    toast.success(message);
                }

                window.setTimeout(() => setCopied(false), 1500);
            }}
        >
            {copied ? <Check className="text-success" /> : <Copy />}
            {showLabel && (copied ? 'Copied' : label)}
        </Button>
    );
}

export function CopyField({ value, label, mono = true }: { value: string; label?: string; mono?: boolean }) {
    return (
        <div className="flex min-w-0 items-center gap-1 rounded-md border bg-muted/40 py-1 pr-1 pl-3">
            <code className={cn('min-w-0 flex-1 truncate text-sm', mono ? 'font-mono' : 'font-sans')} title={value}>
                {value}
            </code>
            <CopyButton value={value} label={label ? `Copy ${label}` : 'Copy'} />
        </div>
    );
}
