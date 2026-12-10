/**
 * define types
 *
 * The layout configuration of `config/ui.php`, shared once as `ui`.
 */

/** shadcn sidebar options of the app sidebar */
export type UiSidebar = {
    variant: 'sidebar' | 'floating' | 'inset';
    collapsible: 'icon' | 'offcanvas' | 'none';
    side: 'left' | 'right';
};

/** the layout of the auth screens (AuthLayout) */
export type AuthLayoutVariant = 'image' | 'split' | 'card' | 'muted' | 'simple';

export type UiConfig = {
    sidebar: UiSidebar;
    auth: {
        layout: AuthLayoutVariant;
        /** where the picture sits for the `image` and `split` layouts */
        image_side: 'left' | 'right';
    };
};
