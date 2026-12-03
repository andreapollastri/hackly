import { cn } from '@/lib/utils';

export function AppLogoMark({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 32 32" aria-hidden="true" className={cn('size-7 shrink-0', className)}>
            <rect width="32" height="32" rx="8" className="fill-[#151820] dark:fill-[#1f2230]" />
            <circle cx="16" cy="16" r="10" fill="none" className="stroke-brand" strokeWidth="1.3" opacity=".45" />
            <circle cx="16" cy="16" r="6.5" fill="none" className="stroke-brand" strokeWidth="1.3" opacity=".7" />
            <path d="M16 16 L16 5 A11 11 0 0 1 25.5 20.5 Z" className="fill-brand" opacity=".35" />
            <circle cx="16" cy="16" r="3" className="fill-brand" />
            <path d="M16 4v3M16 25v3M4 16h3M25 16h3" stroke="#f4f6f9" strokeWidth="1.4" strokeLinecap="round" />
        </svg>
    );
}

export function AppLogo({ version }: { version?: string }) {
    return (
        <div className="flex items-center gap-2.5">
            <AppLogoMark />
            <div className="grid flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                <span className="truncate text-sm font-semibold tracking-tight">Hackly</span>
                {version && <span className="truncate font-mono text-[11px] text-muted-foreground">v{version}</span>}
            </div>
        </div>
    );
}

export function GithubIcon({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" className={cn('size-4', className)}>
            <path d="M12 .5C5.65.5.5 5.65.5 12a11.5 11.5 0 0 0 7.86 10.92c.58.1.79-.25.79-.56v-2c-3.2.7-3.88-1.37-3.88-1.37-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.7 5.39-5.26 5.68.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z" />
        </svg>
    );
}
