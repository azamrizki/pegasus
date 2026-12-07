---
name: release
description: "Versioning, changelog, commits and pre-release checks of this project. Use when writing a commit message, cutting a release, bumping the version, editing CHANGELOG.md or version.json, touching the /changelog page or the footer build info, or when asked what to run before shipping or deploying (composer test, ci:check, build:ssr, redis:flush). Triggers: release, version, bump, tag, changelog, commit message, Conventional Commits, deploy, ship."
---

# Release

Versioning (`version.json`, `version:bump`), Conventional Commits, `CHANGELOG.md` and the checks before and after
shipping.

## Version

- `version.json` at the repository root is the canonical version: `{ "version": "X.Y.Z", "released_at": "Y-m-d H:i:s" }`.
  **Never edit it by hand**; `version:bump` writes it.
- `App\Support\Version` reads it (`number()`, falling back to the `APP_VERSION` env, then `1.0.0`; `releasedAt()`), reads the short
  commit straight from `.git` (`commit()`, null without `.git`), and bumps strict `MAJOR.MINOR.PATCH` (`bump()`; no pre-release tags).
- `config/app.php` exposes them as `app.version`, `app.commit`, `app.released_at`; `HandleInertiaRequests` shares them as the `app`
  prop (shown by `resources/frontend/layouts/included/Footer.svelte`). Run `php artisan config:clear` / re-cache after a bump on a
  server with cached config.

## Commits — Conventional Commits

`type(scope)!: subject` in English, imperative, lower-case subject. The type decides the bump and the changelog section:

| Type | Changelog section |
|---|---|
| `feat` | Features (bumps minor) |
| `fix` | Bug Fixes |
| `perf` | Performance |
| `refactor` | Refactors |
| `docs` | Documentation |
| `style` | Styling |
| `build` | Build |
| `!` after the type/scope, or `BREAKING CHANGE` in the body | Breaking Changes (bumps major) |

Other types (`chore`, `test`, `ci`) count as a patch but are not listed. A subject that does not parse is counted but not listed.
Scopes in use: `backend`, `frontend`, `auth`, `modules`; use the module slug for module work. Commit only when the owner asks; no AI
attribution trailers.

## Cutting a release

```bash
php artisan version:bump --dry-run          # shows current, type, next, last tag, commit count and the section
php artisan version:bump                    # type derived from the commits since the last v* tag
php artisan version:bump minor              # or force major | minor | patch
git push --follow-tags
```

`version:bump` (`App\Console\Commands\VersionBumpCommand`):

1. Finds the last tag matching `v*` (`git describe --tags --abbrev=0 --match v*`) and reads the non-merge commits since it (all
   history when there is no tag — check `git tag --list 'v*'` first).
2. Derives the type (breaking → major, any `feat` → minor, else patch) unless one is given.
3. Refuses a dirty working tree unless `--no-commit`.
4. Writes `version.json` (`released_at` = now) and prepends `## X.Y.Z - YYYY-MM-DD` to `CHANGELOG.md` (`--no-changelog` skips it).
5. Commits `chore(release): vX.Y.Z` and creates the annotated tag `vX.Y.Z` (`--no-commit` stops before both, `--no-tag` skips the tag).

## CHANGELOG.md

Written by `App\Support\Changelog::render()` / `prepend()`, read back by `Changelog::releases()` for the `/changelog` page
(`ChangelogController`, `resources/frontend/pages/Changelog.svelte`), which highlights the running version. Keep the shape the parser
reads when editing by hand:

```markdown
## 1.4.0 - 2026-12-07

### Features

- **operator:** bulk activate and deactivate (abc1234)
- plain subject without scope (def5678)
```

`## <version> - <date>` per release, newest first, below the Keep a Changelog header; `### <Section>` headings; `- ` bullets as
`**scope:** subject (hash)`. Anything else inside a section still shows as a plain subject.

## Verification (before a release)

```bash
composer ci:check        # pnpm run check (vp lint + format) + pnpm run types:check (svelte-check) + composer test
pnpm run build:ssr        # client and SSR bundles
```

- `composer test` = `config:clear`, `pint --parallel --test`, `phpstan analyse` (level 7), `php artisan test`. Fix formatting with
  `composer lint`.
- `pnpm run check:fix` fixes lint/format; `vp fmt` does not format `.svelte` files, so review those by hand.
- New lang keys: run the parity check from the `i18n` skill.

## After a deploy

- `php artisan migrate --force`, then seeders that changed (`php artisan db:seed --class=ModuleSeeder`, then `--class=RolePermissionSeeder`;
  both idempotent).
- Drop stale caches (lang catalog, sidebar, web config, permissions): `php artisan cache:clear`, or
  `php artisan redis:flush` — it deletes **every** key under this app's Redis prefixes on each prefixed connection, queued jobs and
  Horizon data included. Run `--dry-run` first; `--connection=cache` limits it; `--force` skips the prompt.
