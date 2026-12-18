<?php

namespace app\api\v1;

class TorrentPresenterV1
{
    public static function presenter(array $torrent): array
    {
        return $torrent;
    }
}