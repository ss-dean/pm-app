# Nexus Database ERD

```mermaid
erDiagram
    users ||--o{ project_user : member_of
    projects ||--o{ project_user : has
    projects ||--o{ sprints : owns
    projects ||--o{ backlog_items : contains
    projects ||--o{ bug_reports : tracks
    projects ||--o{ notifications : scopes
    sprints ||--o{ backlog_items : schedules
    backlog_items ||--o{ backlog_items : epic_children
    backlog_items ||--o{ item_status_histories : audits
    backlog_items ||--o{ bug_reports : relates_to
    users ||--o{ backlog_items : assigned
    users ||--o{ backlog_items : blocked_owner

    users {
        bigint id PK
        string name
        string email UK
        string role
        timestamp last_active_at
    }
    project_user {
        bigint project_id FK
        bigint user_id FK
        string project_role
    }
    projects {
        bigint id PK
        string key UK
        string name
        text objective
        int team_size
        int duration_weeks
        boolean external_customer
        boolean has_signed_contract
        string criticality
        string suggested_profile
        string profile
        boolean profile_overridden
        string status
        bigint owner_id FK
    }
    sprints {
        bigint id PK
        bigint project_id FK
        string name
        text goal
        date starts_on
        date ends_on
        string status
        int capacity_points
        text over_capacity_note
        timestamp completed_at
    }
    backlog_items {
        bigint id PK
        bigint project_id FK
        bigint sprint_id FK
        bigint epic_id FK
        string key
        string type
        string title
        text description
        text acceptance_criteria
        int story_points
        string priority
        bigint assignee_id FK
        string status
        int position
        timestamp column_entered_at
        timestamp started_at
        timestamp done_at
        int reopened_count
        string blocked_reason
        bigint blocked_owner_id FK
        timestamp blocked_since
    }
    item_status_histories {
        bigint id PK
        bigint backlog_item_id FK
        string from_status
        string to_status
        bigint changed_by FK
        string note
        timestamp changed_at
    }
    bug_reports {
        bigint id PK
        bigint project_id FK
        bigint backlog_item_id FK
        bigint sprint_id FK
        bigint reporter_id FK
        bigint assignee_id FK
        string key
        string title
        string severity
        string where_found
        text steps_to_reproduce
        text expected_result
        text actual_result
        string status
        string routing_target
        timestamp plan_within_one_day_flagged_at
    }
    notifications {
        uuid id PK
        bigint user_id FK
        bigint project_id FK
        string type
        string title
        text body
        string target_url
        timestamp read_at
    }
```

## Notes
- **G2 Attention Feed:** Computed from queries/services over `backlog_items` (blocked > 3 Mon–Fri working days), `sprints` (WIP limit exceeded), and `bug_reports` (open S1 bugs). Add a `resolved_at` column/table only if persistent dismissal is required.
- **Working-Day Math:** Calculate card age and blocked duration in Mon–Fri working days inside a domain helper so Board and Attention Feed agree.