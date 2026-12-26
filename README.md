# Nexus — Project Management System

Group members:
-So Sovandean
-Peou Daluxe
-Lep Mustafa
-Chhan Raksmey

A project management web app built with **Laravel 13, Blade, Tailwind CSS, and Alpine.js** for a 4-week group assignment.

Nexus tracks projects with a suggested delivery profile (**Formal / Lite / Standard**), a **Draft → Active** lifecycle, and profile-aware behavior — for example, **Lite** projects hide the Sprints module entirely.

> **Status:** Week 1 checkpoint complete (Users & Roles + Projects) + **UI-1 frontend pass** — landing page, sidebar shell, and Stitch-matched restyling of auth and Projects views. Backlog, Board, Sprints, Bugs, and the Attention Feed extension ship in Weeks 2–4.
> Backlog, Board, Sprints, Bugs, and the Attention Feed extension ship in Weeks 2–4.

---

## Install in 5 commands

**Requirements:** PHP 8.3+ (8.4 recommended), Composer, Node 20+, and SQLite (bundled with PHP) or MySQL.

### macOS / Linux / Git Bash

```bash
git clone -b Week-1 https://github.com/ss-dean/pm-app.git && cd pm-app
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate:fresh --seed
npm install && npm run build && php artisan serve
```

### Windows PowerShell

```powershell
git clone -b Week-1 https://github.com/ss-dean/pm-app.git; cd pm-app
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

`dev@example.com` and `qa@example.com` are attached as members to `TMP` and `RUN` so the membership-scoped project list can be demonstrated.

### Try it (Week 1 checkpoint)

1. Sign in as `pm@example.com`.
2. Open **Projects** — the four seeded projects show their profile and status pills.
3. **Create project** — change team size / duration / customer / contract / criticality and watch the **Suggested profile** card update live (it calls `POST /projects/suggest-profile`).
4. Override the suggested profile via **Change profile** — the saved project records `profile_overridden = true` and the overview shows the override note.
5. Open a **Draft** project (`FINCOR`) and click **Make Active**.
6. Open the **Lite** project (`RUN`) — the Sprints tab is absent and the note *"Sprints hidden for Lite profile"* is shown. Visiting `/projects/{id}/sprints` directly returns **HTTP 200** with the disabled empty state.
7. Sign in as `dev@example.com` — only projects they belong to appear, and the create/edit actions are disabled.

---

## What works right now

### §A — Users, roles & authentication

- Breeze authentication: login, register, logout, password reset, email verification, profile update/delete.
- `users.role` column plus `User::ROLE_*` constants and helpers (`isAdmin()`, `isPm()`, `isProductOwner()`, `isDeveloper()`, `isQa()`, `canCreateProjects()`).
- `ProjectPolicy`:
  - `viewAny` — any signed-in user (the list is scoped by `Project::visibleTo()`).
  - `view` — Admin/PM can see all projects; everyone else only projects they own or belong to (`project_user` pivot).
  - `create`, `update`, `activate` — Admin and PM only.
  - `delete` — Admin only (defined, not exposed as a route yet).
- Seeders create exactly one demo user per role.

### §B — Projects

- Full CRUD: list, create, show, edit, update.
- **Profile suggestion** rule, evaluated in order:

  1. **Formal** if `external_customer = yes` **OR** `has_signed_contract = yes` **OR** `criticality = high`
  2. **Lite** if `team_size ≤ 3` **AND** `duration_weeks ≤ 6`
  3. **Standard** otherwise

- `ProjectProfileSuggester::reason()` names the inputs that decided the branch, e.g. `"External customer = yes"`, `"Team 3 ≤ 3 and duration 6 ≤ 6 weeks"`, `"Team 5 > 3"`, `"Duration 8 > 6 weeks"`.
- Projects store both `suggested_profile` and `profile`; a PM override sets `profile_overridden = true` and is shown on the overview.
- New projects always start as **Draft**; **Make Active** is a separate `POST` action and returns `422` if the project is already active.
- **Lite** projects hide the Sprints tab (Blade partial `resources/views/projects/partials/tab-bar.blade.php`) and `/projects/{project}/sprints` returns a **200** disabled empty state instead of a 403/404.
- Keys are 3–6 uppercase characters (`^[A-Z]{3,6}$`) and unique.
- Views converted from the Stitch artboards in `docs/design/screens/` using `docs/DESIGN.md` v2.1 tokens (Inter / JetBrains Mono, warning `#CA8A04`).
- **Landing page** at `/` for guests, redirecting authenticated users to `/projects`
- **Sidebar + topbar app shell** (replacing the default Breeze top navigation)
- **Stitch-matched styling** across auth and Projects views using the full `docs/DESIGN.md` token set in `tailwind.config.js`

### Not implemented yet

