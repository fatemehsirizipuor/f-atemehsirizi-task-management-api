# Task Management API

RESTful Task Management System implemented with **PHP 8.3+, Laravel 12, Laravel Sanctum and MySQL 8**. The project follows the PHP/Laravel learning roadmap supplied with the assignment.

## Features
- User registration, login, current-user endpoint and logout (token revocation).
- Authenticated CRUD endpoints for tasks.
- Assign a task to an existing user.
- `pending` / `completed` task states.
- Filter by `status` and `assigned_to`; pagination (15 per page).
- Access control: a task is visible/editable to its creator or assignee; only its creator can delete it.
- Request validation, JSON responses, OpenAPI 3 specification and Postman collection.

## Run with Docker (recommended)
Requirements: Docker Desktop / Docker Engine with Compose.

```bash
docker compose up --build
```

The API is at `http://localhost:8000/api/v1`; Swagger UI is at `http://localhost:8081`; MySQL is exposed on host port `3307`. Compose starts MySQL, waits for its health check, installs Composer dependencies in the app image, uses a development-only APP_KEY supplied by Compose and runs migrations. Replace that key before any deployment.

To stop services:
```bash
docker compose down
```
To also delete the database volume (destructive): `docker compose down -v`.

## Run locally (without Docker)
Requirements: PHP 8.2+, Composer, MySQL 8, and PHP extensions `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`.

```bash
cp .env.example .env
# Create database task_management and update DB credentials in .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

## API quick start
1. `POST /api/v1/register` with `name`, `email`, `password`, `password_confirmation`.
2. Copy `data.token` from the response.
3. Send `Authorization: Bearer YOUR_TOKEN` on protected routes.
4. Create a task using `POST /api/v1/tasks`.

### Endpoints
| Method | Endpoint | Purpose | Auth |
|---|---|---|---|
| POST | `/register` | Register | No |
| POST | `/login` | Login | No |
| POST | `/logout` | Revoke current token | Yes |
| GET | `/me` | Current user | Yes |
| GET | `/tasks` | List/filter tasks | Yes |
| POST | `/tasks` | Create task | Yes |
| GET | `/tasks/{task}` | Show task | Yes |
| PUT/PATCH | `/tasks/{task}` | Update/assign/status | Yes |
| DELETE | `/tasks/{task}` | Delete (creator only) | Yes |

Filters: `?status=pending`, `?status=completed`, `?assigned_to=2`. Filters can be combined.

### Example create request
```json
{
  "title": "Prepare project",
  "description": "Implement and test the API",
  "status": "pending",
  "due_date": "2026-12-31",
  "assigned_to": 2
}
```

## Postman
Import `postman/Task-Management-API.postman_collection.json`. Run Register or Login first; the collection stores the returned token automatically. Update `assignee_id` and `task_id` variables as needed. To assign a task to a different person, register a second user and set `assignee_id` to that user's numeric ID.

## Swagger / OpenAPI
The OpenAPI 3 document is `docs/openapi.yaml`. Docker Compose serves it in Swagger UI at `http://localhost:8081`. For a hosted deployment, update the `servers` URL in the specification.

## Tests
Feature tests cover registration/task creation, access denial for unrelated users, and status filtering. Run:
```bash
php artisan test
```

## Design notes / evidence of feasibility
- `users` and `tasks` are separate relational tables. `tasks.created_by` and `tasks.assigned_to` are foreign keys to `users.id`; the latter is nullable and uses `ON DELETE SET NULL`.
- `tasks.status` is constrained to `pending` or `completed`; a composite index on `(status, assigned_to)` supports the requested filters.
- Eloquent `creator()` and `assignee()` relationships demonstrate relational mapping; API responses eager-load both relations to avoid repeated queries.
- Sanctum stores hashed personal access tokens in `personal_access_tokens`; protected routes use Laravel's `auth:sanctum` middleware.
- Validation rules enforce unique email, password confirmation, existing assignee IDs and allowed status values.
- Authorization checks prevent unrelated users from reading or editing tasks. Only the creator can delete a task.

## Important limitations / review checklist
This archive contains the application source and reproducible Docker setup, not preinstalled Composer vendor packages. Docker builds those dependencies. This environment did not have Composer or Docker available, so a full Laravel boot, MySQL integration run, Postman request run and Swagger rendering could not be executed here. The included automated tests are ready to run after dependencies are installed; do not describe the project as runtime-tested until `docker compose up --build` and `php artisan test` pass on your machine.
