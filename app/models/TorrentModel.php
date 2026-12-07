<?php


namespace app\models;

class TorrentModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getAll(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;
        $where = ["s.name = 'published'"];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(t.title LIKE :search OR t.description LIKE :search OR t.file_name LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['category_id'])) {
            $where[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStatement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM torrents t
             JOIN statuses s ON s.id = t.status_id
             {$whereSql}"
        );
        $countStatement->execute($params);
        $total = (int) $countStatement->fetchColumn();

        $statement = $this->db->prepare(
            "SELECT t.*, c.name AS category_name, u.username, s.name AS status_name
             FROM torrents t
             JOIN categories c ON c.id = t.category_id
             JOIN users u ON u.id = t.user_id
             JOIN statuses s ON s.id = t.status_id
             {$whereSql}
             ORDER BY t.created_at DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(\PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT t.*, c.name AS category_name, u.username, s.name AS status_name
             FROM torrents t
             JOIN categories c ON c.id = t.category_id
             JOIN users u ON u.id = t.user_id
             JOIN statuses s ON s.id = t.status_id
             WHERE t.id = ?"
        );
        $statement->execute([$id]);
        $torrent = $statement->fetch(\PDO::FETCH_ASSOC);

        return $torrent ?: null;
    }

    public function getPendingTorrents(): array
    {
        return $this->db->query(
            "SELECT t.*, c.name AS category_name, u.username, s.name AS status_name
             FROM torrents t
             JOIN categories c ON c.id = t.category_id
             JOIN users u ON u.id = t.user_id
             JOIN statuses s ON s.id = t.status_id
             WHERE s.name = 'pending'
             ORDER BY t.created_at ASC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function setPendingStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['published', 'rejected'], true)) {
            throw new \InvalidArgumentException('Unsupported moderation status.');
        }

        $this->db->beginTransaction();
        try {
            $pending = $this->db->prepare(
                "SELECT user_id, file_size
                 FROM torrents
                 WHERE id = ?
                   AND status_id = (SELECT id FROM statuses WHERE name = 'pending')"
            );
            $pending->execute([$id]);
            $torrent = $pending->fetch(\PDO::FETCH_ASSOC);
            if (!$torrent) {
                $this->db->commit();
                return false;
            }

            $statement = $this->db->prepare(
                "UPDATE torrents
                 SET status_id = (SELECT id FROM statuses WHERE name = :status),
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND status_id = (SELECT id FROM statuses WHERE name = 'pending')"
            );
            $statement->execute([':status' => $status, ':id' => $id]);
            if ($statement->rowCount() !== 1) {
                $this->db->commit();
                return false;
            }

            if ($status === 'published') {
                $credit = $this->db->prepare(
                    'UPDATE users SET uploaded_bytes = uploaded_bytes + :file_size WHERE id = :user_id'
                );
                $credit->execute([
                    ':file_size' => (int) $torrent['file_size'],
                    ':user_id' => (int) $torrent['user_id'],
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function recordDownload(int $userId, int $torrentId): void
    {
        $this->db->beginTransaction();
        try {
            $download = $this->db->prepare(
                'UPDATE users
                 SET downloaded_bytes = downloaded_bytes + (
                     SELECT file_size FROM torrents WHERE id = ?
                 )
                 WHERE id = ?'
            );
            $download->execute([$torrentId, $userId]);

            $statement = $this->db->prepare(
                "INSERT INTO torrent_downloads (user_id, torrent_id)
                 VALUES (:user_id, :torrent_id)
                 ON CONFLICT(user_id, torrent_id)
                 DO UPDATE SET downloaded_at = CURRENT_TIMESTAMP"
            );
            $statement->execute([
                ':user_id' => $userId,
                ':torrent_id' => $torrentId,
            ]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function getTransferStats(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT uploaded_bytes, downloaded_bytes FROM users WHERE id = ?'
        );
        $statement->execute([$userId]);
        $stats = $statement->fetch(\PDO::FETCH_ASSOC);

        return $stats ?: null;
    }

    public function getCategories(): array
    {
        return $this->db
            ->query('SELECT id, name FROM categories ORDER BY name')
            ->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getUsers(): array
    {
        return $this->db
            ->query("SELECT id, username FROM users WHERE status = 'active' ORDER BY username")
            ->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getStatuses(): array
    {
        return $this->db
            ->query('SELECT id, name FROM statuses ORDER BY id')
            ->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getStatusId(string $name): int
    {
        $statement = $this->db->prepare('SELECT id FROM statuses WHERE name = ?');
        $statement->execute([$name]);

        return (int) $statement->fetchColumn();
    }

    public function fileNameExists(string $fileName, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM torrents WHERE file_name = :file_name';
        $params = [':file_name' => $fileName];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params[':id'] = $excludeId;
        }

        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        return $statement->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO torrents
                (user_id, category_id, status_id, title, description,
                 file_name, file_size, image_path, torrent_file_path, seeders, leechers)
             VALUES
                (:user_id, :category_id, :status_id, :title, :description,
                 :file_name, :file_size, :image_path, :torrent_file_path, :seeders, :leechers)"
        );
        $statement->execute($data);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $statement = $this->db->prepare(
            "UPDATE torrents
             SET user_id = :user_id,
                 category_id = :category_id,
                 status_id = :status_id,
                 title = :title,
                 description = :description,
                 file_name = :file_name,
                 file_size = :file_size,
                 image_path = :image_path,
                 torrent_file_path = :torrent_file_path,
                 seeders = :seeders,
                 leechers = :leechers,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        );

        return $statement->execute($data);
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM torrents WHERE id = ?');

        return $statement->execute([$id]);
    }

    public function getnbTorrents(): int
    {
        $statement = $this->db->query(
            "SELECT COUNT(*)
             FROM torrents t
             JOIN statuses s ON s.id = t.status_id
             WHERE s.name = 'published'"
        );
        return (int) $statement->fetchColumn();
    }
}
