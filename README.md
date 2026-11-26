# Task Manager

A small PHP REST API to create, list, update, and delete tasks, backed by MySQL.

## Requirements
- PHP 8.6 (CLI)
- MySQL 9.7
- Git
- PHP extensions: `pdo_mysql`, `mbstring`
- Docker (optional, for the single-command setup)

## Database Setup
From the project root, run:

    mysql -u root -p -e "source database/schema.sql"

This creates the `task_manager` database and the `tasks` table.

## Running
    php -S localhost:8000 -t public

## API
| Method | Endpoint       | Description                                  |
|--------|----------------|----------------------------------------------|
| GET    | /tasks         | List tasks (`?status=`, `?page=`, `?limit=`) |
| POST   | /tasks         | Create a task (`title` required)             |
| PUT    | /tasks/{id}    | Update any task field                        |
| DELETE | /tasks/{id}    | Delete a task                                |
| POST   | /auth/register | Register (`email`, `password` 8-72 chars)    |
| POST   | /auth/login    | Verify credentials, returns `id` and `email` |
| GET    | /auth/me       | Current user (`id`, `email`, `role`)         |
| POST   | /auth/logout   | End the session (204)                        |
| GET    | /stats/users   | Admin only: task counts per user and status  |

Task fields:

| Field         | Type                                 | Default  |
|---------------|--------------------------------------|----------|
| `title`       | string (max 255), required on create | -        |
| `description` | string or null                       | null     |
| `status`      | `todo`, `in-progress`, `done`        | `todo`   |
| `priority`    | `low`, `medium`, `high`              | `medium` |
| `due_date`    | `YYYY-MM-DD` or null                 | null     |
| `user_id`     | positive integer (owner) or null     | null     |

List query parameters:

| Param    | Description                                | Default |
|----------|--------------------------------------------|---------|
| `status` | Filter: `todo`, `in-progress`, `done`      | all     |
| `page`   | Page number (positive integer)             | 1       |
| `limit`  | Items per page (1-100)                     | 10      |

Response: `{ "data": [...], "page": 1, "limit": 10, "total": 0 }`

## Frontend
React app (Vite) in `frontend/`. With the API running on port 8000:

    cd frontend
    npm install
    npm run dev

Open http://localhost:5173. Requests to `/api` are proxied to the PHP API.
Routes: `/login`, `/register`, and `/` (tasks, login required). Unauthenticated visitors are redirected to `/login`. The Owner field and column are shown to admins only.

## Status codes

| Code | Meaning                                              |
|------|------------------------------------------------------|
| 200  | OK (list, update)                                    |
| 201  | Task created (`Location` header set)                 |
| 204  | Task deleted (no body)                               |
| 400  | Malformed JSON or invalid query params               |
| 403  | Forbidden (not your task, or admin-only action)      |
| 404  | Task or route not found                              |
| 405  | Method not allowed (`Allow` header set)              |
| 415  | `Content-Type` must be `application/json`            |
| 422  | Field validation failed (`{"errors": {field: msg}}`) |
| 500  | Server error                                         |

Limits: title 255 characters, description 5000 characters, `user_id` up to 4294967295.

## Authentication
Session-based. `POST /auth/login` sets a session cookie. All `/tasks` endpoints return `401` without a valid session.
Sessions expire after 30 minutes of inactivity or 8 hours after login (`SESSION_IDLE_TIMEOUT` and `SESSION_MAX_LIFETIME` in `public/index.php`). Expired sessions return `401`, and the React app redirects to `/login`. `POST /auth/logout` destroys the session and clears the cookie.

## Roles
- `user` (default on registration): sees and manages only their own tasks.
- `admin`: sees and manages all tasks and can assign tasks to any user.

## Audit log
Task creates, updates, and deletes performed by an admin are recorded in the `audit_log` table (`admin_id`, `action`, `task_id`, `details`, `created_at`). Updates record only the names of the changed fields. Read it with SQL, for example: `SELECT * FROM audit_log ORDER BY id DESC;`

Accessing another user's task returns `403`. To promote a user, edit the email in `database/make_admin.sql` and run it with `mysql`.

## Database schema
Defined in `database/schema.sql` (fresh installs); changes for existing databases are in `database/migrations/`.

```mermaid
erDiagram
    roles ||--o{ users : "has"
    users ||--o{ tasks : "owns"
    users ||--o{ audit_log : "performs"
    tasks |o..o{ audit_log : "referenced by id only"
    roles { string name PK }
    users { int id PK
            string email UK
            string password_hash
            string role FK }
    tasks { int id PK
            string title
            text description
            enum status
            enum priority
            date due_date
            int user_id FK }
    audit_log { int id PK
                int admin_id FK
                string action
                int task_id
                json details
                timestamp created_at }
```

- `users.role` references `roles.name` (`RESTRICT`: a role in use can't be removed).
- `tasks.user_id` references `users.id` (`SET NULL`: deleting a user keeps their tasks, unassigned).
- `audit_log.admin_id` references `users.id` (`RESTRICT`: audit history is never orphaned). `task_id` has no foreign key, so entries survive task deletion.
- Emails are unique and case-insensitive (collation). Titles can't be blank (`CHECK`).
- Indexes on `tasks`: `(user_id, status, id)` for a user's list filtered by status, `(user_id, id)` for a user's unfiltered list, `(status, id)` for the admin's status filter. `audit_log` is indexed by `(admin_id, created_at)` and `task_id`. Justification and `EXPLAIN` output: `docs/indexing.md` and `docs/explain-output.txt`.

## Run with Docker
No setup is needed:

    docker compose up

The first start builds the images and loads `database/schema.sql`. The app is at http://localhost:8080.

To override settings, create a `.env` file in the project root (ignored by Git and excluded from the images). **Set your own `MYSQL_ROOT_PASSWORD` for any shared or deployed host.** The default is for local use only.

| Variable              | Required | Default | Purpose                                  |
|-----------------------|----------|---------|------------------------------------------|
| `MYSQL_ROOT_PASSWORD` | no       | `local-dev-password` | MySQL root password, also used by the backend. Applied when the data volume is first created; after changing it, run `docker compose down -v` |
| `APP_PORT`            | no       | 8080    | Host port for the app                    |
| `PMA_PORT`            | no       | 8081    | Host port for phpMyAdmin (localhost only) |

No secrets are stored in the images. The backend reads its database settings (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`) from environment variables set by `docker-compose.yml` and fails to start the connection if any is missing. Without Docker, it uses `config/config.php` (also ignored by Git).

phpMyAdmin is at http://localhost:8081 (localhost only; log in as root with your MYSQL_ROOT_PASSWORD (default local-dev-password)). The `db`, `backend` (PHP), `frontend` (nginx serving the React build, proxying `/api`), and `phpmyadmin` containers start together, and `database/schema.sql` is loaded on the first start. Stop with `docker compose down`; add `-v` to also delete the database data.

To make a user admin, edit the email in `database/make_admin.sql` and run:

    Get-Content database\make_admin.sql -Raw | docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'

## Status
All four endpoints are working with the extended task fields.