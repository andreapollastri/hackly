import { router } from '@inertiajs/react';

import { FindingDetailView } from '@/components/findings/finding-detail';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import type { FindingDetail } from '@/types';

export default function FindingShow({ finding }: { finding: FindingDetail }) {
    return (
        <AppLayout title={finding.title} breadcrumbs={[{ title: 'Findings', href: '/findings' }, { title: finding.subject.name }, { title: 'Finding' }]}>
            <Card className="mx-auto w-full max-w-4xl">
                <CardContent>
                    <FindingDetailView finding={finding} onChange={() => router.reload({ only: ['finding'] })} />
                </CardContent>
            </Card>
        </AppLayout>
    );
}
