# AI Session Log

## Entry 1 — Week 1 Stitch Audit, ERD Mapping & Handoff Docs
- **Date:** 2026-12-26
- **Author:** Chhan Raksmey
- **Tool:** Web assistant (pre-`agy` setup)
- **Goal:** Audit all 33 Nexus Stitch artboards and design files against the handout, map the database ERD, and prepare Week 1 handoff docs.
- **Prompt Summary:** Reviewed Stitch screenshots (Auth, Projects, Backlog, Board, Sprints, Bugs, Notifications, Extension reference screens), v2.1 design tokens, and audit docs; checked mismatches and requested handoff files.
- **Agent Output:** Flagged G1/G3/G4 scope bloat, token drift, static-mockup button/empty-state defects, and seed/role inconsistencies; drafted Mermaid ERD and Week 1 files (`AGENTS.md`, `docs/DESIGN.md`, `docs/erd.md`, `docs/ui-audit-notes.md`).
- **Fixes / Rejections:** Rejected G1/G3/G4 implementation scope and outdated `laravel_pm_design_system.md` tokens; enforced `docs/DESIGN.md` v2.1 and backend-policy precedence.

## Entry 2 — TMP-03 Projects CRUD, Profile Suggestion, Lite Sprints Guard & Views
- **Date:** 2026-12-26
- **Tool:** `agy`
- **Goal:** TMP-03 — Implement §B Projects CRUD, profile suggestion engine, Draft/Active workflow, Lite Sprints guard, Blade views from Stitch artboards, demo project seeder, and unit/feature tests.
- **Prompt Summary:** Planned and implemented the `projects` + `project_user` migration, `Profile`/`ProjectStatus`/`Criticality` enums, `Project` model + `User` relations + factories, `ProjectProfileSuggester` and `LiteProjectGuard` services, `ProjectPolicy` updates, Form Requests, `ProjectController`, `SprintController` Week 3 stub, routes, Tailwind `DESIGN.md` v2.1 tokens, Breeze-integrated Blade views (with Alpine live suggestion and single role-gated buttons), `ProjectSeeder`, and unit/feature test suites.
- **Kept / Rejected:** Kept exact `User::ROLE_*` values, `docs/DESIGN.md` v2.1 tokens (`warning: #CA8A04`), single button per role-gated action, and literal `Sprints hidden for Lite profile` copy; rejected duplicate enabled+disabled button pairs, stacked empty-state/specimen cards, `destroy` route exposure, and silent lowercase `key` uppercasing in `StoreProjectRequest` (so `regex:/^[A-Z]{3,6}$/` rejects lowercase keys). Verification commands (`migrate:fresh --seed`, `artisan test`, `pint`) remain pending local `vendor/` and `.env` setup.
- **Commit SHA:** `<PENDING_COMMIT_SHA>`

| Date | Agent | Goal | Prompt / tool usage | Files changed | Kept / rejected | Commit SHA |
|---|---|---|---|---|---|---|
| 2026-12-26 | Codex CLI (+ local Stitch artboards) | UI-1b: close remaining Stitch design gaps | Plan/audit + implement + verify prompts; compared local Stitch artboards (Stitch MCP not called) | `resources/views/auth/register.blade.php`, `resources/views/projects/create.blade.php`, `resources/views/projects/edit.blade.php`, `resources/views/projects/index.blade.php`, `resources/views/projects/partials/form.blade.php`, `resources/views/projects/show.blade.php` | Kept: all route names, form fields, JSON contract, Lite copy. Rejected: duplicate enabled/disabled buttons, out-of-scope pages | `<PENDING_COMMIT_SHA>` |

| 2026-12-26 | — | UI-1 merge resolved via fast-forward | — | — | The base branch (`Week-1`, `5275bab`) already absorbed the UI-1 commits (`045e47c` is an ancestor). `git merge origin/Week-1` on `feature/UI-1-match-stitch-design` fast-forwarded cleanly — no manual conflict resolution was needed on composer.json / composer.lock / docs/AI-LOG.md. | <merge-or-current-sha> |
| 2026-12-26 | Stitch | Complete CRUD: Delete Project UI design | b_delete_project_confirm modal + B1 row menu Delete + B3 danger zone | 1 new artboard + 2 artboard updates + traceability updates | Kept: type-to-confirm key input, Admin-only gate, explicit cascade copy. Rejected: type-nothing-and-click-delete, "archive instead" fallback | <SHA> |
| 2026-12-26 | `agy` | TMP-05: Delete project — complete §B CRUD with confirmation flow | Implemented `DELETE /projects/{project}`, `ProjectController@destroy`, `delete-project-modal.blade.php`, `danger-zone.blade.php`, row `⋯` menu in `projects/index`, `ProjectDeleteTest`, and doc updates | `routes/web.php`, `app/Http/Controllers/ProjectController.php`, `resources/views/projects/partials/delete-project-modal.blade.php`, `resources/views/projects/partials/danger-zone.blade.php`, `resources/views/projects/index.blade.php`, `resources/views/projects/show.blade.php`, `resources/views/projects/edit.blade.php`, `tests/Feature/ProjectDeleteTest.php`, `docs/design/TRACEABILITY.md`, `docs/design/AUDIT.md`, `docs/AI-LOG.md` | Kept: Admin-only `ProjectPolicy::delete`, case-sensitive `Rule::in([$project->key])`, single role-gated button with `"Admin only"` tooltip, verbatim artboard copy. Rejected: widening delete policy to PM per mockup error | `<PENDING_COMMIT_SHA>` |
