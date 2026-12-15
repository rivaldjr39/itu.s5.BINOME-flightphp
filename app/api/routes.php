<?php

use app\api\v1\TorrentControllerV1;

require_once __DIR__ . '/Reponse.php';

$torrentControllerV1 = new TorrentControllerV1(Flight::db());

Flight::group('/api/V1', function () use ($torrentControllerV1) {
    Flight::route('GET /torrents/@id', [$torrentControllerV1, 'show']);
    Flight::route('GET /torrents', [$torrentControllerV1, 'list']);
    Flight::route('POST /torrents', [$torrentControllerV1, 'create']);
    Flight::route('PUT /torrents/@id', [$torrentControllerV1, 'update']);
    Flight::route('DELETE /torrents/@id', [$torrentControllerV1, 'delete']);
});
