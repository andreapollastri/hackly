import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppHeader, type Crumb } from '@/components/app-header';
import { AppSidebar } from '@/components/app-sidebar';
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar';

export default function AppLayout({ title, breadcrumbs, children }: { title?: string; breadcrumbs?: Crumb[]; children: ReactNode }) {
    return (
        <SidebarProvider>
            {title && <Head title={title} />}
            <AppSidebar />
            <SidebarInset className="min-w-0">
                <AppHeader breadcrumbs={breadcrumbs} />
                <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">{children}</div>
            </SidebarInset>
        </SidebarProvider>
    );
}
