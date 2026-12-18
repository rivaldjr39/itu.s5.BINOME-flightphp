<?php

use app\api\v1\TorrentControllerV1;
use app\api\v2\TorrentControllerV2;

require_once __DIR__ . '/Reponse.php';

$torrentControllerV1 = new TorrentControllerV1(Flight::db());
$torrentControllerV2 = new TorrentControllerV2(Flight::db());

Flight::group('/api/V1', function () use ($torrentControllerV1) {
    Flight::route('GET /torrents/@id', [$torrentControllerV1, 'show']);
    Flight::route('GET /torrents', [$torrentControllerV1, 'list']);
    Flight::route('POST /torrents', [$torrentControllerV1, 'create']);
    Flight::route('PUT /torrents/@id', [$torrentControllerV1, 'update']);
    Flight::route('DELETE /torrents/@id', [$torrentControllerV1, 'delete']);
});

Flight::group('/api/v2', function () use ($torrentControllerV2) {
    Flight::route('GET /torrents/@id', [$torrentControllerV2, 'show']);
    Flight::route('GET /torrents', [$torrentControllerV2, 'list']);
    Flight::route('POST /torrents', [$torrentControllerV2, 'create']);
    Flight::route('PUT /torrents/@id', [$torrentControllerV2, 'update']);
    Flight::route('DELETE /torrents/@id', [$torrentControllerV2, 'delete']);
});
