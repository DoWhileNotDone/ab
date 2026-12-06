# Practice exercise plan: building room bookings

Use this exercise to practise clarifying requirements, designing a small Laravel API, and implementing behavior incrementally with tests. Work through the plan in order and explain assumptions as you go.

## Exercise brief

A building has many rooms. A user can book a room for a time period. The building is open every day from **09:00 to 20:00**. Each room has a capacity. A room cannot have overlapping active bookings. A booking can be cancelled, but cannot be edited.
Bookings must last at least **15 minutes**.

Provide an API route that lets a user check availability by supplying a date, start time, end time, and minimum capacity. It returns rooms that are free for the entire requested period, meet the capacity requirement, and fall within the building's opening hours.

For this first version, assume there is one building and use the server's configured timezone. Authentication is out of scope: seed three users named `example user 1`, `example user 2`, and `example user 3`, and provide CRUD endpoints for users. Booking creation identifies the user by ID.
Provide CRUD endpoints for rooms; create rooms in the single building without accepting a building ID from the client.

Do not consider accessibility, room resources, variable opening hours, or editing bookings.

## Acceptance criteria

- Rooms belong to a building and have a positive capacity.
- A booking belongs to one room and one user and has a start and end date-time.
- A room is unavailable when an active booking overlaps the requested period. Adjacent bookings are allowed: one may end exactly when the next begins.
- Cancelled bookings do not block availability or a new booking.
- A booking must have a valid, increasing time range and fit inside 09:00–20:00 on the given date.
- A booking or availability request must cover at least 15 minutes.
- Availability accepts `date`, `time_from`, `time_to`, and `max_capacity`, and returns only rooms that satisfy all criteria.
- Room CRUD endpoints accept a name and positive capacity; new rooms belong to the single building.
- Deleting a room with booking history returns **409** so the booking history is preserved.
- A booking can be cancelled; there is no update/edit operation.
- User CRUD endpoints are available, and the database is seeded with `example user 1`, `example user 2`, and `example user 3`.
- Creating a booking returns **201**. Cancelling a booking returns **200**, including when it was already cancelled.
- Deleting a user with booking history returns **409** so the booking history is preserved.
- Invalid input produces a validation response; a request with no matches succeeds with an empty collection.

## Design references

- [Model architecture diagram](./diagrams/model-architecture.md)
- [Availability API route diagram](./diagrams/availability-route.md)

## Agreed assumptions

There is one seeded building, and new rooms are assigned to it by the server. Opening hours use the server's configured timezone, and authentication is out of scope. Use the seeded users for bookings and accept a user ID when creating one. Booking creation returns 201; cancellation returns 200 and is idempotent. Reject deletion of users or rooms with booking history, preserving that history. Keep the opening hours fixed every day. Do not add holiday calendars, variable schedules, resources, accessibility attributes, booking edits, or a frontend unless the interviewer expands the scope.

## Suggested implementation plan

1. **Restate the behavior.** Confirm the acceptance criteria and agreed assumptions, including the single building, server timezone, seeded users, and booking/cancellation responses.
2. **Sketch the model and request flow.** Use the diagrams above. Keep the model small: building, room, user, and booking. Represent cancellation with a nullable `cancelled_at` value so the booking record remains available for history.
3. **Write a failing feature test for availability.** Cover a matching free room, a room below the requested capacity, an overlapping active booking, a cancelled booking, no matches, and the 09:00/20:00 boundaries.
   Include validation tests that reject booking periods shorter than 15 minutes.
4. **Implement the minimal schema, relationships, and seed data.** Add only the fields and foreign keys needed for the agreed behavior. Seed the three example users. Keep the fixed daily hours simple; do not introduce a weekly schedule model.
5. **Add request validation and the availability query.** Use a Form Request for the date, times, a positive capacity, and a requested duration of at least 15 minutes. Find rooms with sufficient capacity and no active booking overlapping the requested interval. Use half-open interval logic: existing `starts_at < requested ends_at` and existing `ends_at > requested starts_at`.
6. **Add room CRUD endpoints test-first.** Cover creating, listing, reading, updating, and deleting rooms; validate names and positive capacities, assign new rooms to the single building, and reject deletion when booking history exists (409).
7. **Add user CRUD endpoints test-first.** Cover creating, listing, reading, updating, and deleting users, including validation and rejecting deletion with booking history (409).
8. **Create and cancel bookings test-first.** Test successful creation with a seeded user (201), rejecting a conflict, cancellation (200), repeated cancellation (200), and ensuring a cancelled booking no longer blocks availability. Do not add booking update routes.
9. **Keep Laravel responsibilities clear.** Use API routes, focused controllers, Form Requests, Eloquent relationships, and API Resources if response shaping warrants one. Avoid service/repository abstractions unless the implementation demonstrates a real need.
10. **Validate the result.** Run the focused feature test first, then `docker compose exec app composer test`, `docker compose exec app composer test:integration`, `docker compose exec app composer lint`, and `docker compose exec app composer analyse` as time permits. Review the diff and verify the success, validation, boundary, conflict, room/user CRUD, and cancellation cases.

The availability route is expected to be similar to:

```http
GET /api/rooms/availability?date=2026-11-29&time_from=10:00&time_to=11:30&max_capacity=4
```

Return a successful JSON collection of matching rooms, including an empty collection when none are available. Use the server's configured timezone to interpret the requested date and times. Agree the exact response fields before coding.

Create bookings with `POST /api/bookings` using `room_id`, `user_id`, `date`, `time_from`, and `time_to`. Cancel with `DELETE /api/bookings/{booking}`; repeated cancellation remains successful. User CRUD is available at `/api/users`.
Room CRUD is available at `/api/rooms` and `/api/rooms/{room}`; the server assigns rooms to the single building.

## Important edge cases

- Reject a start time at or after the end time.
- Reject a valid increasing time range shorter than 15 minutes.
- Reject times outside the opening window; 09:00 and 20:00 may be valid endpoints if the requested interval stays within the window.
- A booking from 10:00–11:00 must not conflict with one from 11:00–12:00, but must conflict with any period that overlaps it.
- Exclude cancelled bookings from the overlap check.
- A capacity requirement must be positive, and rooms must have capacity greater than or equal to it.
- Consider concurrent booking requests: an application-level availability check alone can race. For a production-quality extension, discuss how database transactions and locking the room during booking creation could prevent simultaneous conflicting bookings.
