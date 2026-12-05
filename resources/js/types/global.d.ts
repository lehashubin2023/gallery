import '@inertiajs/core';
import 'vite/client';

declare global {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
    }
}

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: {
            name: string;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
