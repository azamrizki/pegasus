<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App Sidebar
    |--------------------------------------------------------------------------
    |
    | How the sidebar of the signed-in app (AppLayout) looks and folds, using
    | the options of shadcn's sidebar component:
    |
    | variant:     "sidebar" (attached to the edge), "floating" (a detached
    |              card) or "inset" (the page sits in a rounded inset panel).
    | collapsible: "icon" (folds to an icon rail), "offcanvas" (slides out of
    |              view) or "none" (always open, no toggle).
    | side:        "left" or "right".
    |
    */

    'sidebar' => [
        'variant' => 'sidebar',
        'collapsible' => 'icon',
        'side' => 'left',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auth Screens
    |--------------------------------------------------------------------------
    |
    | The layout of the sign-in, sign-up, two-factor, passcode and lock screens
    | (AuthLayout), after shadcn's login and signup blocks:
    |
    | layout:     "image" (a card with the picture beside the form, login-04),
    |             "split" (form and picture each fill half the page, login-02),
    |             "card" (a centred card, login-01), "muted" (a centred card
    |             on a muted page under the brand, login-03), "simple" (the
    |             bare form, login-05) or "showcase" (the form beside a
    |             picture carrying glass panes: the tagline, a dashboard
    |             preview and the main features).
    | image_side: "left" or "right", where the picture sits for "image",
    |             "split" and "showcase".
    |
    */

    'auth' => [
        'layout' => 'showcase',
        'image_side' => 'left',
    ],

];
