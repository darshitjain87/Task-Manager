USE task_manager;

ALTER TABLE tasks
  MODIFY status ENUM('pending', 'in_progress', 'todo', 'in-progress', 'done') NOT NULL DEFAULT 'todo';

UPDATE tasks SET status = 'todo' WHERE status = 'pending';
UPDATE tasks SET status = 'in-progress' WHERE status = 'in_progress';

ALTER TABLE tasks
  MODIFY status ENUM('todo', 'in-progress', 'done') NOT NULL DEFAULT 'todo',
  ADD COLUMN priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium' AFTER status,
  ADD COLUMN due_date DATE NULL AFTER priority,
  ADD COLUMN user_id INT UNSIGNED NULL AFTER due_date,
  DROP COLUMN created_at,
  DROP COLUMN updated_at;