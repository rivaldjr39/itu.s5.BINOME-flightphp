<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\ProfileModel;
use app\utils\ByteFormatter;
use Flight;

class ProfileController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new ProfileModel($db);
    }

    public function show(): void
    {
        $sessionUser = AuthModel::user();
        if ($sessionUser === null) {
            Flight::halt(403, 'Connectez-vous pour consulter votre profil.');
        }

        $user = $this->model->findUser((int) $sessionUser['id']);
        if ($user === null) {
            Flight::halt(404, 'Profil introuvable.');
        }

        AuthModel::syncTransferStats((int) $user['id'], $user);
        $uploadedBytes = (int) $user['uploaded_bytes'];
        $downloadedBytes = (int) $user['downloaded_bytes'];
        $user['formatted_uploaded_bytes'] = ByteFormatter::format($uploadedBytes);
        $user['formatted_downloaded_bytes'] = ByteFormatter::format($downloadedBytes);
        $user['formatted_ratio'] = $downloadedBytes > 0
            ? number_format($uploadedBytes / $downloadedBytes, 2, ',', ' ')
            : ($uploadedBytes > 0 ? '∞' : '0,00');
        $user['role_label'] = ($user['role'] ?? '') === 'admin' ? 'Administrateur' : 'Membre';

        $uploads = $this->model->getUploads((int) $user['id']);
        foreach ($uploads as &$torrent) {
            $torrent['formatted_file_size'] = ByteFormatter::format((float) $torrent['file_size']);
        }
        unset($torrent);

        $downloads = $this->model->getDownloads((int) $user['id']);
        foreach ($downloads as &$torrent) {
            $torrent['formatted_file_size'] = ByteFormatter::format((float) $torrent['file_size']);
        }
        unset($torrent);

        $uploadPreview = array_slice($uploads, 0, 5);
        $moreUploads = array_slice($uploads, 5);
        $downloadPreview = array_slice($downloads, 0, 5);
        $moreDownloads = array_slice($downloads, 5);

        Flight::render('profile/show', [
            'profile' => $user,
            'uploads' => $uploads,
            'uploadPreview' => $uploadPreview,
            'moreUploads' => $moreUploads,
            'downloads' => $downloads,
            'downloadPreview' => $downloadPreview,
            'moreDownloads' => $moreDownloads,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }
}
