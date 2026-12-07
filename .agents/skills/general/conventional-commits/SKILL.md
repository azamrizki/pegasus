---
name: conventional-commits
description: "The commit message standard of this project: Conventional Commits 1.0.0 (https://www.conventionalcommits.org/en/v1.0.0/) with the project's types, scopes and wording. Use when writing, amending, squashing or reviewing a commit message, rewording history, naming a pull request, or when asked whether a message is valid. Triggers: commit, commit message, git commit, amend, reword, squash, conventional commits, feat, fix, chore, breaking change, PR title."
---

# Conventional Commits

Every commit message follows [Conventional Commits 1.0.0](https://www.conventionalcommits.org/en/v1.0.0/). The
messages feed the release tooling: `php artisan version:bump` derives the next version from them and
`App\Support\Changelog` turns them into `CHANGELOG.md` (see the `release` skill for versions and the changelog).

## Structure (PATENT RULE)

**One header line `<type>(<scope>)!: <description>`, then an optional body and optional footers, each after one blank line.**

```text
<type>[(scope)][!]: <description>

[body]

[footer(s)]
```

- `type`: required, lower-case, from the table below. Followed by the optional `(scope)`, the optional `!`, then `: ` (colon
  and **one** space).
- `description`: required. English, imperative mood (`add`, `fix`, `remove`, not `added` / `adds`), starts lower-case, no
  trailing period. Says **what** changes for the reader of the changelog, not how. Keep the whole header within 72 characters.
- `body`: optional, free-form, wrapped at 72 characters. Explains **why** and lists the notable parts; `- ` bullets are fine.
- `footers`: optional, one per line, `Token: value` or `Token #value`; tokens use `-` for spaces (`Refs: #123`,
  `Reviewed-by: Name`). `BREAKING CHANGE` is the only token with a space.

The parser (`Changelog::parse()`) matches `/^(?<type>[a-z]+)(?:\((?<scope>[^)]+)\))?(?<breaking>!)?:\s*(?<subject>.+)$/i` on
the header. A header that does not match still counts for the bump, but never shows in the changelog.

## Types (PATENT RULE)

**Pick the type by the effect on the app, not by the files touched.**

| Type | Use for | Changelog section | Bump |
|---|---|---|---|
| `feat` | a new capability for users or developers (page, module, command, option, API) | Features | minor |
| `fix` | a bug fix | Bug Fixes | patch |
| `perf` | faster or lighter without changing behaviour | Performance | patch |
| `refactor` | restructuring without changing behaviour | Refactors | patch |
| `docs` | documentation only: skills, guidelines, README, comments | Documentation | patch |
| `style` | formatting only (Pint, `vp fmt`), no code change | Styling | patch |
| `build` | dependencies, Vite / Composer / pnpm config, build scripts | Build | patch |
| `test` | tests only | — | patch |
| `ci` | CI pipelines | — | patch |
| `chore` | housekeeping that fits nothing else (`.gitignore`, tooling, release commits) | — | patch |
| `revert` | reverting earlier commits; add `Refs: <sha>, <sha>` | — | patch |

- A change that adds a feature and fixes something on the way is a `feat`; split unrelated work into separate commits instead of
  picking one type for both.
- `chore(release): vX.Y.Z` is reserved for `version:bump`; never write it by hand.

## Scopes (PATENT RULE)

**The scope names the part of the project the change lives in, in lower-case kebab-case; leave it out when the change spans the
whole project.**

| Scope | Covers |
|---|---|
| module slug in kebab-case: `auth`, `operator`, `role`, `permission`, `module`, `notification`, `log`, `monitoring`, `web-config`, `file-manager` | work inside `modules/<Module>` and its pages |
| `modules` | the same change across several modules |
| `backend` | `app/`, `config/`, `database/`, `routes/` outside a single module |
| `frontend` | `resources/frontend`, `resources/assets`, shared components |
| `table`, `ui`, `i18n`, `rbac`, `settings`, `dashboard` | a shared feature with its own skill or page |
| `skills` | `.agents/skills`, `.ai/guidelines` |
| `deps` | dependency updates (`build(deps): …`) |
| `release` | release commits from `version:bump` only |

One scope per commit. Do not invent near-duplicates (`ui-kit`, `front-end`); reuse the table, and add a row here when a new
area really needs one.

## Breaking changes (PATENT RULE)

**Mark a breaking change with `!` before the colon, and explain it in a `BREAKING CHANGE: ` footer.**

A change is breaking when an existing install needs manual action: a removed or renamed route, config or env key, a changed
`.env` value, a migration that cannot run on its own, a removed component prop.

```text
feat(table)!: replace the per-page select with the rows menu

BREAKING CHANGE: the `perPageOptions` prop of DataTable is removed; pass
`rows` instead.
```

Write the footer token exactly as `BREAKING CHANGE` (upper-case, with a space): the parser looks for that text in the body, and
it does not recognise the `BREAKING-CHANGE` synonym the spec allows.

## Examples

```text
feat(operator): add bulk activate and deactivate
fix(auth): keep the remember-me cookie after two-factor login
refactor(backend): move table summaries into TableSummaryService
docs(skills): add the conventional-commits skill
build(deps): update laravel/framework to 13.4
chore: ignore the ssl folder
revert: restore the old login layout

Refs: 1f89c07
```

With a body:

```text
feat(table): add saved views and auto refresh to DataTable

- saved views and the refresh interval live in localStorage per table
- the refresh pauses while rows are selected or the tab is hidden
```

Not valid: `Phase 3: settings and dashboard` (no type), `feat: Added settings.` (past tense, capital, period),
`feat (auth): …` (space before the scope), `fix:missing space`, `update stuff` (no type, says nothing).

## Rules of the house

- Commit only when the owner asks. Never add `Co-authored-by` trailers or "Generated with" lines for an AI tool; human co-authors
  stay.
- One logical change per commit, so the type and the changelog line stay true.
- Rewording pushed history rewrites hashes: only on request, after a backup (`git bundle create <file> --all`), and update the
  hashes `CHANGELOG.md` quotes in the same rewrite.

## Verification

- Every header since the last tag parses and lands in the right section:

  ```bash
  php artisan version:bump --dry-run
  ```

- List the headers that break the convention (prints nothing when all are valid):

  ```bash
  git log --format=%s | grep -vE '^(feat|fix|perf|refactor|docs|style|build|test|ci|chore|revert)(\([a-z0-9-]+\))?!?: [^ ]'
  ```
