# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