- Backlog, Board, Sprints lifecycle, Bug reports, Notifications — Weeks 2–3.
- §G extension: **G2 Attention Feed only** (blocked > 3 working days, WIP limit exceeded, open S1 bugs). G1 (Risk log), G3 (Burndown/Velocity), G4 (Time logging) are intentionally excluded from routes, migrations, and controllers.
- `/projects/{project}/sprints` currently renders a placeholder ("Sprints — coming in Week 3") for non-Lite projects.

---

## Routes

All project routes are inside `auth` middleware.

| Method | URI | Name | Access |
|---|---|---|---|
| GET | `/projects` | `projects.index` | Any signed-in user (list scoped) |
| GET | `/projects/create` | `projects.create` | Admin / PM |
| POST | `/projects/suggest-profile` | `projects.suggest` | Admin / PM (JSON) |
| POST | `/projects` | `projects.store` | Admin / PM |
| GET | `/projects/{project}` | `projects.show` | Owner, member, Admin, PM |
| GET | `/projects/{project}/edit` | `projects.edit` | Admin / PM |
| PUT | `/projects/{project}` | `projects.update` | Admin / PM |
| POST | `/projects/{project}/activate` | `projects.activate` | Admin / PM |
| GET | `/projects/{project}/sprints` | `projects.sprints` | Any viewer; **Lite → 200 disabled view** |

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
| `tests/Feature/ProjectCrudTest.php` | Guest redirect, Developer forbidden from create/store, PM creates draft, PM override, Draft→Active, 422 on re-activate, Developer/QA list scoping, key validation |
| `tests/Feature/LiteHidesSprintsTest.php` | Lite overview has no Sprints tab link; `/sprints` → 200 disabled view; Standard still renders the tab and route |
| `tests/Feature/Auth/*`, `ProfileTest.php` | Breeze auth and profile flows from §A |

Useful commands:

```bash
php artisan migrate:fresh --seed    # rebuild DB with the 5 users + 4 demo projects
php artisan route:list              # verify route order (create/suggest before {project})
```

---

## Project structure

```
app/
├── Enums/                  Profile, ProjectStatus, Criticality
├── Http/
│   ├── Controllers/        ProjectController, SprintController (stub), ProfileController, Auth/
│   └── Requests/           StoreProjectRequest, UpdateProjectRequest, SuggestProfileRequest
├── Models/                 User, Project
├── Policies/               ProjectPolicy
└── Services/               ProjectProfileSuggester, LiteProjectGuard

database/
├── migrations/             users (+ role), projects + project_user
├── factories/              UserFactory, ProjectFactory
└── seeders/                DatabaseSeeder (5 role users), ProjectSeeder (4 demo projects)

resources/
├── css/, js/               Tailwind + Alpine entry points
└── views/
    ├── projects/           index, create, show, edit, partials/tab-bar
    └── sprints/            index (placeholder), lite-disabled

docs/
├── DESIGN.md               Design system v2.1 (tokens, pills, typography)
├── erd.md                  Database ERD (Mermaid)
├── ui-audit-notes.md       Design→backend reconciliation rules
├── design/screens/         7 Stitch artboards for the Projects slice
├── AI-LOG.md               AI session log (handout §4)
└── retros.md               Weekly retro notes

tests/                      Unit + Feature suites
AGENTS.md                   Rules for the Antigravity CLI agent (`agy`)
```

---

## Design & documentation

| File | Purpose |
|---|---|
| `docs/DESIGN.md` | Single source of truth for colors, typography, spacing, pill mappings, and states. Light mode only. |
| `docs/erd.md` | Mermaid ERD for the full app (users, projects, sprints, backlog items, histories, bug reports, notifications). |
| `docs/ui-audit-notes.md` | Notes on where the Stitch mockups are followed and where backend policy overrides them. |
| `docs/design/screens/*.html` | Stitch artboards used to build the Projects views: `b_projects_profile_suggestion`, `b_create_project_{formal,lite,standard}`, `b_project_overview_{draft,lite_b3b}`, `b_lite_sprints_disabled_b3c`. |
| `AGENTS.md` | Stack, scope, coding rules, ticket workflow, and Laravel Boost guidelines for `agy`. |
| `docs/AI-LOG.md` | Goal, prompt summary, output, and kept/rejected items for every AI session. |
| `docs/retros.md` | Week 1 retro and the one action carried into Week 2. |

Tailwind tokens live in `tailwind.config.js` (`bg-page`, `surface`, `primary`, `teal`, `success`, `warning`, `danger`, etc.) and are copied from `docs/DESIGN.md`. Fonts are **Inter** and **JetBrains Mono**. The warning color is **`#CA8A04`** — do not substitute `#9F6D03`.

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
| **2** | §C Backlog (types, reorder persistence), §D Board (WIP, history, Mon–Fri age, blocked reason/owner/days), eager-loaded queries | ⏳ Next |
| **3** | §E Sprints (planned → active → completed, overlap guard, start checklist, completion rollover), §F Bug routing + pre-save recipient preview + notifications, start §G2 | Planned |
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
