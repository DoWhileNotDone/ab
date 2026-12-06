# Copilot instructions

- Work in small, reviewable steps. Before implementation, identify the behavior and discuss meaningful trade-offs when requirements are unclear.
- Use test-driven development: add or update a focused failing test first, implement the smallest change that makes it pass, then refactor with tests green.
- Prefer SOLID design and small, cohesive, independently testable components. Keep controllers focused on HTTP concerns and use Laravel conventions such as Form Requests for validation, Eloquent for persistence, API Resources for response shaping, and dependency injection.
- Avoid speculative abstractions, unnecessary repository wrappers around Eloquent, and introducing services or interfaces without a clear domain need.
- Cover success paths, validation failures, and relevant edge cases. Use unit tests for isolated logic and integration tests for routes, HTTP responses, and persistence behavior.
- Preserve Laravel's established response and error behavior; validate untrusted input and return appropriate HTTP status codes.
- When implementing an API solution plan, add runnable HTTP client examples to `requests/api.http` and keep `public/openapi.yaml` synchronized with the implemented routes, request/response schemas, and status codes.
- Keep the solution backend-focused. Do not add authentication, frontend features, or external integrations unless the task requires them.
- Run PHP, Composer, Artisan, PHPUnit, and PHP tooling in the Docker `app` service (for example, `docker compose exec app php artisan ...`); do not rely on host-installed PHP tools.
- Run MySQL client commands in the Docker `mysql` service, or use Laravel's configured database connection from `app`; do not rely on a host-installed MySQL client.
- Run the narrowest relevant PHPUnit suite, then `docker compose exec app composer test` and `docker compose exec app composer lint` when practical. Do not skip or weaken tests to make a change pass.
