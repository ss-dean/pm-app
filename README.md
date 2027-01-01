# Nexus — Project Management System

Group members:
-So Sovandean
-Peou Daluxe
-Lep Mustafa
-Chhan Raksmey

A project management web app built with **Laravel 13, Blade, Tailwind CSS, and Alpine.js** for a 4-week group assignment.

Nexus tracks projects with a suggested delivery profile (**Formal / Lite / Standard**), a **Draft → Active** lifecycle, profile-aware behavior (for example, **Lite** projects hide the Sprints module entirely), a **Backlog** with sequential keys and persistent ordering, and a **Kanban Board** with WIP limits, blocked-card tracking, and Mon–Fri working-day metrics.

> **Status:** Week 1 & Week 2 complete — Users & Roles, Projects (including Admin-only deletion), Backlog, and Kanban Board (WIP limits, blocked cards, status history, Mon–Fri working-day metrics). Sprints, Bugs, and the §G2 Attention Feed extension ship in Weeks 3–4.

---

## Install in 5 commands

**Requirements:** PHP 8.4.1+, Composer, Node 20+, and SQLite (bundled with PHP) or MySQL.

### macOS / Linux / Git Bash

```bash
git clone https://github.com/ss-dean/pm-app.git && cd pm-app
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate:fresh --seed
npm install && npm run build && php artisan serve
```

### Windows PowerShell

```powershell
git clone https://github.com/ss-dean/pm-app.git; cd pm-app
composer install
Copy-Item .env.example .env; php artisan key:generate
New-Item database/database.sqlite -ItemType File -Force; php artisan migrate:fresh --seed
npm install; npm run build; php artisan serve
```

Open **http://localhost:8000**.

**Notes**

- `.env.example` defaults to `DB_CONNECTION=sqlite`; the SQLite file is gitignored, which is why step 4 creates it.
- To use MySQL instead, set `DB_CONNECTION=mysql` and the `DB_*` values in `.env`, then re-run `php artisan migrate:fresh --seed`.
- Shortcut: once `.env` and `database/database.sqlite` exist, `composer run setup` runs install + key + migrate + asset build in one step. Then run `php artisan migrate:fresh --seed` to load demo data, and `php artisan serve` (or `composer run dev` for server + Vite + queue together).
- Front-end changes need `npm run dev` (or `npm run build`). `npm run build` must be re-run after Blade/CSS changes if you're not running the Vite dev server.

---

## Demo logins

Every seeded account uses the password **`password`**.

| Email | Role | Stored `role` value |
|---|---|---|
| `admin@example.com` | Admin | `admin` |
| `pm@example.com` | Project Manager | `project_manager` |
| `po@example.com` | Product Owner | `product_owner` |
| `dev@example.com` | Developer | `developer` |
| `qa@example.com` | QA | `qa` |

Seeded projects (created by `ProjectSeeder` via `ProjectProfileSuggester`):

| Key | Name | Inputs | Suggested profile | Status |
|---|---|---|---|---|
| `TMP` | Treasury Modernization | team 12 · 16 wks · external ✓ · contract ✓ · high | **Formal** | Active |
| `FINCOR` | Core Banking Ledger | team 8 · 12 wks · external ✓ · contract ✓ · high | **Formal** | Draft |
| `OPSINV` | Warehouse Inventory Sync | team 6 · 8 wks · internal · no contract · medium | **Standard** | Active |
| `RUN` | Internal Runbook Refresh | team 3 · 6 wks · internal · no contract · low | **Lite** | Active |

`dev@example.com` and `qa@example.com` are attached as members to `TMP` and `RUN` by `ProjectSeeder`, and `BacklogSeeder` attaches `po@example.com` to `TMP` and seeds epics, stories, tasks, a bug, column WIP limits (`In progress = 2`, `Review = 2`), an intentionally over-limit `In progress` column (3 cards including a blocked card), a reopened card in `Review`, and a `Done` card. Note that there is no screen yet for adding project members.

### Try it (Week 1 & Week 2 walkthrough)

