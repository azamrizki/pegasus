import type { AppRelease, Auth, Flash } from '@/frontend/types/app/auth';
import type { Messages } from '@/frontend/types/app/i18n';
import type { UiConfig } from '@/frontend/types/app/ui';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string, options?: { eager?: boolean }) => Record<string, T>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            flash: Flash;
            userPreferences: Record<string, string>;
            locale: string;
            locales: string[];
            app: AppRelease;
            sidebarOpen: boolean;
            /** keyboard shortcut keys: `apple` (⌘) or `other` (Ctrl); see useShortcut */
            platform: 'apple' | 'other';
            /** the display timezone (IANA id) the backend formats dates in; see SidebarClock */
            timezone: string;
            translations: Messages;
            ui: UiConfig;
            [key: string]: unknown;
        };
    }
}
