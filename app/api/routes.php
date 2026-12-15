<?php 
Flight::group('/api/V1', function(){
    Flight::route('GET /torrents/@id', [TorrentControllerV1::class, 'show']);
});