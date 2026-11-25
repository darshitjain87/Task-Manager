# Task Manager

A small PHP REST API to create, list, update, and delete tasks, backed by MySQL.

## Requirements
- PHP 8.6 (CLI)
- MySQL 9.7
- Git

## Database Setup
From the project root, run:

    mysql -u root -p -e "source database/schema.sql"

This creates the `task_manager` database and the `tasks` table.

## Running
    php -S localhost:8000 -t public

## API
| Method | Endpoint     | Description                          |
|--------|--------------|--------------------------------------|
| GET    | /tasks       | List all tasks                       |
| POST   | /tasks       | Create a task (`title` required)     |
| PUT    | /tasks/{id}  | Update any task field                |
| DELETE | /tasks/{id}  | Delete a task                        |

Task fields:

| Field         | Type                                 | Default  |
|---------------|--------------------------------------|----------|
| `title`       | string (max 255), required on create | -        |
| `description` | string or null                       | null     |
| `status`      | `todo`, `in-progress`, `done`        | `todo`   |
| `priority`    | `low`, `medium`, `high`              | `medium` |
| `due_date`    | `YYYY-MM-DD` or null                 | null     |
| `user_id`     | positive integer (owner) or null     | null     |

## Status
All four endpoints are working with the extended task fields.