import { cn } from '@/lib/utils';

export function Sparkline({ data, className, stroke = 'currentColor' }: { data: number[]; className?: string; stroke?: string }) {
    const width = 120;
    const height = 32;
    const max = Math.max(1, ...data);
    const step = data.length > 1 ? width / (data.length - 1) : width;
    const points = data.map((value, index) => [index * step, height - 2 - (value / max) * (height - 4)] as const);
    const line = points.map(([x, y], index) => `${index === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`).join(' ');
    const area = `${line} L${width},${height} L0,${height} Z`;

    return (
        <svg viewBox={`0 0 ${width} ${height}`} preserveAspectRatio="none" className={cn('h-8 w-full', className)} aria-hidden="true">
            <path d={area} fill={stroke} opacity={0.08} />
            <path d={line} fill="none" stroke={stroke} strokeWidth={1.5} strokeLinejoin="round" strokeLinecap="round" vectorEffect="non-scaling-stroke" />
        </svg>
    );
}
