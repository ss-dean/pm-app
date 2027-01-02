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
- **Commit SHA:** `bbae0f4`–`d89ea55`

| Date | Agent | Goal | Prompt / tool usage | Files changed | Kept / rejected | Commit SHA |
|---|---|---|---|---|---|---|
| 2026-12-26 | Codex CLI (+ local Stitch artboards) | UI-1b: close remaining Stitch design gaps | Plan/audit + implement + verify prompts; compared local Stitch artboards (Stitch MCP not called) | `resources/views/auth/register.blade.php`, `resources/views/projects/create.blade.php`, `resources/views/projects/edit.blade.php`, `resources/views/projects/index.blade.php`, `resources/views/projects/partials/form.blade.php`, `resources/views/projects/show.blade.php` | Kept: all route names, form fields, JSON contract, Lite copy. Rejected: duplicate enabled/disabled buttons, out-of-scope pages | `d3819e4` |

## Entry 3 — Week 2 (P1) Backlog (§C) & Board (§D)
- **Date:** 2027-01-01
- **Tool:** `agy`
- **Goal:** Implement §C Backlog and §D Board with Enums, domain services, policies, Form Requests, thin controllers, drag-and-drop Blade/Alpine views, demo seeder, and unit/feature tests.
- **Prompt Summary:** Planned Week 2 (P1) via `/planning`, confirmed role matrix (Admin/PM/PO manage backlog; project members move cards & block/unblock; Admin/PM configure WIP limits), priority enum (`Low`/`Medium`/`High`/`Critical`), Draft board guard (`422`), and deferred `sprint_id` to Week 3; implemented full stack and verified with `migrate:fresh --seed`, Pint, `npm run build`, and PHPUnit.
- **Kept / Rejected:** Kept exact `docs/erd.md` table/columns (`backlog_items`, `item_status_histories`), `docs/DESIGN.md` v2.1 tokens, atomic `projects.item_sequence` key generator (`TMP-1`, `TMP-2`...), soft WIP limits with `OVER LIMIT` highlighting, Mon–Fri `WorkingDayCalculator`, and eager loading (`with()`). Deferred `sprint_id` until Week 3; kept Sprints/Bugs/G2/G1/G3/G4 out of scope.
- **Verification:** `php artisan migrate:fresh --seed` passed, `npm run build` passed, `vendor/bin/pint --dirty --format agent` passed, `php artisan test --compact` passed (72 tests, 268 assertions).
- **Commit SHA:** `f1e7ab3`
| 2026-12-26 | — | UI-1 merge resolved via fast-forward | — | — | The base branch (`Week-1`, `5275bab`) already absorbed the UI-1 commits (`045e47c` is an ancestor). `git merge origin/Week-1` on `feature/UI-1-match-stitch-design` fast-forwarded cleanly — no manual conflict resolution was needed on composer.json / composer.lock / docs/AI-LOG.md. | <merge-or-current-sha> |
| 2026-12-26 | Stitch | Complete CRUD: Delete Project UI design | b_delete_project_confirm modal + B1 row menu Delete + B3 danger zone | 1 new artboard + 2 artboard updates + traceability updates | Kept: type-to-confirm key input, Admin-only gate, explicit cascade copy. Rejected: type-nothing-and-click-delete, "archive instead" fallback | `d42e9f2` |
| 2026-12-26 | `agy` | TMP-05: Delete project — complete §B CRUD with confirmation flow | Implemented `DELETE /projects/{project}`, `ProjectController@destroy`, `delete-project-modal.blade.php`, `danger-zone.blade.php`, row `⋯` menu in `projects/index`, `ProjectDeleteTest`, and doc updates | `routes/web.php`, `app/Http/Controllers/ProjectController.php`, `resources/views/projects/partials/delete-project-modal.blade.php`, `resources/views/projects/partials/danger-zone.blade.php`, `resources/views/projects/index.blade.php`, `resources/views/projects/show.blade.php`, `resources/views/projects/edit.blade.php`, `tests/Feature/ProjectDeleteTest.php`, `docs/design/TRACEABILITY.md`, `docs/design/AUDIT.md`, `docs/AI-LOG.md` | Kept: Admin-only `ProjectPolicy::delete`, case-sensitive `Rule::in([$project->key])`, single role-gated button with `"Admin only"` tooltip, verbatim artboard copy. Rejected: widening delete policy to PM per mockup error | `6608eaf` |

