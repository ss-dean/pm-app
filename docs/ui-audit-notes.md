# UI Audit Notes (Stitch Bundle vs. Requirements)

## Scope Decisions
- **Extensions:** Lock **G2 Attention Feed** as the single implemented extension. Exclude **G1 (Risk Log)**, **G3 (Reports)**, and **G4 (Time Logging)** from migrations, routes, and controllers.
- **Design System:** Use `docs/DESIGN.md` (v2.1) as the single token source. Disregard outdated `laravel_pm_design_system.md` values (e.g., old `warning: "#9F6D03"` and "Laravel PM" branding).

## Known Stitch Defects to Clean Up in Blade
1. **Duplicate role-gated buttons:** Static mockups on Projects, Backlog, and Sprints place enabled and disabled buttons side by side. Render one button per action and toggle `disabled` + tooltip via Laravel policy checks.
2. **Stacked specimen/empty states:** Active views include inline empty-state cards or configuration specimens (e.g., Projects list + empty card + config form; Sprints table + empty reference box). Split into proper empty/create/modal states.
3. **Seed & role inconsistencies:** Project keys (`FINCOR`, `TMP`, `RUN`, `OPSINV`, `INTDOC`) and Amira Khalid's role (`PM` vs. `Admin`) vary across artboards. Standardize demo seeders.
4. **Minor clipping & audit drift:** Check `BUG-105` routed-to chip clipping on the Bugs list; treat the verified audit's `PASS` as reference-only where backend rules govern.