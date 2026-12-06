# Room availability API route

```mermaid
flowchart LR
    Client["Client"]
    Route["GET /api/rooms/availability"]
    Query["date, time_from, time_to, max_capacity"]
    Request["Availability Form Request<br/>validate inputs, 15-minute minimum, and opening hours"]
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

- `/api/rooms` and `/api/rooms/{room}` provide room CRUD. New rooms are assigned to the single building; deleting a room with booking history returns 409.
- `POST /api/bookings` creates a booking with `room_id`, `user_id`, `date`, `time_from`, and `time_to` (201 on success).
- `DELETE /api/bookings/{booking}` cancels a booking (200 on success; repeat cancellation also succeeds).
- `/api/users` provides user CRUD endpoints; booking history prevents user deletion (409).
- Do not add `PUT` or `PATCH` booking routes: editing is out of scope.

Availability and booking requests must span at least 15 minutes and remain within 09:00–20:00 in the server's configured timezone. Availability should exclude any room with an active booking satisfying `existing.starts_at < requested.ends_at` and `existing.ends_at > requested.starts_at`. This allows adjacent bookings while excluding true overlaps.
