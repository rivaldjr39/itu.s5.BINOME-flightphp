<?php

use app\api\v1\TorrentControllerV1;

$torrentControllerV1 = new TorrentControllerV1(Flight::db());

Flight::group('/api/V1', function () use ($torrentControllerV1) {
    Flight::route('GET /torrents/@id', [$torrentControllerV1, 'show']);
    Flight::route('GET /torrents', [$torrentControllerV1, 'list']);
});
