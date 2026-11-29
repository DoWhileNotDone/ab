# Room availability API route

```mermaid
flowchart LR
    Client["Client"]
    Route["GET /api/rooms/availability"]
    Query["date, time_from, time_to, max_capacity"]
    Request["Availability Form Request<br/>validate inputs and opening hours"]
    Controller["Room availability controller"]
    DB[("Database")]
    Result["Matching rooms<br/>JSON collection (possibly empty)"]
    Error["Validation response"]

    Client --> Route
    Route --> Query
    Query --> Request
    Request -->|valid| Controller
    Request -->|invalid| Error
    Controller -->|"capacity >= max_capacity;<br/>no overlapping active booking"| DB
    DB --> Result
    Result --> Client
```

Example request:

```http
GET /api/rooms/availability?date=2026-11-29&time_from=10:00&time_to=11:30&max_capacity=4
```

Related operations for the exercise:

- `POST /api/bookings` creates a booking for a room and user.
- `DELETE /api/bookings/{booking}` cancels a booking.
- Do not add `PUT` or `PATCH` booking routes: editing is out of scope.

Availability should exclude any room with an active booking satisfying `existing.starts_at < requested.ends_at` and `existing.ends_at > requested.starts_at`. This allows adjacent bookings while excluding true overlaps.
