# Laravel API Starter

A backend-focused Laravel 12 starter for a PHP 8.3+ HTTP API backed by MySQL. It provides API routes, local request examples, and API documentation without a web UI, authentication, or sample domain models.

## Requirements

- Docker Desktop with Docker Compose
- Git
- VS Code (recommended)

PHP and Composer run inside the PHP-FPM container; they do not need to be installed on the host.

## Run the Docker services

```sh
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose up --build -d
docker compose exec app php artisan migrate
```

This starts Nginx, PHP-FPM, MySQL, and Mailpit. Keep the services running while developing; add `-d` to `docker compose up --build` to run them in the background. The API is available at <http://localhost:8080/api/health>. `GET /up` is Laravel's framework health endpoint. Example-class create, update, and delete notifications are sent to `MAIL_ADMIN_ADDRESS` (default `admin@example.com`) through Mailpit. View captured emails at <http://localhost:8025>.

## Laravel Boost MCP

Laravel Boost is included as a development dependency, with its MCP server configured for GitHub Copilot in [`.vscode/mcp.json`](./.vscode/mcp.json). After installing Composer dependencies as above, open the repository in VS Code and trust the workspace when prompted. Copilot launches the server using `docker compose run`, so PHP does not need to be installed on the host. Docker Desktop must be running.

To start the server manually, use **MCP: List Servers** from the Command Palette, select `laravel-boost`, then choose **Start Server**.

## API documentation

Build the local Swagger UI assets with Node.js 24 in Docker:

```sh
docker run --rm -v "$PWD:/app" -w /app node:24 npm ci
docker run --rm -v "$PWD:/app" -w /app node:24 npm run build
```

Open <http://localhost:8080/api-docs/> while the Docker services are running to browse the API in Swagger UI. The OpenAPI 3.0 specification is available at <http://localhost:8080/openapi.yaml> and is maintained in [`public/openapi.yaml`](./public/openapi.yaml). The build copies Swagger UI into `public/api-docs/swagger-ui-dist`, so the browser does not need access to an external CDN.

Stop the services with `docker compose down`. MySQL data is stored locally in the git-ignored `.data/mysql` directory and is kept when services stop.

## Tests and code style

Integration tests use Laravel's HTTP testing tools. The project is configured for the MySQL service used by Compose and GitHub Actions, so database-backed API tests can share that setup.

```sh
docker compose exec app composer test
docker compose exec app composer test:integration
docker compose exec app composer lint
docker compose exec app composer analyse
```

The integration suite includes HTTP tests for the example health route and confirms there is no default Laravel welcome page. `composer lint` checks PHP files against PSR-12 with PHP_CodeSniffer, and `composer analyse` runs PHPStan with Larastan at level 5. Add behavior-focused tests before implementation, then run the narrowest relevant suite and the full suite before finishing.

## Execute API requests

Install the recommended extensions from `.vscode/extensions.json`, including REST Client and Laravel Pint. VS Code uses Pint with the PSR-12 preset to format PHP files on save; `composer lint` continues to run PHP_CodeSniffer as the project lint check. Pint's VS Code extension runs the project formatter through host PHP, so PHP must be available locally for format-on-save. Start the Docker services, open [`requests/api.http`](./requests/api.http) in VS Code, and use **Send Request** above a request to call the local API. The file includes both the example API endpoint and Laravel's framework health endpoint.

## GitHub

The repository includes a GitHub Actions workflow that builds and runs this project's Docker Compose services, then runs Composer, migrations, dependency auditing, PSR-12, PHPStan, and the integration suite with a coverage threshold inside the PHP container. It uses the checked-in Dockerfiles and Compose configuration; the images are built on the GitHub runner and do not need to be published to a registry. The HTML and Clover coverage reports are uploaded as the `php-coverage` workflow artifact. To publish this folder, create an empty GitHub repository and add it as the `origin` remote before pushing.