## Entry 4 — TMP-06 Working days and blocked cards
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** TODO (`agy` or other)
- **Goal:** Count working days in local time, limit blocker owners to project members, clear blocks on Done.
- **Prompt Summary:** TODO: confirm this matches what was sent. Asked for a failing test per fix, a configurable display timezone, and no schema changes.
- **Files changed:** `BlockBacklogItemRequest`, `BacklogItemService`, `WorkingDayCalculator`, `config/app.php`, tests
- **Kept / Rejected:** TODO
- **Commit SHA:** `278f5ba`

## Entry 5 — TMP-07 Backlog fixes
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** TODO (`agy` or other)
- **Goal:** Fix filtered reordering, errors from array filter values, and assigning non-members.
- **Prompt Summary:** TODO: confirm this matches what was sent. Asked for a failing test per fix; reordered items swap only among their existing positions.
- **Files changed:** `BacklogItemController`, `BoardController`, backlog Form Requests, `BacklogItemService`, tests
- **Kept / Rejected:** TODO
- **Commit SHA:** `c62f374`

## Entry 6 — TMP-08 Draft project status guard
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** TODO (`agy` or other)
- **Goal:** Stop item status changes on Draft projects through create and edit.
- **Prompt Summary:** TODO: confirm this matches what was sent. Asked for a failing test, then the same rule as the board; other edits must still work.
- **Files changed:** backlog Form Requests, `BacklogItemService`, `BacklogCrudTest`
- **Kept / Rejected:** TODO
- **Commit SHA:** `a2f9449`

## Entry 7 — TMP-09 Prevent blocking Done items
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** TODO (`agy` or other)
- **Goal:** Refuse to block a Done item and disable the button.
- **Prompt Summary:** TODO: confirm this matches what was sent. Asked for a failing test, a validation error, and no schema changes.
- **Files changed:** `BlockBacklogItemRequest`, `BacklogItemService`, backlog and board views, tests
- **Kept / Rejected:** TODO
- **Commit SHA:** `2d8e5da`

## Entry 8 — TMP-05 Phone overflow fix after merge
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** TODO (`agy` or other)
- **Goal:** Stop the project list scrolling sideways on phones.
- **Prompt Summary:** TODO: confirm this matches what was sent. Add `relative` to the projects table wrapper and change nothing else.
- **Files changed:** `resources/views/projects/index.blade.php`
- **Kept / Rejected:** TODO
- **Commit SHA:** `ce635c4`

## Entry 9 — TMP-10 README update for Week 2
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** TODO (`agy` or other)
- **Goal:** Bring README.md in line with the Week 2 code.
- **Prompt Summary:** TODO: confirm this matches what was sent. Asked to update README only and describe nothing that is not in the code.
- **Files changed:** `README.md`
- **Kept / Rejected:** TODO
- **Commit SHA:** `a1da549`

## Entry 10 — TMP-11 General "coming soon" labels
- **Date:** 2027-01-02
- **Author:** TODO (committed by ss-dean)
- **Tool:** Codex
- **Goal:** Replace week-specific placeholder text.
- **Prompt Summary:** TODO: confirm this matches what was sent. Changed the tab badges, Sprints placeholder, sidebar tooltips and one test assertion.
- **Files changed:** `app.blade.php`, `tab-bar.blade.php`, `sprints/index.blade.php`, `LiteHidesSprintsTest.php`
- **Kept / Rejected:** TODO
- **Commit SHA:** `ddbe9e0`

## Entry 11 — Week 2 review and prompt drafting
- **Date:** 2027-01-02
- **Author:** TODO
- **Tool:** Claude (web/app chat)
- **Goal:** Test the Week 2 branches against the handout and draft fix prompts.
- **Prompt Summary:** Asked to test the branches, report bugs and missing items, and write prompts and commands.
- **Agent Output:** Reported timezone, blocked-card, membership, filtered-reorder, filter-error, Draft-status and phone-overflow bugs; drafted the TMP-06 to TMP-11 prompts; drafted this log update from git history.
- **Kept / Rejected:** TODO
- **Commit SHA:** none (no code committed by the tool)
