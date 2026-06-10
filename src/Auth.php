<?php

namespace App;

class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = App::store()->first('users', fn ($u) => strtolower($u['email']) === strtolower($email) && ($u['active'] ?? true));
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['uid'] = $user['id'];
            session_regenerate_id(true);
            return true;
        }
        return false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['uid'])) {
            return null;
        }
        return App::store()->find('users', $_SESSION['uid']);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function require(string ...$roles): void
    {
        if (!self::check()) {
            redirect('/login');
        }
        if ($roles && !self::is(...$roles)) {
            http_response_code(403);
            echo 'Bu sayfaya erisim yetkiniz yok.';
            exit;
        }
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function updateProfile(int $userId, array $patch): void
    {
        App::store()->update('users', $userId, $patch);
    }

    public static function verifyCurrent(int $userId, string $password): bool
    {
        $u = App::store()->find('users', $userId);
        return $u && password_verify($password, $u['password']);
    }
}
