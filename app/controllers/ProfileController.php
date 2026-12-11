<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\ProfileModel;
use app\utils\ByteFormatter;
use Flight;
use PDOException;

class ProfileController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new ProfileModel($db);
    }

    public function show(array $errors = [], array $values = []): void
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
            'errors' => $errors,
            'message' => trim((string) ($_GET['message'] ?? '')),
            'profileValues' => $values ?: [
                'username' => $user['username'],
                'email' => $user['email'],
            ],
        ]);
    }

    public function update(): void
    {
        $sessionUser = AuthModel::user();
        if ($sessionUser === null) {
            Flight::halt(403, 'Connectez-vous pour modifier votre profil.');
        }

        $values = [
            'username' => trim((string) ($_POST['username'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];
        $errors = [];

        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            $errors['general'] = 'Votre formulaire a expiré. Veuillez réessayer.';
        }
        if (strlen($values['username']) < 3 || strlen($values['username']) > 50) {
            $errors['username'] = 'Le nom d’utilisateur doit contenir entre 3 et 50 caractères.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        if (!$errors) {
            try {
                $emailChanged = strtolower($values['email']) !== strtolower($sessionUser['email']);
                $this->model->updateUser((int) $sessionUser['id'], $values['username'], $values['email']);
                AuthModel::syncProfile((int) $sessionUser['id'], $values['username'], strtolower($values['email']));
                if ($emailChanged) {
                    Flight::redirect('/login?message=' . urlencode(
                        'Adresse e-mail modifiée. Vérifiez la nouvelle adresse ou demandez un nouveau lien de vérification.'
                    ));
                    return;
                }
                Flight::redirect('/profile?message=' . urlencode('Profil mis à jour.'));
                return;
            } catch (PDOException $exception) {
                $errors['general'] = 'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).';
            }
        }

        $this->show($errors, $values);
    }
}
