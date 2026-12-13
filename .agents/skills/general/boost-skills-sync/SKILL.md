---
name: boost-skills-sync
description: "Update and reconcile the Laravel Boost skills this project took over (grouped under .agents/skills/<group>/) with what the installed packages ship now. Use after composer update or npm update of a package that ships Boost skills (laravel/boost, horizon, telescope, wayfinder, @inertiajs/svelte, laravel-echo), when a new upstream skill appears, when adding, moving or editing a Boost-origin skill, or when asked to refresh, update, sync or reconcile skills. Triggers: boost:update, update skills, sync skills, reconcile, upstream skill, new skill, manifest.json."
---

# Boost skills sync

Boost used to write its skills flat into `.agents/skills/<name>` and overwrite them on every `boost:update`.
This project took them over: they live in category folders with project edits (paths such as
`@/frontend/wayfinder/actions`), and `boost.json` tracks no skills (`"skills": []`), so `boost:update` (also run by
`composer update`) leaves `.agents/skills` alone. Upstream changes come in only through this skill.

`boost.json` is git-ignored, so each checkout has its own. In a fresh checkout, run `boost:install` without the
"Agent Skills" feature (or set `"skills": []` afterwards and delete any flat `.agents/skills/<name>` it wrote).

## Files

| Path | What it is |
|---|---|
| `manifest.json` | `skills`: each Boost-origin skill → its group folder. `ignored`: upstream skills we chose not to use. |
| `upstream/<name>/` | Pristine copy of each skill as Boost rendered it at the last sync: the merge base. Never edit it by hand. |
| `scripts/sync.php` | `status` and `merge`. Renders the current upstream skills with Boost's own `SkillComposer` and `SkillWriter` into `storage/framework/boost-skills-sync/` (removed afterwards). |

Group folders: `code-style`, `starter-kit` (project skills, never from Boost), `frontend`, `general`,
`debugging`, `devops`. A skill's ID is its folder name, so names stay unique across groups and Boost-origin
skills keep their upstream name (Boost guidelines in `AGENTS.md` refer to them by it).

## Procedure

1. Run from the project root:

   ```sh
   php .agents/skills/general/boost-skills-sync/scripts/sync.php status
   ```

   | Line | Meaning | What to do |
   |---|---|---|
   | `OK` | upstream unchanged; `(local edits: …)` lists our deviations | nothing |
   | `UPDATE` | upstream changed the listed files | run `merge` |
   | `ADD` | in `manifest.json` but no project copy yet | run `merge` |
   | `NEW` | an installed package ships a skill the manifest does not know | add it to `skills` with a group, or to `ignored` |
   | `GONE` | no installed package ships it any more | delete the folder and its `upstream/` copy and manifest entry, or keep it as a project skill |

2. Merge:

   ```sh
   php .agents/skills/general/boost-skills-sync/scripts/sync.php merge
   ```

   Per file: unchanged upstream is skipped; untouched locally is replaced by upstream; edited on both sides
   goes through `git merge-file` (labels `project`, `last-sync`, `upstream`). The snapshot in `upstream/` is
   refreshed afterwards. Exit code 1 means conflict markers are left.

3. Resolve every `<<<<<<<` block: keep upstream's new guidance, reapply the project rules below.

4. Review `git diff .agents` and commit the group folders, `upstream/` and `manifest.json` together.

## Project rules to reapply in Boost-origin skills

Keep local edits to what is wrong for this project; everything else stays as upstream wrote it, so merges
stay clean.

- Pages: `resources/frontend/pages` (app pages) and `modules/<Module>/views` (module pages), never
  `resources/js/Pages`.
- Wayfinder imports: `@/frontend/wayfinder/actions/...`, `@/frontend/wayfinder/routes/...`, `@/frontend/wayfinder/wayfinder`.
- Where a Boost skill disagrees with a project skill on conventions, the project skill wins (`code-style`
  and `starter-kit` groups); fix the Boost skill only when it states a wrong path or command.

## Verification

```sh
php .agents/skills/general/boost-skills-sync/scripts/sync.php status   # every line OK, no NEW or GONE
grep -rn '<<<<<<<' .agents/skills                                     # no output
php artisan boost:update --no-discover --no-interaction                 # must not recreate flat .agents/skills/<name>
```
