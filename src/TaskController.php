<?php

declare(strict_types=1);

final class TaskController
{
    private const STATUSES        = ['todo', 'in-progress', 'done'];
    private const PRIORITIES      = ['low', 'medium', 'high'];
    private const DESCRIPTION_MAX = 5000;
    private const USER_ID_MAX     = 4294967295;

    public function __construct(private PDO $db)
    {
    }

    public function list(array $query): array
    {
        $errors = [];
        $where  = '';
        $status = null;

        if (isset($query['status'])) {
            if (!in_array($query['status'], self::STATUSES, true)) {
                $errors['status'] = 'Status must be one of: ' . implode(', ', self::STATUSES) . '.';
            } else {
                $status = $query['status'];
                $where  = ' WHERE status = :status';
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

        $count = $this->db->prepare('SELECT COUNT(*) FROM tasks' . $where);
        if ($status !== null) {
            $count->bindValue(':status', $status);
        }
        $count->execute();
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT * FROM tasks' . $where . ' ORDER BY id DESC LIMIT :limit OFFSET :offset'
        );
        if ($status !== null) {
            $stmt->bindValue(':status', $status);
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

    public function create(array $input): array
    {
        [$errors, $data] = $this->validate($input, true);
        if ($errors) {
            return [422, ['errors' => $errors]];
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
            'user_id'     => $data['user_id'] ?? null,
        ]);

        return [201, $this->find((int) $this->db->lastInsertId())];
    }

    public function update(int $id, array $input): array
    {
        if ($this->find($id) === null) {
            return [404, ['error' => 'Task not found']];
        }

        [$errors, $data] = $this->validate($input, false);
        if (!$data && !$errors) {
            $errors['body'] = 'Provide at least one of: title, description, status, priority, due_date, user_id.';
        }
        if ($errors) {
            return [422, ['errors' => $errors]];
        }

        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "$column = :$column";
        }
        $data['id'] = $id;

        $stmt = $this->db->prepare('UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($data);

        return [200, $this->find($id)];
    }

    public function delete(int $id): array
    {
        $stmt = $this->db->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 0
            ? [404, ['error' => 'Task not found']]
            : [204, []];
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