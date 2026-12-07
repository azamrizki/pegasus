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

interface Data {
    user: User;
    calendars: CalendarGroup[];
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
};
