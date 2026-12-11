<?php

namespace app\models;

use PDO;

class AuditLogModel
{
    private $db;

    private const ACTION_LABELS = [
        'login_failed' => 'Échec de connexion',
        'torrent_soft_deleted' => 'Suppression logique d’un torrent',
        'torrent_restored' => 'Restauration d’un torrent',
        'torrent_hard_deleted' => 'Suppression définitive d’un torrent',
    ];

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function record(
        string $action,
        ?int $actorUserId = null,
        ?string $actorUsername = null,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetUsername = null,
        ?string $targetLabel = null
    ): void {
        if (!isset(self::ACTION_LABELS[$action])) {
            throw new \InvalidArgumentException('Unsupported audit action.');
        }

        $statement = $this->db->prepare(
            'INSERT INTO audit_logs
                (action, actor_user_id, actor_username, target_type, target_id,
                 target_username, target_label)
             VALUES
                (:action, :actor_user_id, :actor_username, :target_type, :target_id,
                 :target_username, :target_label)'
        );
        $statement->execute([
            ':action' => $action,
            ':actor_user_id' => $actorUserId,
            ':actor_username' => $actorUsername,
            ':target_type' => $targetType,
            ':target_id' => $targetId,
            ':target_username' => $targetUsername,
            ':target_label' => $targetLabel,
        ]);
    }

    public function getActionLabels(): array
    {
        return self::ACTION_LABELS;
    }

    public function getEvents(array $filters): array
    {
        $pageSize = 25;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $where = [];
        $params = [];

        if (isset(self::ACTION_LABELS[$filters['action'] ?? ''])) {
            $where[] = 'action = :action';
            $params[':action'] = $filters['action'];
        }
        if (($filters['user'] ?? '') !== '') {
            $where[] = '(actor_username LIKE :user OR target_username LIKE :user)';
            $params[':user'] = '%' . $filters['user'] . '%';
        }
        if (($filters['from'] ?? '') !== '') {
            $where[] = 'created_at >= :date_from';
            $params[':date_from'] = $filters['from'] . ' 00:00:00';
        }
        if (($filters['to'] ?? '') !== '') {
            $where[] = "created_at < datetime(:date_to, '+1 day')";
            $params[':date_to'] = $filters['to'];
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $countStatement = $this->db->prepare('SELECT COUNT(*) FROM audit_logs' . $whereSql);
        $countStatement->execute($params);
        $total = (int) $countStatement->fetchColumn();
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);

        $statement = $this->db->prepare(
            'SELECT id, action, actor_username, target_type, target_id,
                    target_username, target_label, created_at
             FROM audit_logs' . $whereSql . '
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $pageSize,
            'pages' => $pages,
        ];
    }
}
