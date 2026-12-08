<?php

namespace app\models;

use PDO;

class AuthModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            session_set_cookie_params([
                'httponly' => true,
                'secure' => $secure,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function validCsrfToken(?string $token): bool
    {
        self::startSession();

        return is_string($token)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token);
    }

    public function login(string $email, string $password): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, username, email, password_hash, role, status,
                    uploaded_bytes, downloaded_bytes
             FROM users
             WHERE email = :email
             LIMIT 1"
        );
        $statement->execute([':email' => strtolower(trim($email))]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'uploaded_bytes' => (int) $user['uploaded_bytes'],
            'downloaded_bytes' => (int) $user['downloaded_bytes'],
        ];

        return $_SESSION['user'];
    }

    public function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }

        session_destroy();
    }

    public function register(string $username, string $password, string $email): array
    {
        $statement = $this->db->prepare(
            "INSERT INTO users (username, email, password_hash, role, status)
             VALUES (:username, :email, :password_hash, 'user', 'active')"
        );
        $statement->execute([
            ':username' => trim($username),
            ':email' => strtolower(trim($email)),
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return [
            'id' => (int) $this->db->lastInsertId(),
            'username' => trim($username),
            'email' => strtolower(trim($email)),
            'role' => 'user',
        ];
    }

    public static function user(): ?array
    {
        self::startSession();

        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            return null;
        }

        return array_merge([
            'uploaded_bytes' => 53687091200,
            'downloaded_bytes' => 1073741824,
        ], $_SESSION['user']);
    }

    public static function syncTransferStats(int $userId, array $stats): void
    {
        self::startSession();
        if (!isset($_SESSION['user']) || (int) ($_SESSION['user']['id'] ?? 0) !== $userId) {
            return;
        }

        $_SESSION['user']['uploaded_bytes'] = (int) $stats['uploaded_bytes'];
        $_SESSION['user']['downloaded_bytes'] = (int) $stats['downloaded_bytes'];
    }

    public static function syncProfile(int $userId, string $username, string $email): void
    {
        self::startSession();
        if (!isset($_SESSION['user']) || (int) ($_SESSION['user']['id'] ?? 0) !== $userId) {
            return;
        }

        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['email'] = $email;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();

        return $user !== null && ($user['role'] ?? '') === 'admin';
    }
}
