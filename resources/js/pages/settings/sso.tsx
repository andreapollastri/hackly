import { Plus } from 'lucide-react';
import { useState } from 'react';

import { PageHeader } from '@/components/page-header';
import { SsoSettingsView, type SsoSettingsProps } from '@/components/sso-settings-view';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';

export default function SingleSignOn(props: SsoSettingsProps) {
    const [adding, setAdding] = useState(false);

    return (
        <AppLayout title="Single sign-on" breadcrumbs={[{ title: 'Settings' }, { title: 'Single sign-on' }]}>
            <PageHeader
                title="Single sign-on"
                description="Let people sign in with the account of your organisation — Checkin or any other OpenID Connect provider. Everyone in Hackly administers the workspace: restrict who gets in with the allowed domains."
                actions={
                    <Button onClick={() => setAdding(true)}>
                        <Plus /> Add a provider
                    </Button>
                }
            />
            <SsoSettingsView {...props} basePath="/settings/sso" adding={adding} onAddingChange={setAdding} />
        </AppLayout>
    );
}
