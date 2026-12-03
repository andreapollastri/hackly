import { FindingsPanel } from '@/components/findings/findings-panel';
import { PageHeader } from '@/components/page-header';
import AppLayout from '@/layouts/app-layout';
import type { Finding, FindingFilters, Option, Paginated, StatusCounts } from '@/types';

type Props = {
    findings: Paginated<Finding>;
    counts: StatusCounts;
    filters: FindingFilters;
    options: { sources: string[]; targets: Option[]; repositories: Option[] };
};

export default function FindingsIndex({ findings, counts, filters, options }: Props) {
    return (
        <AppLayout title="Findings" breadcrumbs={[{ title: 'Security' }, { title: 'Findings' }]}>
            <PageHeader
                title="Findings"
                description="Every issue reported by target and repository scans. Acknowledge, fix or dismiss them: decisions survive the next scan, and a fixed issue that comes back is reopened."
            />
            <FindingsPanel
                findings={findings}
                counts={counts}
                filters={filters}
                sources={options.sources}
                targets={options.targets}
                repositories={options.repositories}
                showReachability
                exportable
            />
        </AppLayout>
    );
}
