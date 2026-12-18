<?php

namespace app\api;

class TorrentPresenterV2
{
    public static function presenter(array $torrent): array
    {
        return [
            'id' => (int) $torrent['id'],
            'titre' => $torrent['title'],
            'description' => $torrent['description'],
            'categorie' => $torrent['category_name'] ?? null,
            'taille' => [
                'valeur' => (int) $torrent['file_size'],
                'unite' => 'octets',
            ],
            'statut' => $torrent['status_name'],
            'date_publication' => substr((string) $torrent['created_at'], 0, 10),
            'auteur' => $torrent['username'] ?? null,
            'seeders' => (int) $torrent['seeders'],
            'leechers' => (int) $torrent['leechers'],
        ];
    }
}