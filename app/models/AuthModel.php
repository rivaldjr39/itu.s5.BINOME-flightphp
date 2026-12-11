<?php

namespace app\models;

use PDO;

class AuthModel
{
    private $db;
    private $auditLog;

    public function __construct($db)
    {
        $this->db = $db;
        $this->auditLog = new AuditLogModel($db);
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
            $this->auditLog->record(
                'login_failed',
                null,
                null,
                'user',
                $user ? (int) $user['id'] : null,
                $user ? $user['username'] : null,
                $user ? null : 'Compte non identifié'
            );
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

    public function recordFailedLogin(): void
    {
        $this->auditLog->record(
            'login_failed',
            null,
            null,
            'user',
            null,
            null,
            'Compte non identifié'
        );
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $normalizedEmail = strtolower(trim($email));
        $emailHash = hash('sha256', $normalizedEmail);
        $this->db->beginTransaction();

        $this->db->exec("DELETE FROM password_reset_requests
                         WHERE requested_at < datetime('now', '-1 day')");

        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM password_reset_requests
             WHERE email_hash = :email_hash
               AND requested_at >= datetime('now', '-15 minutes')"
        );
        $statement->execute([':email_hash' => $emailHash]);
        if ((int) $statement->fetchColumn() >= 3) {
            $this->db->commit();
            return null;
        }

        $statement = $this->db->prepare(
            'INSERT INTO password_reset_requests (email_hash) VALUES (:email_hash)'
        );
        $statement->execute([':email_hash' => $emailHash]);

        $statement = $this->db->prepare(
            'SELECT id FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute([':email' => $normalizedEmail]);
        $userId = $statement->fetchColumn();

        if ($userId === false) {
            $this->db->commit();
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $statement = $this->db->prepare(
            'UPDATE password_reset_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND used_at IS NULL'
        );
        $statement->execute([':user_id' => $userId]);

        $statement = $this->db->prepare(
            "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, datetime('now', '+1 hour'))"
        );
        $statement->execute([
            ':user_id' => $userId,
            ':token_hash' => hash('sha256', $token),
        ]);
        $this->db->commit();

        return $token;
    }

    public function isPasswordResetTokenValid(string $token): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }

        $statement = $this->db->prepare(
            "SELECT 1
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP
             LIMIT 1"
        );
        $statement->execute([':token_hash' => hash('sha256', $token)]);

        return $statement->fetchColumn() !== false;
    }

    public function resetPassword(string $token, string $password): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }

        $this->db->beginTransaction();
        $statement = $this->db->prepare(
            "SELECT id, user_id
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP
             LIMIT 1"
        );
        $statement->execute([':token_hash' => hash('sha256', $token)]);
        $resetToken = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$resetToken) {
            $this->db->commit();
            return false;
        }

        $statement = $this->db->prepare(
            "UPDATE password_reset_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE id = :id
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP"
        );
        $statement->execute([':id' => $resetToken['id']]);
        if ($statement->rowCount() !== 1) {
            $this->db->rollBack();
            return false;
        }

        $statement = $this->db->prepare(
            'UPDATE users
             SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP
             WHERE id = :user_id'
        );
        $statement->execute([
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':user_id' => $resetToken['user_id'],
        ]);

        $statement = $this->db->prepare(
            'UPDATE password_reset_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND used_at IS NULL'
        );
        $statement->execute([':user_id' => $resetToken['user_id']]);
        $this->db->commit();

        return true;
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
