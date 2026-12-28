<?php

namespace App\Models;

/**
 * Creatsify Studio - User Model (Cheezify Architecture)
 */
class User
{
    public static function findById(int $id): ?array
    {
        return db()->fetchOne("SELECT * FROM `users` WHERE `id` = :id LIMIT 1", ['id' => $id]);
    }

    public static function findByEmail(string $email): ?array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === 'admin' || $cleanEmail === 'superadmin' || $cleanEmail === 'super_admin') {
            $cleanEmail = 'admin@creatsify.tech';
        }
        return db()->fetchOne("SELECT * FROM `users` WHERE LOWER(`email`) = :email LIMIT 1", ['email' => $cleanEmail]);
    }

    public static function findByRole(string $role): ?array
    {
        return db()->fetchOne("SELECT * FROM `users` WHERE `role` = :role ORDER BY `id` ASC LIMIT 1", ['role' => $role]);
    }

    public static function all(): array
    {
        return db()->fetchAll("SELECT id, name, email, role, phone, status, created_at FROM `users` ORDER BY id DESC");
    }

    public static function create(array $data): int
    {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        $data['created_at'] = date('Y-m-d H:i:s');
        return (int)db()->insert('users', $data);
    }

    public static function update(int $id, array $data): int
    {
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password']);
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        return db()->update('users', $data, '`id` = :id', ['id' => $id]);
    }

    public static function delete(int $id): int
    {
        $user = self::findById($id);
        if (!$user || ($user['role'] ?? '') === 'super_admin') {
            return 0;
        }
        return db()->delete('users', '`id` = :id', ['id' => $id]);
    }

    public static function demoLoginEnabled(): bool
    {
        return env('DEMO_MODE', false) === true
            && in_array(env('APP_ENV', 'production'), ['development', 'local'], true);
    }

    public static function sessionVersion(array $user): string
    {
        // Never put the stored password hash in the session or public user data.
        return hash('sha256', implode("\0", [$user['id'], $user['email'], $user['role'], $user['password']]));
    }

    public static function verifyPassword(string $plain, string $hash): bool
    {
        // Reject the legacy public seed password, even on databases migrated in place.
        return !preg_match('/^admin[0-9]*$/D', $plain) && password_verify($plain, $hash);
    }
}
