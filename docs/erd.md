# Entity Relationship Diagram

Generated directly from `database/migrations/*.php`.

```mermaid
erDiagram
    users ||--o{ projects : "owns (owner_id)"
    users ||--o{ project_user : "member of"
    projects ||--o{ project_user : "has members"
    projects ||--o{ board_columns : "configures"
    projects ||--o{ backlog_items : "contains"
    backlog_items ||--o{ backlog_items : "epic_id"
    users ||--o{ backlog_items : "assigned (assignee_id)"
    users ||--o{ backlog_items : "blocked owner (blocked_owner_id)"
    backlog_items ||--o{ item_status_histories : "tracks status"
    users ||--o{ item_status_histories : "changed_by"
    users ||--o{ sessions : "user_id"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        string role "default developer"
        string remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    projects {
        bigint id PK
        string key UK "len 6"
        string name
        text objective "nullable"
        smallint team_size "unsigned"
        smallint duration_weeks "unsigned"
        boolean external_customer "default false"
        boolean has_signed_contract "default false"
        string criticality "len 10, default low"
        string suggested_profile "len 12"
        string profile "len 12"
        boolean profile_overridden "default false"
        string status "len 12, default draft"
        bigint owner_id FK "users.id"
        int item_sequence "unsigned, default 0"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    project_user {
        bigint id PK
        bigint project_id FK "projects.id, UK(project_id, user_id)"
        bigint user_id FK "users.id, UK(project_id, user_id)"
        string project_role "nullable, default member"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    board_columns {
        bigint id PK
        bigint project_id FK "projects.id, UK(project_id, status)"
        string status "len 20, UK(project_id, status)"
        smallint wip_limit "unsigned, nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    backlog_items {
        bigint id PK
        bigint project_id FK "projects.id"
        bigint epic_id FK "backlog_items.id, nullable"
        string key UK "len 20"
        string type "len 16"
        string title
        text description "nullable"
        text acceptance_criteria "nullable"
        smallint story_points "unsigned, nullable"
        string priority "len 12, default medium"
        bigint assignee_id FK "users.id, nullable"
        string status "len 20, default todo"
        int position "unsigned, default 0"
        timestamp column_entered_at
        timestamp started_at "nullable"
        timestamp done_at "nullable"
        int reopened_count "unsigned, default 0"
        string blocked_reason "nullable"
        bigint blocked_owner_id FK "users.id, nullable"
        timestamp blocked_since "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    item_status_histories {
        bigint id PK
        bigint backlog_item_id FK "backlog_items.id"
        string from_status "len 20, nullable"
        string to_status "len 20"
        bigint changed_by FK "users.id, nullable"
        string note "nullable"
        timestamp changed_at
    }

    password_reset_tokens {
        string email PK
        string token
        timestamp created_at "nullable"
    }

    sessions {
        string id PK
        bigint user_id "nullable, indexed"
        string ip_address "len 45, nullable"
        text user_agent "nullable"
        longtext payload
        int last_activity
    }

    cache {
        string key PK
        mediumtext value
        bigint expiration
    }

    cache_locks {
        string key PK
        string owner
        bigint expiration
    }

    jobs {
        bigint id PK
        string queue
        longtext payload
        smallint attempts "unsigned"
        int reserved_at "unsigned, nullable"
        int available_at "unsigned"
        int created_at "unsigned"
    }

    job_batches {
        string id PK
        string name
        int total_jobs
        int pending_jobs
        int failed_jobs
        longtext failed_job_ids
        mediumtext options "nullable"
        int cancelled_at "nullable"
        int created_at
        int finished_at "nullable"
    }

    failed_jobs {
        bigint id PK
        string uuid UK
        string connection
        string queue
        longtext payload
        longtext exception
        timestamp failed_at
    }
```