1. Sign in as `pm@example.com`.
2. Open **Projects** — the four seeded projects show their profile and status pills.
3. **Create project** — change team size / duration / customer / contract / criticality and watch the **Suggested profile** card update live (it calls `POST /projects/suggest-profile`).
4. Override the suggested profile via **Change profile** — the saved project records `profile_overridden = true` and the overview shows the override note.
5. Open a **Draft** project (`FINCOR`) and click **Make Active** (moving cards on a Draft project's board is rejected with **HTTP 422**).
6. Open the **Lite** project (`RUN`) — the Sprints tab is absent and the note *"Sprints hidden for Lite profile"* is shown. Visiting `/projects/{id}/sprints` directly returns **HTTP 200** with the disabled empty state.
7. Open **TMP → Backlog** — filter by type, status, priority, epic, assignee, or search; create a new item (assigned the next sequential `TMP-N` key); reorder items; and click an item to view its detail page and status history timeline.
8. Open **TMP → Board** — see the four columns (`To do`, `In progress`, `Review`, `Done`), notice `In progress` showing `3 / 2` (`OVER LIMIT`), drag/move cards across columns, adjust column WIP limits, and block or unblock a card with a reason and blocked owner.
9. Sign in as `admin@example.com` — open a project's **Danger Zone** (or row menu) to test **Admin-only project deletion** by typing the exact project key to confirm.
10. Sign in as `dev@example.com` — only projects they belong to appear, project create/edit/delete and backlog create/edit/delete/reorder actions are restricted, while board card moves and blocking remain available on their projects.

---

## What works right now

### §A — Users, roles & authentication

- Breeze authentication: login, register, logout, password reset, email verification, profile update/delete.
- `users.role` column plus `User::ROLE_*` constants and helpers (`isAdmin()`, `isPm()`, `isProductOwner()`, `isDeveloper()`, `isQa()`, `canCreateProjects()`, `canManageBacklog()`).
- `ProjectPolicy`:
  - `viewAny` — any signed-in user (the list is scoped by `Project::visibleTo()`).
  - `view` — Admin/PM can see all projects; everyone else only projects they own or belong to (`project_user` pivot).
  - `create`, `update`, `activate` — Admin and PM only.
  - `delete` — Admin only (`DELETE /projects/{project}`).
- `BacklogItemPolicy`:
  - `viewAny`, `view`, `moveOnBoard`, `block`, `unblock` — Admin/PM or project members.
  - `create`, `update`, `delete`, `reorderBacklog` — Admin, PM, or Product Owner (scoped to project access).
  - `configureWipLimits` — Admin and PM only.
- Seeders create exactly one demo user per role.

### §B — Projects

- Full CRUD: list, create, show, edit, update, and **Admin-only delete** (`DELETE /projects/{project}` with case-sensitive `confirm_key` validation matching `$project->key`, plus Danger Zone and confirmation modal partials).
- **Profile suggestion** rule, evaluated in order:

  1. **Formal** if `external_customer = yes` **OR** `has_signed_contract = yes` **OR** `criticality = high`
  2. **Lite** if `team_size ≤ 3` **AND** `duration_weeks ≤ 6`
  3. **Standard** otherwise

- `ProjectProfileSuggester::reason()` names the inputs that decided the branch, e.g. `"External customer = yes"`, `"Team 3 ≤ 3 and duration 6 ≤ 6 weeks"`, `"Team 5 > 3"`, `"Duration 8 > 6 weeks"`.
- Projects store both `suggested_profile` and `profile`; a PM override sets `profile_overridden = true` and is shown on the overview.
- New projects always start as **Draft**; **Make Active** is a separate `POST` action and returns `422` if the project is already active.
- **Lite** projects hide the Sprints tab (Blade partial `resources/views/projects/partials/tab-bar.blade.php`) and `/projects/{project}/sprints` returns a **200** disabled empty state instead of a 403/404.
- Keys are 3–6 uppercase characters (`^[A-Z]{3,6}$`) and unique.
- There is no screen yet for adding project members (`project_user` memberships are currently populated by seeders and project creation).
- **Landing page** at `/` for guests, redirecting authenticated users to `/projects`.
- **Sidebar + topbar app shell** (replacing the default Breeze top navigation) and Stitch-matched styling using the token set in `tailwind.config.js` and artboards in `docs/design/screens/`.

### §C — Backlog

- Backlog items (`BacklogItem`) support types (`Epic`, `Story`, `Task`, `Bug`), priorities (`Low`, `Medium`, `High`, `Critical`), statuses (`To do`, `In progress`, `Review`, `Done`), optional parent `epic_id`, story points, description, acceptance criteria, and assignee.
- Sequential per-project keys (`TMP-1`, `TMP-2`, …) generated atomically by `BacklogItemKeyGenerator` via `projects.item_sequence` — deleted item keys are never reused.
- Filtering on the Backlog page by type, status, priority, epic, assignee (including `unassigned`), and key/title search.
- Persistent backlog ordering (`POST /projects/{project}/backlog/reorder`) for Admin/PM/PO.
- Item detail view (`/projects/{project}/backlog/{backlogItem}`) displaying item fields, blocked status, and the `ItemStatusHistory` audit timeline.

### §D — Kanban Board, WIP limits & Blocked cards

- Four fixed board columns (`To do`, `In progress`, `Review`, `Done`) managed by `BoardColumnService` (default WIP limits: `In progress = 3`, `Review = 2`, `To do` and `Done` unlimited).
- Admin/PM can update column WIP limits (`PUT /projects/{project}/board/wip-limits`). Columns display `count / wip_limit` with `AT LIMIT` and soft-warning `OVER LIMIT` badges (moves are permitted even when a column exceeds its WIP limit).
- Board card moves (`POST /projects/{project}/board/move`) are blocked on Draft projects (`422`), persist column ordering, update `column_entered_at`, set `started_at` once on first move to `In progress`, set `done_at` on `Done`, clear `done_at` and increment `reopened_count` when moved out of `Done`, and record `ItemStatusHistory`.
- Blocking and unblocking (`POST` / `DELETE /projects/{project}/backlog/{backlogItem}/block`) track `blocked_reason`, `blocked_owner_id`, and `blocked_since` (auto-cleared when an item moves to `Done`).
- `WorkingDayCalculator` computes Mon–Fri working-day card age (`cardAgeInWorkingDays`) and blocked duration (`daysBlockedInWorkingDays`) in `app.display_timezone` (default `Asia/Phnom_Penh`).

### Not implemented yet

- Project member management screen (no UI yet for adding or removing project members).
- Sprints lifecycle (`planned → active → completed`, overlap guard, start checklist, completion rollover) — Week 3 (`/projects/{project}/sprints` currently renders a placeholder for non-Lite projects).
- Dedicated Bug reports module, pre-save recipient preview, and Notifications — Week 3 (`Bug` is available as a backlog item type, while the dedicated Bugs tab is disabled in `tab-bar.blade.php`).
- §G extension: **G2 Attention Feed only** (blocked > 3 working days, WIP limit exceeded, open S1 bugs) — Weeks 3–4. G1 (Risk log), G3 (Burndown/Velocity), and G4 (Time logging) are intentionally excluded from routes, migrations, and controllers.

---

## Routes

All project, backlog, and board routes are inside `auth` middleware.

| Method | URI | Name | Access |
|---|---|---|---|
| GET | `/projects` | `projects.index` | Any signed-in user (list scoped) |
| GET | `/projects/create` | `projects.create` | Admin / PM |
| POST | `/projects/suggest-profile` | `projects.suggest` | Admin / PM (JSON) |
| POST | `/projects` | `projects.store` | Admin / PM |
| GET | `/projects/{project}` | `projects.show` | Owner, member, Admin, PM |
| GET | `/projects/{project}/edit` | `projects.edit` | Admin / PM |
| PUT | `/projects/{project}` | `projects.update` | Admin / PM |
| DELETE | `/projects/{project}` | `projects.destroy` | Admin only (`confirm_key` required) |
| POST | `/projects/{project}/activate` | `projects.activate` | Admin / PM |
| GET | `/projects/{project}/sprints` | `projects.sprints` | Any viewer; **Lite → 200 disabled view** |
| GET | `/projects/{project}/backlog` | `projects.backlog.index` | Owner, member, Admin, PM |
| POST | `/projects/{project}/backlog` | `projects.backlog.store` | Admin / PM / PO (with project access) |
| POST | `/projects/{project}/backlog/reorder` | `projects.backlog.reorder` | Admin / PM / PO (with project access) |
| GET | `/projects/{project}/backlog/{backlogItem}` | `projects.backlog.show` | Owner, member, Admin, PM |
| PUT | `/projects/{project}/backlog/{backlogItem}` | `projects.backlog.update` | Admin / PM / PO (with project access) |
| DELETE | `/projects/{project}/backlog/{backlogItem}` | `projects.backlog.destroy` | Admin / PM / PO (with project access) |
| POST | `/projects/{project}/backlog/{backlogItem}/block` | `projects.backlog.block` | Owner, member, Admin, PM |
| DELETE | `/projects/{project}/backlog/{backlogItem}/block` | `projects.backlog.unblock` | Owner, member, Admin, PM |
| GET | `/projects/{project}/board` | `projects.board.index` | Owner, member, Admin, PM |
| POST | `/projects/{project}/board/move` | `projects.board.move` | Owner, member, Admin, PM (JSON; 422 on Draft) |
| PUT | `/projects/{project}/board/wip-limits` | `projects.board.wip-limits.update` | Admin / PM |

Breeze provides `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/verify-email`, `/confirm-password`, `/profile`, and `POST /logout`.

`POST /projects/suggest-profile` accepts `team_size`, `duration_weeks`, `external_customer`, `has_signed_contract`, `criticality` and returns:

```json
{ "profile": "lite", "label": "Lite", "reason": "Team 3 ≤ 3 and duration 6 ≤ 6 weeks" }
```

---

## Testing & code style

```bash
php artisan test          # unit + feature suite
./vendor/bin/pint         # format before every PR (Windows: .\vendor\bin\pint.bat)
```

Test suites currently in the repo:

| File | Covers |
|---|---|
| `tests/Unit/ProjectProfileSuggesterTest.php` | All 8 truth-table rows of the 3-branch rule + exact `reason()` strings |
| `tests/Unit/WorkingDayCalculatorTest.php` | Mon–Fri working-day calculation, weekend exclusion, card age, blocked days, display timezone |
| `tests/Feature/ProjectCrudTest.php` | Guest redirect, Developer forbidden from create/store, PM creates draft, PM override, Draft→Active, 422 on re-activate, Developer/QA list scoping, key validation |
| `tests/Feature/ProjectDeleteTest.php` | Admin-only project deletion, non-Admin 403 checks, case-sensitive `confirm_key` validation |
| `tests/Feature/LiteHidesSprintsTest.php` | Lite overview has no Sprints tab link; `/sprints` → 200 disabled view; Standard still renders the tab and route |
| `tests/Feature/BacklogCrudTest.php` | Backlog access scoping, sequential non-reused keys, role permissions, filtering, reorder persistence, item detail & history |
| `tests/Feature/BoardTest.php` | 4-column board rendering, `OVER LIMIT` WIP state, card move transitions (`started_at`, `done_at`, `reopened_count`), Draft 422 guard, WIP limit updates, block/unblock |
| `tests/Feature/Auth/*`, `ProfileTest.php` | Breeze auth and profile flows from §A |

Useful commands:

```bash
php artisan migrate:fresh --seed    # rebuild DB with the 5 users + 4 demo projects + TMP backlog/board data
php artisan route:list              # verify route order (create/suggest before {project})
```

---

## Project structure

```
app/
├── Enums/                  BacklogItemPriority, BacklogItemStatus, BacklogItemType, Criticality, Profile, ProjectStatus
├── Http/
│   ├── Controllers/        ProjectController, BacklogItemController, BoardController, SprintController (stub), ProfileController, Auth/
│   └── Requests/           StoreProjectRequest, UpdateProjectRequest, SuggestProfileRequest, StoreBacklogItemRequest, UpdateBacklogItemRequest, ReorderBacklogItemsRequest, BlockBacklogItemRequest, MoveBoardCardRequest, UpdateWipLimitsRequest
├── Models/                 User, Project, BacklogItem, BoardColumn, ItemStatusHistory
├── Policies/               ProjectPolicy, BacklogItemPolicy
└── Services/               ProjectProfileSuggester, LiteProjectGuard, BacklogItemKeyGenerator, BacklogItemService, BoardColumnService, WorkingDayCalculator

database/
├── migrations/             users (+ role), projects (+ item_sequence) + project_user, board_columns, backlog_items, item_status_histories
├── factories/              UserFactory, ProjectFactory, BacklogItemFactory, BoardColumnFactory, ItemStatusHistoryFactory
└── seeders/                DatabaseSeeder (5 role users), ProjectSeeder (4 demo projects), BacklogSeeder (TMP backlog & WIP limits)

resources/
├── css/, js/               Tailwind + Alpine entry points
└── views/
    ├── backlog/            index, show
    ├── board/              index
    ├── projects/           index, create, show, edit, partials/{danger-zone,delete-project-modal,form,tab-bar}
    └── sprints/            index (placeholder), lite-disabled

docs/
├── design/
│   ├── AUDIT.md            Design→backend reconciliation audit
│   ├── TRACEABILITY.md     Feature-to-policy-to-artboard traceability matrix
│   └── screens/            Stitch HTML artboards
├── erd.md                  Database ERD (Mermaid)
├── AI-LOG.md               AI session log (handout §4)
└── retros.md               Weekly retro notes

tests/                      Unit + Feature suites
AGENTS.md                   Rules for the Antigravity CLI agent (`agy`)
```

---

## Design & documentation

| File | Purpose |
|---|---|
| `docs/erd.md` | Mermaid ERD for the full app (users, projects, sprints, backlog items, histories, bug reports, notifications). |
| `docs/design/AUDIT.md` | Notes on where Stitch mockups are audited against backend policy (e.g. Admin-only project deletion). |
| `docs/design/TRACEABILITY.md` | Feature-to-policy-to-artboard traceability matrix and chosen extension scope (§G2). |
| `docs/design/screens/*.html` | Stitch artboards across landing, auth, projects (`b_*`), backlog (`c_backlog`), board (`d_*`), and sprints (`e_*`). |
| `AGENTS.md` | Stack, scope, coding rules, ticket workflow, and Laravel Boost guidelines for `agy`. |
| `docs/AI-LOG.md` | Goal, prompt summary, output, and kept/rejected items for every AI session. |
| `docs/retros.md` | Weekly retro notes and action items. |

Tailwind tokens live in `tailwind.config.js` (`bg-page`, `surface`, `primary`, `teal`, `success`, `warning`, `danger`, etc.). Fonts are **Inter** and **JetBrains Mono**. The warning color is **`#CA8A04`** — do not substitute `#9F6D03`.

---

## AI workflow

This project is built with the **Antigravity CLI (`agy`)** plus **Laravel Boost**:

- One ticket per session, on a feature branch. Never push to `main`.
- Start large tasks with `/planning`; review the plan before code.
- Review every change with `/diff`; run `php artisan test` yourself before committing.
- Commit messages start with the ticket ID (`TMP-03: ...`).
- Every PR needs one teammate review.
- Every AI session is logged in `docs/AI-LOG.md` (at least 3 entries per person per week).
- `AGENTS.md` at the repo root holds the rules both `agy` and Boost read. Project rules take precedence over Boost's generated guidelines.

---

## Roadmap

| Week | Scope | Status |
|---|---|---|
| **1** | §A Users/roles, §B Projects CRUD + profile suggestion + Draft/Active + Lite hides Sprints | ✅ Done |
| **2** | §C Backlog (types, sequential keys, reorder persistence), §D Board (WIP limits, history, Mon–Fri age, blocked reason/owner/days), Admin-only project deletion | ✅ Done |
| **3** | §E Sprints (planned → active → completed, overlap guard, start checklist, completion rollover), §F Bug routing + pre-save recipient preview + notifications, start §G2 | ⏳ Next |
| **4** | Finish §G2 Attention Feed, ≥ 25 automated tests, Pint cleanup, README, `v1.0-submission` tag, demo rehearsal | Planned |

**Scope reminder:** one extension only — **G2 Attention Feed**. G1 Risk Log, G3 Burndown/Velocity, and G4 Time Logging remain design references and must not appear in migrations, routes, or controllers.

---

## Team workflow

- Use the project board (GitHub Projects / Trello) with tickets and acceptance criteria.
- Ticket IDs follow the existing convention: `SETUP-1`, `DOC-1`, `TMP-03`, …
- Rotate team roles weekly: Scrum Master, Tech Lead, Backend, Frontend, QA.
- Weekly retro in `docs/retros.md` — what went well, what to improve, one action.
- Tag the submission `v1.0-submission` after Week 4.

---

Built with [Laravel](https://laravel.com) · Blade · Tailwind CSS · Alpine.js · SQLite/MySQL
