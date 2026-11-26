USE task_manager;

CREATE TABLE roles (
  name VARCHAR(20) NOT NULL,
  PRIMARY KEY (name)
) ENGINE=InnoDB;

INSERT INTO roles (name) VALUES ('user'), ('admin');

ALTER TABLE users
  MODIFY role VARCHAR(20) NOT NULL DEFAULT 'user',
  ADD CONSTRAINT fk_users_role FOREIGN KEY (role) REFERENCES roles (name)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- Early test tasks may point at users that never existed; unassign them so the FK can be added.
UPDATE tasks SET user_id = NULL
WHERE user_id IS NOT NULL AND user_id NOT IN (SELECT id FROM users);

ALTER TABLE tasks
  ADD KEY idx_tasks_user_status (user_id, status, id),
  ADD KEY idx_tasks_status (status, id),
  ADD CONSTRAINT chk_tasks_title CHECK (CHAR_LENGTH(TRIM(title)) > 0),
  ADD CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE audit_log
  ADD KEY idx_audit_admin_created (admin_id, created_at),
  ADD KEY idx_audit_task (task_id),
  ADD CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT;