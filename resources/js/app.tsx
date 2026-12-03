import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { toast } from 'sonner';

import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeAppearance } from '@/hooks/use-appearance';
import { copyText } from '@/lib/http';
import type { Toast } from '@/types';

initializeAppearance();

// One-time messages from the server (Inertia::flash): toasts, and text to put on the clipboard.
router.on('flash', (event) => {
    const flash = event.detail.flash as { toast?: Toast; copy?: string };

    if (flash.toast) {
        const { type, title, body } = flash.toast;
        const show = type === 'error' ? toast.error : type === 'warning' ? toast.warning : type === 'info' ? toast.info : toast.success;
        show(title, { description: body, duration: type === 'error' || type === 'warning' ? 8000 : 4000 });
    }

    if (typeof flash.copy === 'string') {
        void copyText(flash.copy);
    }
});

const pages = import.meta.glob('./pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} · Hackly` : 'Hackly'),
    resolve: async (name) => {
        const loader = pages[`./pages/${name}.tsx`];

        if (!loader) {
            throw new Error(`Page not found: ${name}`);
        }

        return ((await loader()) as { default: never }).default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            <TooltipProvider delayDuration={200}>
                <App {...props} />
                <Toaster position="bottom-right" closeButton />
            </TooltipProvider>,
        );
    },
    progress: {
        color: 'oklch(0.541 0.247 293.009)',
        delay: 200,
    },
});
