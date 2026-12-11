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
            'SELECT id, username, email, role, uploaded_bytes, downloaded_bytes, created_at
             FROM users
             WHERE id = ?'
        );
        $statement->execute([$id]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function updateUser(int $id, string $username, string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET username = ?,
                 email_verified_at = CASE WHEN email = ? THEN email_verified_at ELSE NULL END,
                 email_verification_token_hash = CASE WHEN email = ? THEN email_verification_token_hash ELSE NULL END,
                 email_verification_expires_at = CASE WHEN email = ? THEN email_verification_expires_at ELSE NULL END,
                 email = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $normalizedEmail = strtolower($email);
        $statement->execute([
            $username,
            $normalizedEmail,
            $normalizedEmail,
            $normalizedEmail,
            $normalizedEmail,
            $id,
        ]);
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
             ORDER BY d.downloaded_at DESC"
        );
        $statement->execute([$userId]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }
}
