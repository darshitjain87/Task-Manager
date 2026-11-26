<?php

declare(strict_types=1);

final class TaskController
{
    private const STATUSES        = ['todo', 'in-progress', 'done'];
    private const PRIORITIES      = ['low', 'medium', 'high'];
    private const DESCRIPTION_MAX = 5000;
    private const USER_ID_MAX     = 4294967295;

    public function __construct(private PDO $db, private array $user)
    {
    }

    public function list(array $query): array
    {
        $errors     = [];
        $conditions = [];
        $params     = [];

        if (isset($query['status'])) {
            if (!in_array($query['status'], self::STATUSES, true)) {
                $errors['status'] = 'Status must be one of: ' . implode(', ', self::STATUSES) . '.';
            } else {
                $conditions[]     = 't.status = :status';
                $params['status'] = $query['status'];
            }
        }

        $page  = $this->positiveInt($query['page'] ?? 1);
        $limit = $this->positiveInt($query['limit'] ?? 10);

        if ($page === null) {
            $errors['page'] = 'Page must be a positive integer.';
        }
        if ($limit === null || $limit > 100) {
            $errors['limit'] = 'Limit must be an integer between 1 and 100.';
        }
        if ($errors) {
            return [400, ['errors' => $errors]];
        }

        $columns = 't.id, t.title, t.description, t.status, t.priority, t.due_date, t.user_id';
        $join    = '';
        if ($this->isAdmin()) {
            $columns .= ', u.email AS owner_email';
            $join     = ' LEFT JOIN users u ON u.id = t.user_id';
        } else {
            $conditions[]  = 't.user_id = :uid';
            $params['uid'] = $this->user['id'];
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $count = $this->db->prepare('SELECT COUNT(*) FROM tasks t' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT $columns FROM tasks t" . $join . $where . ' ORDER BY t.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();

        return [200, [
            'data'  => $stmt->fetchAll(),
            'page'  => $page,
            'limit' => $limit,
            'total' => $total,
        ]];
    }

    public function countsPerUser(): array
    {
        if (!$this->isAdmin()) {
            return [403, ['error' => 'Forbidden']];
        }

        $rows = $this->db->query(
            "SELECT u.id, u.email,
                    COUNT(t.id)                                          AS total,
                    COUNT(CASE WHEN t.status = 'todo' THEN 1 END)        AS todo,
                    COUNT(CASE WHEN t.status = 'in-progress' THEN 1 END) AS in_progress,
                    COUNT(CASE WHEN t.status = 'done' THEN 1 END)        AS done
             FROM users u
             LEFT JOIN tasks t ON t.user_id = u.id
             GROUP BY u.id, u.email
             ORDER BY u.id"
        )->fetchAll();

        $rows = array_map(
            static fn (array $r): array => array_map('intval', array_diff_key($r, ['email' => 1])) + ['email' => $r['email']],
            $rows
        );

        return [200, ['data' => $rows]];
    }

    public function create(array $input): array
    {
        [$errors, $data] = $this->validate($input, true);
        if ($errors) {
            return [422, ['errors' => $errors]];
        }

        if (!$this->isAdmin() && array_key_exists('user_id', $data) && $data['user_id'] !== $this->user['id']) {
            return [403, ['error' => 'Only admins can assign tasks to other users']];
        }

        $owner = $this->isAdmin() && array_key_exists('user_id', $data)
            ? $data['user_id']
            : $this->user['id'];
        
        if ($owner !== null && !$this->userExists($owner)) {
            return [422, ['errors' => ['user_id' => 'User does not exist.']]];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO tasks (title, description, status, priority, due_date, user_id)
             VALUES (:title, :description, :status, :priority, :due_date, :user_id)'
        );
        $stmt->execute([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'] ?? 'todo',
            'priority'    => $data['priority'] ?? 'medium',
            'due_date'    => $data['due_date'] ?? null,
            'user_id'     => $owner,
        ]);

        $id = (int) $this->db->lastInsertId();
        $this->audit('task.create', $id, ['owner' => $owner]);

        return [201, $this->find($id)];
    }

    public function update(int $id, array $input): array
    {
        $task = $this->find($id);
        if ($task === null) {
            return [404, ['error' => 'Task not found']];
        }
        if (!$this->canAccess($task)) {
            return [403, ['error' => 'Forbidden']];
        }

        [$errors, $data] = $this->validate($input, false);
        if (!$data && !$errors) {
            $errors['body'] = 'Provide at least one of: title, description, status, priority, due_date, user_id.';
        }
        if ($errors) {
            return [422, ['errors' => $errors]];
        }

        if (!$this->isAdmin() && array_key_exists('user_id', $data) && $data['user_id'] !== $this->user['id']) {
            return [403, ['error' => 'Only admins can assign tasks to other users']];
        }

        if (isset($data['user_id']) && !$this->userExists($data['user_id'])) {
            return [422, ['errors' => ['user_id' => 'User does not exist.']]];
        }

        $fields = array_keys($data);
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "$column = :$column";
        }
        $data['id'] = $id;

        $stmt = $this->db->prepare('UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($data);
        $this->audit('task.update', $id, ['fields' => $fields, 'owner' => $task['user_id']]);

        return [200, $this->find($id)];
    }

    public function delete(int $id): array
    {
        $task = $this->find($id);
        if ($task === null) {
            return [404, ['error' => 'Task not found']];
        }
        if (!$this->canAccess($task)) {
            return [403, ['error' => 'Forbidden']];
        }

        $stmt = $this->db->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $this->audit('task.delete', $id, ['title' => $task['title'], 'owner' => $task['user_id']]);

        return [204, []];
    }

    private function isAdmin(): bool
    {
        return $this->user['role'] === 'admin';
    }

    private function userExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    private function audit(string $action, int $taskId, array $details): void
    {
        if (!$this->isAdmin()) {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO audit_log (admin_id, action, task_id, details)
             VALUES (:admin, :action, :task, :details)'
        );
        $stmt->execute([
            'admin'   => $this->user['id'],
            'action'  => $action,
            'task'    => $taskId,
            'details' => json_encode($details),
        ]);
    }

    private function canAccess(array $task): bool
    {
        return $this->isAdmin()
            || ($task['user_id'] !== null && (int) $task['user_id'] === $this->user['id']);
    }

    private function positiveInt(mixed $value): ?int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? null : $int;
    }

    private function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $task = $stmt->fetch();

        return $task === false ? null : $task;
    }

