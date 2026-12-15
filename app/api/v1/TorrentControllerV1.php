<?php

namespace app\api\v1;

use app\models\TorrentModel;

class TorrentControllerV1
{
    private $model;

    public function __construct($db)
    {
        $this->model = new TorrentModel($db);
    }

    public function show($id): void
    {
        $torrent = $this->model->find((int) $id);
        if ($torrent === null) {
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }

        \Reponse::ok($torrent);
    }

    public function list(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'category_id' => (int) ($_GET['category_id'] ?? 0),
            'page' => (int) ($_GET['page'] ?? 1),
            'sort' => $_GET['sort'] ?? 'created_at',
            'direction' => $_GET['direction'] ?? 'desc',
        ];

        \Reponse::ok($this->model->getAll($filters));
    }
}
