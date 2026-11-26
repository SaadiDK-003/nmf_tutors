import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import AppConfirmDialog from './Components/AppConfirmDialog';
import AppErrorBoundary from './Components/AppErrorBoundary';
import AppHttpErrorDialog from './Components/AppHttpErrorDialog';
import '../css/app.css';

createInertiaApp({
    title: (title) => (title ? `${title} · NMF Tutors` : 'NMF Tutors'),
    progress: {
        delay: 150,
        color: '#0ea5e9',
        includeCSS: true,
        showSpinner: false,
    },
    resolve: (name) => {
        // Lazy page chunks: eager:true shipped the entire portal UI on every public visit.
        const pages = import.meta.glob('./Pages/**/*.jsx');
        const loader = pages[`./Pages/${name}.jsx`];

        if (!loader) {
            throw new Error(`Page not found: ${name}`);
        }

        return loader().then((module) => module.default ?? module);
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            <AppErrorBoundary>
                <App {...props} />
                <AppHttpErrorDialog />
                <AppConfirmDialog />
            </AppErrorBoundary>,
        );
    },
});
