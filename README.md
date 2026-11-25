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

## Status
Database schema created. API in progress.