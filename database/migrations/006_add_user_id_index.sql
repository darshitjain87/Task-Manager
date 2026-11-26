USE task_manager;

ALTER TABLE tasks ADD KEY idx_tasks_user_id (user_id, id);