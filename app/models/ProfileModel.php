<?php

namespace app\models;

class ProfileModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function findUser(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, username, email, pending_email, role, uploaded_bytes, downloaded_bytes, created_at
             FROM users
             WHERE id = ?'
        );
        $statement->execute([$id]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function updateUser(int $id, string $username): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET username = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $statement->execute([$username, $id]);
    }

    public function requestEmailChange(int $id, string $email): ?string
    {
        $normalizedEmail = strtolower(trim($email));
        $statement = $this->db->prepare(
            'SELECT 1
             FROM users
             WHERE (email = ? OR pending_email = ?) AND id != ?
             LIMIT 1'
        );
        $statement->execute([$normalizedEmail, $normalizedEmail, $id]);
        if ($statement->fetchColumn() !== false) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $statement = $this->db->prepare(
            "UPDATE users
             SET pending_email = ?,
                 pending_email_verification_token_hash = ?,
                 pending_email_verification_expires_at = datetime('now', '+1 day'),
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        $statement->execute([
            $normalizedEmail,
            hash('sha256', $token),
            $id,
        ]);

        return $statement->rowCount() === 1 ? $token : null;
    }

    public function getUploads(int $userId): array
    {
        $statement = $this->db->prepare(
            "SELECT t.id, t.title, t.file_size, t.created_at,
                    c.name AS category_name, s.name AS status_name
             FROM torrents t
             JOIN categories c ON c.id = t.category_id
             JOIN statuses s ON s.id = t.status_id
             WHERE t.user_id = ?
               AND t.deleted_at IS NULL
             ORDER BY t.created_at DESC"
        );
        $statement->execute([$userId]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getDownloads(int $userId): array
    {
        $statement = $this->db->prepare(
            "SELECT t.id, t.title, t.file_size, d.downloaded_at
             FROM torrent_downloads d
             JOIN torrents t ON t.id = d.torrent_id
             WHERE d.user_id = ?
               AND t.deleted_at IS NULL
             ORDER BY d.downloaded_at DESC"
        );
        $statement->execute([$userId]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }
}
