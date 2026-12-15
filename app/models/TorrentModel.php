<?php


namespace app\models;

class TorrentModel
{
    private const ALLOWED_STATUS_TRANSITIONS = [
        'pending' => ['published', 'rejected'],
        'published' => [],
        'rejected' => [],
    ];

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public static function valider(array $data): array
    {
        $errors = [];
        $title = $data['title'] ?? null;
        $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT);
        $fileName = $data['file_name'] ?? null;
        $fileSize = filter_var($data['file_size'] ?? null, FILTER_VALIDATE_INT);

        if (!is_string($title) || trim($title) === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif (strlen(trim($title)) > 255) {
            $errors['title'] = 'Le titre ne doit pas dépasser 255 caractères.';
        }

        if ($categoryId === false || $categoryId < 1) {
            $errors['category_id'] = 'Sélectionnez une catégorie.';
        }

        if ($fileSize === false || $fileSize < 0) {
            $errors['file_size'] = 'Saisissez une taille en octets supérieure ou égale à zéro.';
        }

        if (!is_string($fileName)
            || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _.-]{0,79}$/u', trim($fileName))
            || preg_match('/[ .]$/u', trim($fileName))
            || preg_match('/\.(torrent|jpe?g|png|gif|webp)$/i', trim($fileName))
            || preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/i', trim($fileName))) {
            $errors['file_name'] = 'Saisissez un nom de fichier valide, sans extension.';
        }

