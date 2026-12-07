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

export interface CalendarGroup {
    name: string;
    items: string[];
}

export interface Team {
    name: string;
    logo: IconName;
    plan: string;
}

export interface NavItem {
    title: string;
    url: string;
    icon: IconName;
    isActive?: boolean;
    badge?: string;
}

export interface Favorite {
    name: string;
    url: string;
    emoji: string;
}

export interface Workspace {
    name: string;
    emoji: string;
    pages: { name: string; url: string; emoji: string }[];
}

interface Data {
    user: User;
    calendars: CalendarGroup[];
    teams: Team[];
    navMain: NavItem[];
    navSecondary: NavItem[];
    favorites: Favorite[];
    workspaces: Workspace[];
}

/**
 * define variable
 *
 * The block's sample data (shadcn's `data` objects of sidebar-left and sidebar-right).
 */
export const data: Data = {
    user: {
        name: 'shadcn',
        email: 'm@example.com',
        avatar: '/avatars/shadcn.jpg',
    },
    calendars: [
        {
            name: 'My Calendars',
            items: ['Personal', 'Work', 'Family'],
        },
        {
            name: 'Favorites',
            items: ['Holidays', 'Birthdays'],
        },
        {
            name: 'Other',
            items: ['Travel', 'Reminders', 'Deadlines'],
        },
    ],
    teams: [
        {
            name: 'Acme Inc',
            logo: 'command',
            plan: 'Enterprise',
        },
        {
            name: 'Acme Corp.',
            logo: 'audio-waveform',
            plan: 'Startup',
        },
        {
            name: 'Evil Corp.',
            logo: 'command',
            plan: 'Free',
        },
    ],
    navMain: [
        {
            title: 'Search',
            url: '#',
            icon: 'search',
        },
        {
            title: 'Ask AI',
            url: '#',
            icon: 'sparkles',
        },
        {
            title: 'Home',
            url: '#',
            icon: 'house',
            isActive: true,
        },
        {
            title: 'Inbox',
            url: '#',
            icon: 'inbox',
            badge: '10',
        },
    ],
    navSecondary: [
        {
            title: 'Calendar',
            url: '#',
            icon: 'calendar',
        },
        {
            title: 'Settings',
            url: '#',
            icon: 'settings-2',
        },
        {
            title: 'Templates',
            url: '#',
            icon: 'blocks',
        },
        {
            title: 'Trash',
            url: '#',
            icon: 'trash-2',
        },
        {
            title: 'Help',
            url: '#',
            icon: 'message-circle-question-mark',
        },
    ],
    favorites: [
        {
            name: 'Project Management & Task Tracking',
            url: '#',
            emoji: '📊',
        },
        {
            name: 'Family Recipe Collection & Meal Planning',
            url: '#',
            emoji: '🍳',
        },
        {
            name: 'Fitness Tracker & Workout Routines',
            url: '#',
            emoji: '💪',
        },
        {
            name: 'Book Notes & Reading List',
            url: '#',
            emoji: '📚',
        },
        {
            name: 'Sustainable Gardening Tips & Plant Care',
            url: '#',
            emoji: '🌱',
        },
        {
            name: 'Language Learning Progress & Resources',
            url: '#',
            emoji: '🗣️',
        },
        {
            name: 'Home Renovation Ideas & Budget Tracker',
            url: '#',
            emoji: '🏠',
        },
        {
            name: 'Personal Finance & Investment Portfolio',
            url: '#',
            emoji: '💰',
        },
        {
            name: 'Movie & TV Show Watchlist with Reviews',
            url: '#',
            emoji: '🎬',
        },
        {
            name: 'Daily Habit Tracker & Goal Setting',
            url: '#',
            emoji: '✅',
        },
    ],
    workspaces: [
        {
            name: 'Personal Life Management',
            emoji: '🏠',
            pages: [
                {
                    name: 'Daily Journal & Reflection',
                    url: '#',
                    emoji: '📔',
                },
                {
                    name: 'Health & Wellness Tracker',
                    url: '#',
                    emoji: '🍏',
                },
                {
                    name: 'Personal Growth & Learning Goals',
                    url: '#',
                    emoji: '🌟',
                },
            ],
        },
        {
            name: 'Professional Development',
            emoji: '💼',
            pages: [
                {
                    name: 'Career Objectives & Milestones',
                    url: '#',
                    emoji: '🎯',
                },
                {
                    name: 'Skill Acquisition & Training Log',
                    url: '#',
                    emoji: '🧠',
                },
                {
                    name: 'Networking Contacts & Events',
                    url: '#',
                    emoji: '🤝',
                },
            ],
        },
        {
            name: 'Creative Projects',
            emoji: '🎨',
            pages: [
                {
                    name: 'Writing Ideas & Story Outlines',
                    url: '#',
                    emoji: '✍️',
                },
                {
                    name: 'Art & Design Portfolio',
                    url: '#',
                    emoji: '🖼️',
                },
                {
                    name: 'Music Composition & Practice Log',
                    url: '#',
                    emoji: '🎵',
                },
            ],
        },
        {
            name: 'Home Management',
            emoji: '🏡',
            pages: [
                {
                    name: 'Household Budget & Expense Tracking',
                    url: '#',
                    emoji: '💰',
                },
                {
                    name: 'Home Maintenance Schedule & Tasks',
                    url: '#',
                    emoji: '🔧',
                },
                {
                    name: 'Family Calendar & Event Planning',
                    url: '#',
                    emoji: '📅',
                },
            ],
        },
        {
            name: 'Travel & Adventure',
            emoji: '🧳',
            pages: [
                {
                    name: 'Trip Planning & Itineraries',
                    url: '#',
                    emoji: '🗺️',
                },
                {
                    name: 'Travel Bucket List & Inspiration',
                    url: '#',
                    emoji: '🌎',
                },
                {
                    name: 'Travel Journal & Photo Gallery',
                    url: '#',
                    emoji: '📸',
                },
            ],
        },
    ],
};
