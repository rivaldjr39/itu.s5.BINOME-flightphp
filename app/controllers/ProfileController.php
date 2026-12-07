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

        Flight::render('profile/show', [
            'profile' => $user,
            'uploads' => $uploads,
            'downloads' => $downloads,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }
}
