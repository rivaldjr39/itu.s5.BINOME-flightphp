<?php

use app\models\TorrentModel;


class TorrentControllerV1
{   
    private $model;
    private $db;
    private $auditLog;

    public function __construct($db)
    {
        $this->db = $db;
        $this->model = new TorrentModel($db);
        $this->auditLog = new AuditLogModel($db);
    }

     public function show($id): array
     {
         $torrent = $this->model->findById($id);
         Flight::json($torrent);
     }

}