# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).



## 0.3.0 - 2026-12-17

### Features

- **ui:** add smooth page transitions and an Animations preference (f431185)
- **settings:** group security pages under one Security menu with tabs (5a03715)
- **auth:** add a showcase layout for the auth screens (297691b)
- **icon:** offer every Tabler icon in the picker and in data (aa426c5)
- **auth:** lock the screen in place with a frosted glass overlay (2fb4a79)
- **layout:** add a sidebar clock and a user menu in the header (2695992)
- **form:** pick icons from a searchable grid like an emoji picker (d3df503)
- **form:** typed, copy-pasteable date fields with range presets (ef2b797)
- **table:** one field per row in phone cards (0caa4f6)

### Bug Fixes

- **form:** keep password managers out of PIN fields (fe3b55e)
- **table:** keep the sticky header aligned during Safari's elastic scroll (3e6169e)
- **table:** scroll the sticky header and the rows together (0d6c8b7)

### Styling

- **ui:** flatten in-page surfaces and unify overlay shadows (e978ddd)
- **form:** give PIN inputs the separate rounded boxes of the sign-in page (8a50322)
- **auth:** let the PIN and code boxes fill the sign-in form (e726a39)
- **toast:** frosted glass toasts matching the header (6b2a26e)

## 0.2.0 - 2026-12-13

### Breaking Changes

- **frontend:** keep only Svelte components in components/ (86342f7)
- **showcase:** move every demo into the Showcase module (24a1164)
- **frontend:** add chart wrappers and the page building blocks (0547ef0)
- **table:** build DataTable filters and toolbar from form elements (20e3441)
- **frontend:** add FieldScope, ButtonElement and new form elements (fe13164)
- **frontend:** add Vueform columns and new elements to the form kit (9b9fb84)

### Features

- **ui:** show module icons in the collapsed sidebar flyout (382c070)
- **table:** two-column cards on phones with a desktop view switch (7de927f)
- **ui:** style toasts like helios (ba0d54b)
- **table:** select rows by default and fold settings into submenus (7c06f69)
- **ui:** add StatusBadge for record states (87a297c)
- **form:** label toggles above, compact labels and one-line hints (2905ae2)
- **table:** explain why a row cannot be selected (5a25425)
- **table:** move rows per page into the settings menu (0b77a3d)
- **table:** redesign DataTable as one card with sticky toolbar and filters (c9e391c)
- **settings:** move the content width switch to preferences (1e095e2)
- **frontend:** show keyboard shortcuts in the user's platform keys (597096c)
- show a page header with icon, title and subtitle (3d084fd)
- keep the Inertia SSR server running under supervisor (47c148a)
- **showcase:** move every demo into the Showcase module (24a1164)
- **frontend:** configure the sidebar and auth layout in config/ui.php (13e1f23)
- **auth:** add self sign-up and a configurable auth layout (6e44c7e)
- **frontend:** add chart wrappers and the page building blocks (0547ef0)
- **table:** build DataTable filters and toolbar from form elements (20e3441)
- **frontend:** add FieldScope, ButtonElement and new form elements (fe13164)
- **frontend:** add Vueform columns and new elements to the form kit (9b9fb84)
- **modules:** move every form to the form kit with live validation (075fcc4)
- add a form kit with direct S3 uploads and rich text (6f847ba)

### Bug Fixes

- **ui:** let clicks through hidden sidebar group labels (3004fff)
- **table:** add the missing styles of the row lock (673cfe4)
- **ui:** show a minus in an indeterminate checkbox (75fc4e1)
- **table:** stop rows and loading cues flashing on fast loads (39c1df4)
- **frontend:** stop card element docblocks leaking as text (8df62f4)
- **modules:** skip module Blade folders that do not exist (7a1b036)

### Performance

- **i18n:** send scoped translation groups only on their routes (4c4165d)

### Refactors

- **frontend:** keep only Svelte components in components/ (86342f7)
- **modules:** build every page input from form kit elements (f52bab8)
- **frontend:** tidy component, composable and css folders (cb1f05c)
- **modules:** build every form from form kit elements only (65ef9a6)

### Documentation

- add a README for the starter kit (c84e4d5)
- **skills:** describe the lib, types and wayfinder folders (1975f03)
- **skills:** document FieldScope, Showcase and the page blocks (3fcf4c0)
- **skills:** document form columns and the elements-only rule (642771c)
- **skills:** add the forms skill and point page forms at the kit (30a8916)

### Build

- **deps:** bump actions/setup-node (0a12cd4)

## 0.1.0 - 2026-12-10

### Features

- **auth:** add a PIN for sign-in, sensitive actions and the lock screen (12d8785)
- **table:** add a muted column option and move the archive switch into the filter panel (2e65180)
- add setup and server scripts for Reverb, Horizon, cron and logs (4f8f865)
- **frontend:** serve Vite over HTTPS when a certificate exists (784ea9c)
- **table:** add a transactions demo page at /demo/table (8dd82b9)
- **table:** rebuild DataTable with sticky head, filters and views (589d892)
- **ui:** add StatCard and StatGrid components (fb1882b)
- **backend:** return a summary with every table endpoint (fd84d1d)
- **modules:** add settings, dashboard, changelog, logs and monitoring (2ddf5c0)
- **modules:** add operator, role, permission and module management (e1d849b)
- **auth:** add module infrastructure, app shell and auth module (3d01bf9)
- **backend:** port helios foundation with Service/Action layers (5d79bb4)
- **frontend:** add the rexus Svelte UI kit under resources/frontend (6afb625)

### Bug Fixes

- **frontend:** keep contained pages full width and tidy form spacing (3949b30)

### Refactors

- **backend:** default to PostgreSQL and keep SQLite for tests (95a3e40)
- apply the project code style to the backend and tests (81f38c5)
- **frontend:** split resources/assets out of resources/frontend (4ea6112)

### Documentation

- **skills:** run scoped checks per task and the full suite before a release (10d9812)
- **skills:** add the conventional-commits skill (c6606e8)
- **skills:** group skills by category and take over Boost skills (516c9c6)
- **skills:** add project skills and Boost guideline overrides (e69c7e0)

### Build

- switch the package manager from npm to pnpm (24f2fd5)
- **deps:** add predis/predis (059d7e9)
