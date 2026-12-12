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
            upload_limits: UploadLimits;
            name: string;
            [key: string]: unknown;
        };
    }
}
