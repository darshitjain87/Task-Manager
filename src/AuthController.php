<?php

declare(strict_types=1);

final class AuthController
{
    private const PASSWORD_MIN = 8;
    private const PASSWORD_MAX = 72; // bcrypt ignores anything beyond 72 bytes

    public function __construct(private PDO $db)
    {
    }

    public function register(array $input): array
    {
        $errors   = [];
        $email    = $input['email'] ?? null;
        $password = $input['password'] ?? null;

        if (!is_string($email) || strlen(trim($email)) > 255 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'A valid email (max 255 characters) is required.';
        }
        if (!is_string($password) || strlen($password) < self::PASSWORD_MIN || strlen($password) > self::PASSWORD_MAX) {
            $errors['password'] = 'Password must be 8 to 72 characters.';
        }
        if ($errors) {
            return [422, ['errors' => $errors]];
        }

        $email = strtolower(trim($email));

        try {
            $stmt = $this->db->prepare('INSERT INTO users (email, password_hash) VALUES (:email, :hash)');
            $stmt->execute([
                'email' => $email,
                'hash'  => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return [409, ['errors' => ['email' => 'Email is already registered.']]];
            }
            throw $e;
        }

        return [201, ['id' => (int) $this->db->lastInsertId(), 'email' => $email]];
    }

    public function login(array $input): array
    {
        $email    = $input['email'] ?? null;
        $password = $input['password'] ?? null;

        if (!is_string($email) || !is_string($password) || trim($email) === '' || $password === '') {
            return [422, ['error' => 'Email and password are required.']];
        }

        $stmt = $this->db->prepare('SELECT id, email, password_hash, role FROM users WHERE email = :email');
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();

        if ($user === false) {
            password_hash($password, PASSWORD_DEFAULT); // keeps response time similar for unknown emails
            return [401, ['error' => 'Invalid email or password']];
        }
        if (!password_verify($password, $user['password_hash'])) {
            return [401, ['error' => 'Invalid email or password']];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $update = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $update->execute([
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'id'   => $user['id'],
            ]);
        }

        return [200, ['id' => (int) $user['id'], 'email' => $user['email'], 'role' => $user['role']]];
    }
}