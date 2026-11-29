# Practice exercise plan: building room bookings

Use this exercise to practise clarifying requirements, designing a small Laravel API, and implementing behavior incrementally with tests. Work through the plan in order and explain assumptions as you go.

## Exercise brief

A building has many rooms. A user can book a room for a time period. The building is open every day from **09:00 to 20:00**. Each room has a capacity. A room cannot have overlapping active bookings. A booking can be cancelled, but cannot be edited.

Provide an API route that lets a user check availability by supplying a date, start time, end time, and minimum capacity. It returns rooms that are free for the entire requested period, meet the capacity requirement, and fall within the building's opening hours.

For this first version, do not consider accessibility, room resources, variable opening hours, or editing bookings.

## Acceptance criteria

- Rooms belong to a building and have a positive capacity.
- A booking belongs to one room and one user and has a start and end date-time.
- A room is unavailable when an active booking overlaps the requested period. Adjacent bookings are allowed: one may end exactly when the next begins.
- Cancelled bookings do not block availability or a new booking.
- A booking must have a valid, increasing time range and fit inside 09:00–20:00 on the given date.
- Availability accepts `date`, `time_from`, `time_to`, and `max_capacity`, and returns only rooms that satisfy all criteria.
- A booking can be cancelled; there is no update/edit operation.
- Invalid input produces a validation response; a request with no matches succeeds with an empty collection.

## Design references

- [Model architecture diagram](./diagrams/model-architecture.md)
- [Availability API route diagram](./diagrams/availability-route.md)

## Questions and assumptions to settle

Confirm these before implementation, or state a clear assumption and invite correction:

- Is there one building initially, or should the API accept a building identifier?
- Which timezone defines the building's 09:00–20:00 hours? For a simple exercise, use the configured application timezone consistently.
- Is the user already authenticated? If authentication is out of scope, agree how a user is identified when creating a booking rather than silently trusting arbitrary user IDs.
- What response shape and status codes should booking creation and cancellation use?
- Should cancelling an already-cancelled booking be treated as success or as a conflict?

Keep the opening hours fixed every day for this exercise. Do not add holiday calendars, variable schedules, authentication, resources, accessibility attributes, booking edits, or a frontend unless the interviewer expands the scope.

## Suggested implementation plan

1. **Restate the behavior.** Confirm the acceptance criteria and clarify timezone, user identification, and cancellation behavior.
2. **Sketch the model and request flow.** Use the diagrams above. Keep the model small: building, room, user, and booking. Represent cancellation with a nullable `cancelled_at` value so the booking record remains available for history.
3. **Write a failing feature test for availability.** Cover a matching free room, a room below the requested capacity, an overlapping active booking, a cancelled booking, no matches, and the 09:00/20:00 boundaries.
4. **Implement the minimal schema and relationships.** Add only the fields and foreign keys needed for the agreed behavior. Keep the fixed daily hours simple; do not introduce a weekly schedule model.
5. **Add request validation and the availability query.** Use a Form Request for the date, times, and positive capacity. Find rooms with sufficient capacity and no active booking overlapping the requested interval. Use half-open interval logic: existing `starts_at < requested ends_at` and existing `ends_at > requested starts_at`.
6. **Create and cancel bookings test-first.** Add tests for successful booking, rejecting a conflict, cancelling a booking, and ensuring a cancelled booking no longer blocks availability. Do not add update routes.
7. **Keep Laravel responsibilities clear.** Use API routes, focused controllers, Form Requests, Eloquent relationships, and API Resources if response shaping warrants one. Avoid service/repository abstractions unless the implementation demonstrates a real need.
8. **Validate the result.** Run the focused feature test first, then `docker compose exec app composer test`, `docker compose exec app composer test:integration`, `docker compose exec app composer lint`, and `docker compose exec app composer analyse` as time permits. Review the diff and verify the success, validation, boundary, conflict, and cancellation cases.

The availability route is expected to be similar to:

```http
GET /api/rooms/availability?date=2026-11-29&time_from=10:00&time_to=11:30&max_capacity=4
```

Return a successful JSON collection of matching rooms, including an empty collection when none are available. Agree the exact response fields before coding.

## Important edge cases

- Reject a start time at or after the end time.
- Reject times outside the opening window; 09:00 and 20:00 may be valid endpoints if the requested interval stays within the window.
- A booking from 10:00–11:00 must not conflict with one from 11:00–12:00, but must conflict with any period that overlaps it.
- Exclude cancelled bookings from the overlap check.
- A capacity requirement must be positive, and rooms must have capacity greater than or equal to it.
- Consider concurrent booking requests: an application-level availability check alone can race. For a production-quality extension, discuss how database transactions and locking the room during booking creation could prevent simultaneous conflicting bookings.
