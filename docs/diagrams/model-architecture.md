# Room booking model architecture

```mermaid
erDiagram
    BUILDING ||--o{ ROOM : contains
    ROOM ||--o{ BOOKING : has
    USER ||--o{ BOOKING : makes

    BUILDING {
        bigint id PK
        string name
    }

    ROOM {
        bigint id PK
        bigint building_id FK
        string name
        unsigned_integer capacity
    }

    USER {
        bigint id PK
        string name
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

For this exercise, opening hours are fixed constants of 09:00–20:00 every day; a per-day schedule is out of scope. A non-null `cancelled_at` marks a booking that no longer blocks the room. Accessibility and room resources are intentionally omitted.

Seed one building and three users named `example user 1`, `example user 2`, and `example user 3`. Room CRUD assigns rooms to this building; clients do not provide a building ID. Authentication is out of scope; booking creation accepts the user's ID. Preserve booking history by rejecting deletion of a user or room that has bookings.
