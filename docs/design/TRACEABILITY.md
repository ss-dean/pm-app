# Design Traceability — Nexus

## Projects (§B)

| Feature | Policy / Rule | Artboard |
|---|---|---|
| Delete in row ⋯ menu | Admin only (`ProjectPolicy::delete`); disabled + `"Admin only"` tooltip for non-Admin | `B1-projects` (`b_projects_profile_suggestion.html`) |
| Delete confirmation modal | Type-to-confirm project key (`Rule::in([$project->key])`), consequence list, danger button | `B2-delete-confirm` (`b_delete_project_confirm.html`) |
| Danger zone card on overview/edit | Admin only (`ProjectPolicy::delete`); disabled + `"Admin only"` tooltip for non-Admin | `B3-overview-draft`, `B3-overview-lite` (`b_project_overview_draft.html`, `b_project_overview_lite_b3b.html`) |

> **Chosen extension note:** Only **§G2 Attention Feed** is in scope.