    private function validate(array $input, bool $requireTitle): array
    {
        $errors = [];
        $data = [];

        if (array_key_exists('title', $input)) {
            if (!is_string($input['title']) || !preg_match('/^.{1,255}$/su', trim($input['title']))) {
                $errors['title'] = 'Title must be a non-empty string (max 255 characters).';
            } else {
                $data['title'] = trim($input['title']);
            }
        } elseif ($requireTitle) {
            $errors['title'] = 'Title is required.';
        }

        if (array_key_exists('description', $input)) {
            $description = $input['description'];
            if ($description === null) {
                $data['description'] = null;
            } elseif (!is_string($description)) {
                $errors['description'] = 'Description must be a string or null.';
            } else {
                $description = trim($description);
                if (mb_strlen($description) > self::DESCRIPTION_MAX) {
                    $errors['description'] = 'Description must be at most ' . self::DESCRIPTION_MAX . ' characters.';
                } else {
                    $data['description'] = $description === '' ? null : $description;
                }
            }
        }

        if (array_key_exists('status', $input)) {
            if (!in_array($input['status'], self::STATUSES, true)) {
                $errors['status'] = 'Status must be one of: ' . implode(', ', self::STATUSES) . '.';
            } else {
                $data['status'] = $input['status'];
            }
        }

        if (array_key_exists('priority', $input)) {
            if (!in_array($input['priority'], self::PRIORITIES, true)) {
                $errors['priority'] = 'Priority must be one of: ' . implode(', ', self::PRIORITIES) . '.';
            } else {
                $data['priority'] = $input['priority'];
            }
        }

        if (array_key_exists('due_date', $input)) {
            $date = $input['due_date'];
            if ($date === null) {
                $data['due_date'] = null;
            } else {
                $parsed = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
                if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                    $errors['due_date'] = 'Due date must be a valid date in YYYY-MM-DD format, or null.';
                } else {
                    $data['due_date'] = $date;
                }
            }
        }

        if (array_key_exists('user_id', $input)) {
            $userId = $input['user_id'];
            if ($userId !== null && (!is_int($userId) || $userId < 1 || $userId > self::USER_ID_MAX)) {
                $errors['user_id'] = 'User ID must be a positive integer or null.';
            } else {
                $data['user_id'] = $userId;
            }
        }

        return [$errors, $data];
    }
}