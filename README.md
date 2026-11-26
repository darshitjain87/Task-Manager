# Task Manager

A small PHP REST API to create, list, update, and delete tasks, backed by MySQL.

## Requirements
- PHP 8.6 (CLI)
- MySQL 9.7
- Git
- PHP extensions: `pdo_mysql`, `mbstring`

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

## Status
All four endpoints are working with the extended task fields.