        return $errors;
    }

    public function getAll(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;
        $sortColumns = [
            'created_at' => 't.created_at',
            'title' => 't.title',
            'file_size' => 't.file_size',
            'seeders' => 't.seeders',
            'leechers' => 't.leechers',
        ];
        $sort = is_string($filters['sort'] ?? null) && isset($sortColumns[$filters['sort']])
            ? $filters['sort']
            : 'created_at';
        $direction = is_string($filters['direction'] ?? null)
            ? strtolower($filters['direction'])
            : 'desc';
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $where = ["s.name = 'published'", 't.deleted_at IS NULL'];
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
             ORDER BY {$sortColumns[$sort]} " . strtoupper($direction) . ", t.id DESC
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
            'sort' => $sort,
            'direction' => $direction,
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
             WHERE t.id = ?
               AND t.deleted_at IS NULL"
        );
        $statement->execute([$id]);
        $torrent = $statement->fetch(\PDO::FETCH_ASSOC);

        return $torrent ?: null;
    }

    public function getStatusHistory(int $torrentId): array
    {
        $statement = $this->db->prepare(
            'SELECT old_status, new_status, actor_username, changed_at
             FROM torrent_status_history
             WHERE torrent_id = :torrent_id
             ORDER BY changed_at ASC, id ASC'
        );
        $statement->execute([':torrent_id' => $torrentId]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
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
               AND t.deleted_at IS NULL
             ORDER BY t.created_at ASC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getDeletedTorrents(): array
    {
        return $this->db->query(
            "SELECT t.id, t.title, t.image_path, t.torrent_file_path, t.deleted_at,
                    u.id AS user_id, u.username
             FROM torrents t
             JOIN users u ON u.id = t.user_id
             WHERE t.deleted_at IS NOT NULL
             ORDER BY t.deleted_at DESC, t.id DESC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findDeleted(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT t.id, t.title, t.image_path, t.torrent_file_path, t.deleted_at,
                    u.id AS user_id, u.username
             FROM torrents t
             JOIN users u ON u.id = t.user_id
             WHERE t.id = ? AND t.deleted_at IS NOT NULL"
        );
        $statement->execute([$id]);
        $torrent = $statement->fetch(\PDO::FETCH_ASSOC);

        return $torrent ?: null;
    }

    public function restore(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE torrents
             SET deleted_at = NULL,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NOT NULL'
        );
        $statement->execute([$id]);

        return $statement->rowCount() === 1;
    }

    public function permanentlyDelete(int $id): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM torrents WHERE id = ? AND deleted_at IS NOT NULL'
        );
        $statement->execute([$id]);

        return $statement->rowCount() === 1;
    }

    public function hasUploadPathInUse(string $path): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1
             FROM torrents
             WHERE image_path = :path OR torrent_file_path = :path
             LIMIT 1'
        );
        $statement->execute([':path' => $path]);

        return $statement->fetchColumn() !== false;
    }

    public function setPendingStatus(int $id, string $status, int $actorUserId, string $actorUsername): bool
    {
        $this->assertAllowedStatusTransition('pending', $status);

        $this->db->beginTransaction();
        try {
            $pending = $this->db->prepare(
                "SELECT t.user_id, t.file_size, s.name AS status_name
                 FROM torrents t
                 JOIN statuses s ON s.id = t.status_id
                 WHERE t.id = ?
                   AND t.deleted_at IS NULL
                   AND s.name = 'pending'"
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
                   AND deleted_at IS NULL
                   AND status_id = (SELECT id FROM statuses WHERE name = 'pending')"
            );
            $statement->execute([':status' => $status, ':id' => $id]);
            if ($statement->rowCount() !== 1) {
                $this->db->commit();
                return false;
            }

            $this->recordStatusChange($id, $torrent['status_name'], $status, $actorUserId, $actorUsername);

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
            $torrentStatement = $this->db->prepare(
                'SELECT file_size FROM torrents WHERE id = ? AND deleted_at IS NULL'
            );
            $torrentStatement->execute([$torrentId]);
            $fileSize = $torrentStatement->fetchColumn();
            if ($fileSize === false) {
                throw new \RuntimeException('Torrent is unavailable.');
            }

            $download = $this->db->prepare(
                'UPDATE users
                 SET downloaded_bytes = downloaded_bytes + :file_size
                 WHERE id = :user_id'
            );
            $download->execute([
                ':file_size' => (int) $fileSize,
                ':user_id' => $userId,
            ]);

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
        $statusStatement = $this->db->prepare('SELECT name FROM statuses WHERE id = :status_id');
        $statusStatement->execute([':status_id' => $data['status_id']]);
        if ($statusStatement->fetchColumn() !== 'pending') {
            throw new \InvalidArgumentException('New torrents must start with pending status.');
        }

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

    public function update(int $id, array $data, int $actorUserId, string $actorUsername): bool
    {
        $data['id'] = $id;
        $this->db->beginTransaction();
        try {
            $currentStatus = $this->db->prepare(
                'SELECT s.name
                 FROM torrents t
                 JOIN statuses s ON s.id = t.status_id
                 WHERE t.id = :id AND t.deleted_at IS NULL'
            );
            $currentStatus->execute([':id' => $id]);
            $oldStatus = $currentStatus->fetchColumn();

            if ($oldStatus === false) {
                $this->db->commit();
                return false;
            }

            $newStatusStatement = $this->db->prepare('SELECT name FROM statuses WHERE id = :status_id');
            $newStatusStatement->execute([':status_id' => $data['status_id']]);
            $newStatus = $newStatusStatement->fetchColumn();
            if ($newStatus === false) {
                throw new \InvalidArgumentException('Unsupported torrent status.');
            }
            if ($oldStatus !== $newStatus) {
                $this->assertAllowedStatusTransition($oldStatus, $newStatus);
                throw new \InvalidArgumentException('Status changes must use the moderation workflow.');
            }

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
                 WHERE id = :id
                   AND deleted_at IS NULL"
            );
            $statement->execute($data);

            if ($statement->rowCount() === 1 && $oldStatus !== $newStatus) {
                $this->recordStatusChange($id, $oldStatus, $newStatus, $actorUserId, $actorUsername);
            }

            $this->db->commit();
            return $statement->rowCount() === 1;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function recordStatusChange(
        int $torrentId,
        string $oldStatus,
        string $newStatus,
        int $actorUserId,
        string $actorUsername
    ): void {
        $statement = $this->db->prepare(
            'INSERT INTO torrent_status_history
                (torrent_id, old_status, new_status, actor_user_id, actor_username)
             VALUES
                (:torrent_id, :old_status, :new_status, :actor_user_id, :actor_username)'
        );
        $statement->execute([
            ':torrent_id' => $torrentId,
            ':old_status' => $oldStatus,
            ':new_status' => $newStatus,
            ':actor_user_id' => $actorUserId,
            ':actor_username' => $actorUsername,
        ]);
    }

    private function assertAllowedStatusTransition(string $oldStatus, string $newStatus): void
    {
        if (!in_array($newStatus, self::ALLOWED_STATUS_TRANSITIONS[$oldStatus] ?? [], true)) {
            throw new \InvalidArgumentException('Unsupported torrent status transition.');
        }
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE torrents
             SET deleted_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?
               AND deleted_at IS NULL'
        );
        $statement->execute([$id]);

        return $statement->rowCount() === 1;
    }

    public function getnbTorrents(): int
    {
        $statement = $this->db->query(
            "SELECT COUNT(*)
             FROM torrents t
             JOIN statuses s ON s.id = t.status_id
             WHERE s.name = 'published'
               AND t.deleted_at IS NULL"
        );
        return (int) $statement->fetchColumn();
    }
}
