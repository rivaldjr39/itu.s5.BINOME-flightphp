<?php

namespace app\models;

use DateTimeImmutable;
use InvalidArgumentException;

class AdminDashboardModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getSummary(int $periodDays): array
    {
        if (!in_array($periodDays, [7, 30, 90], true)) {
            throw new InvalidArgumentException('Unsupported dashboard period.');
        }

        $summary = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE status = 'active') AS active_users,
                (SELECT COUNT(*) FROM torrents t
                 JOIN statuses s ON s.id = t.status_id
                 WHERE s.name = 'published'
                   AND t.deleted_at IS NULL) AS published_torrents,
                (SELECT COUNT(*) FROM torrents t
                 JOIN statuses s ON s.id = t.status_id
                 WHERE s.name = 'pending'
                   AND t.deleted_at IS NULL) AS pending_torrents"
        )->fetch(\PDO::FETCH_ASSOC);

        $periodModifier = '-' . $periodDays . ' days';
        $periodStatement = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM users
                 WHERE status = 'active'
                   AND created_at >= datetime('now', :users_period)) AS new_users,
                (SELECT COUNT(*) FROM torrents
                 WHERE deleted_at IS NULL
                 AND created_at >= datetime('now', :torrents_period)) AS new_torrents,
                (SELECT COUNT(*) FROM torrent_downloads d
                 JOIN torrents t ON t.id = d.torrent_id
                 WHERE t.deleted_at IS NULL
                 AND d.downloaded_at >= datetime('now', :downloads_period)) AS downloads"
        );
        $periodStatement->execute([
            ':users_period' => $periodModifier,
            ':torrents_period' => $periodModifier,
            ':downloads_period' => $periodModifier,
        ]);
        $periodStats = $periodStatement->fetch(\PDO::FETCH_ASSOC);

        $activity = $this->getDownloadActivity($periodDays, $periodModifier);
        $recentStatement = $this->db->query(
            "SELECT t.id, t.title, t.created_at, c.name AS category_name,
                    u.username, s.name AS status_name
             FROM torrents t
             JOIN categories c ON c.id = t.category_id
             JOIN users u ON u.id = t.user_id
             JOIN statuses s ON s.id = t.status_id
             WHERE t.deleted_at IS NULL
             ORDER BY t.created_at DESC
             LIMIT 6"
        );

        return [
            'active_users' => (int) $summary['active_users'],
            'published_torrents' => (int) $summary['published_torrents'],
            'pending_torrents' => (int) $summary['pending_torrents'],
            'new_users' => (int) $periodStats['new_users'],
            'new_torrents' => (int) $periodStats['new_torrents'],
            'downloads' => (int) $periodStats['downloads'],
            'activity' => $activity,
            'recent_torrents' => $recentStatement->fetchAll(\PDO::FETCH_ASSOC),
        ];
    }

    private function getDownloadActivity(int $periodDays, string $periodModifier): array
    {
        $bucketExpression = $periodDays === 7
            ? 'date(downloaded_at)'
            : "date(downloaded_at, '-' || ((CAST(strftime('%w', downloaded_at) AS INTEGER) + 6) % 7) || ' days')";

        $statement = $this->db->prepare(
            "SELECT {$bucketExpression} AS bucket, COUNT(*) AS downloads
             FROM torrent_downloads d
             JOIN torrents t ON t.id = d.torrent_id
             WHERE t.deleted_at IS NULL
               AND d.downloaded_at >= datetime('now', ?)
             GROUP BY bucket
             ORDER BY bucket"
        );
        $statement->execute([$periodModifier]);
        $counts = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $counts[$row['bucket']] = (int) $row['downloads'];
        }

        $today = new DateTimeImmutable('today');
        if ($periodDays === 7) {
            $cursor = $today->modify('-6 days');
            $lastBucket = $today;
        } else {
            $periodStart = $today->modify('-' . ($periodDays - 1) . ' days');
            $cursor = $periodStart->modify('monday this week');
            $lastBucket = $today->modify('monday this week');
        }

        $activity = [];
        while ($cursor <= $lastBucket) {
            $bucket = $cursor->format('Y-m-d');
            $activity[] = [
                'bucket' => $bucket,
                'label' => $periodDays === 7 ? $cursor->format('d/m') : $cursor->format('d/m'),
                'downloads' => $counts[$bucket] ?? 0,
            ];
            $cursor = $cursor->modify($periodDays === 7 ? '+1 day' : '+1 week');
        }

        return $activity;
    }
}
