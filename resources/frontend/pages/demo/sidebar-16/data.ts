/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

/**
 * define types
 */
export interface User {
    name: string;
    email: string;
    avatar: string;
}

export interface NavMainItem {
    title: string;
    url: string;
    icon: IconName;
    isActive?: boolean;
    items?: { title: string; url: string }[];
}

export interface NavSecondaryItem {
    title: string;
    url: string;
    icon: IconName;
}

export interface Project {
    name: string;
    url: string;
    icon: IconName;
}

interface Data {
    user: User;
    navMain: NavMainItem[];
    navSecondary: NavSecondaryItem[];
    projects: Project[];
}

/**
 * define variable
 *
 * The block's sample data (shadcn's `data` object).
 */
export const data: Data = {
    user: {
        name: 'shadcn',
        email: 'm@example.com',
        avatar: '/avatars/shadcn.jpg',
    },
    navMain: [
        {
            title: 'Playground',
            url: '#',
            icon: 'square-terminal',
            isActive: true,
            items: [
                {
                    title: 'History',
                    url: '#',
                },
                {
                    title: 'Starred',
                    url: '#',
                },
                {
                    title: 'Settings',
                    url: '#',
                },
            ],
        },
        {
            title: 'Models',
            url: '#',
            icon: 'bot',
            items: [
                {
                    title: 'Genesis',
                    url: '#',
                },
                {
                    title: 'Explorer',
                    url: '#',
                },
                {
                    title: 'Quantum',
                    url: '#',
                },
            ],
        },
        {
            title: 'Documentation',
            url: '#',
            icon: 'book-open',
            items: [
                {
                    title: 'Introduction',
                    url: '#',
                },
                {
                    title: 'Get Started',
                    url: '#',
                },
                {
                    title: 'Tutorials',
                    url: '#',
                },
                {
                    title: 'Changelog',
                    url: '#',
                },
            ],
        },
        {
            title: 'Settings',
            url: '#',
            icon: 'settings-2',
            items: [
                {
                    title: 'General',
                    url: '#',
                },
                {
                    title: 'Team',
                    url: '#',
                },
                {
                    title: 'Billing',
                    url: '#',
                },
                {
                    title: 'Limits',
                    url: '#',
                },
            ],
        },
    ],
    navSecondary: [
        {
            title: 'Support',
            url: '#',
            icon: 'life-buoy',
        },
        {
            title: 'Feedback',
            url: '#',
            icon: 'send',
        },
    ],
    projects: [
        {
            name: 'Design Engineering',
            url: '#',
            icon: 'frame',
        },
        {
            name: 'Sales & Marketing',
            url: '#',
            icon: 'chart-pie',
        },
        {
            name: 'Travel',
            url: '#',
            icon: 'map',
        },
    ],
};
