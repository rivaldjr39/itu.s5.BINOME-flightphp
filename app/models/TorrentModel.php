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
        $where = [];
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
            "SELECT COUNT(*) FROM torrents t {$whereSql}"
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

    public function create(array $data): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO torrents
                (user_id, category_id, status_id, title, description,
                 file_name, file_size, seeders, leechers)
             VALUES
                (:user_id, :category_id, :status_id, :title, :description,
                 :file_name, :file_size, :seeders, :leechers)"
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
        $statement = $this->db->query('SELECT COUNT(*) FROM torrents');
        return (int) $statement->fetchColumn();
    }
}
