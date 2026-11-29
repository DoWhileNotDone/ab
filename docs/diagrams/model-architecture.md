# Room booking model architecture

```mermaid
erDiagram
    BUILDING ||--o{ ROOM : contains
    ROOM ||--o{ BOOKING : has
    USER ||--o{ BOOKING : makes

    BUILDING {
        bigint id PK
        string name
        time opens_at
        time closes_at
    }

    ROOM {
        bigint id PK
        bigint building_id FK
        string name
        unsigned_integer capacity
    }

    USER {
        bigint id PK
    }

    BOOKING {
        bigint id PK
        bigint room_id FK
        bigint user_id FK
        datetime starts_at
        datetime ends_at
        datetime cancelled_at
    }
```

For this exercise, `opens_at` and `closes_at` are the same each day and default to 09:00 and 20:00. They can be constants or building settings according to the agreed single-building scope; a per-day schedule is out of scope. A non-null `cancelled_at` marks a booking that no longer blocks the room. Accessibility and room resources are intentionally omitted.

Keep `USER` minimal in this diagram: use Laravel's existing user model/table if present. A booking is associated with its user; how that user is identified or authenticated is a requirement to clarify.
