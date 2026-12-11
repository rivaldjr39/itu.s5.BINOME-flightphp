<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\ProfileModel;
use app\utils\ByteFormatter;
use app\utils\EmailVerificationMailer;
use Flight;
use PDOException;

class ProfileController
{
    private $db;
    private $model;
    private $emailMailer;

    public function __construct($db, EmailVerificationMailer $emailMailer)
    {
        $this->db = $db;
        $this->model = new ProfileModel($db);
        $this->emailMailer = $emailMailer;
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
            $emailChanged = strtolower($values['email']) !== strtolower($sessionUser['email']);
            if ($emailChanged && !$this->emailMailer->isConfigured()) {
                $errors['general'] = 'Le service de vérification par e-mail n’est pas configuré.';
            }
        }

        if (!$errors) {
            try {
                $this->db->beginTransaction();
                $this->model->updateUser((int) $sessionUser['id'], $values['username']);
                if ($emailChanged) {
                    $token = $this->model->requestEmailChange((int) $sessionUser['id'], $values['email']);
                    if ($token === null) {
                        $this->db->rollBack();
                        $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
                    } elseif (!$this->emailMailer->send(strtolower($values['email']), $token)) {
                        $this->db->rollBack();
                        $errors['general'] = 'Le lien de confirmation n’a pas pu être envoyé. Votre adresse actuelle est conservée.';
                    } else {
                        $this->db->commit();
                        AuthModel::syncProfile(
                            (int) $sessionUser['id'],
                            $values['username'],
                            $sessionUser['email']
                        );
                        Flight::redirect('/profile?message=' . urlencode(
                            'Un lien a été envoyé à la nouvelle adresse. Votre adresse actuelle reste active jusqu’à confirmation.'
                        ));
                        return;
                    }
                } else {
                    $this->db->commit();
                    AuthModel::syncProfile(
                        (int) $sessionUser['id'],
                        $values['username'],
                        $sessionUser['email']
                    );
                    Flight::redirect('/profile?message=' . urlencode('Profil mis à jour.'));
                    return;
                }
            } catch (PDOException $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $errors['general'] = 'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).';
            }
        }

        $this->show($errors, $values);
    }
}
