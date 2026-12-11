<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\AuditLogModel;
use app\models\TorrentModel;
use app\utils\ByteFormatter;
use Flight;

class TorrentController
{
    private const MAX_IMAGE_SIZE = 5242880;
    private const MAX_TORRENT_SIZE = 10485760;

    private $model;
    private $db;
    private $auditLog;

    public function __construct($db)
    {
        $this->db = $db;
        $this->model = new TorrentModel($db);
        $this->auditLog = new AuditLogModel($db);
    }

    public function index(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'category_id' => (int) ($_GET['category_id'] ?? 0),
            'page' => (int) ($_GET['page'] ?? 1),
            'sort' => $_GET['sort'] ?? 'created_at',
            'direction' => $_GET['direction'] ?? 'desc',
        ];
        $result = $this->model->getAll($filters);
        $filters['sort'] = $result['sort'];
        $filters['direction'] = $result['direction'];

        Flight::render('torrents/index', [
            'result' => $result,
            'categories' => $this->model->getCategories(),
            'NbTorrents' => $this->model->getnbTorrents(),
            'filters' => $filters,
            'message' => $_GET['message'] ?? null,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }

    public function pending(): void
    {
        $this->requireAdmin();
        $torrents = $this->model->getPendingTorrents();
        foreach ($torrents as &$torrent) {
            $torrent['formatted_file_size'] = ByteFormatter::format((float) $torrent['file_size']);
        }
        unset($torrent);

        Flight::render('torrents/pending', [
            'torrents' => $torrents,
            'message' => $_GET['message'] ?? null,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }

    public function deleted(): void
    {
        $this->requireAdmin();

        Flight::render('torrents/deleted', [
            'torrents' => $this->model->getDeletedTorrents(),
            'message' => $_GET['message'] ?? null,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }

    public function restore($id): void
    {
        $this->requireAdmin();
        $this->requireCsrf();

        $id = (int) $id;
        $torrent = $this->model->findDeleted($id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent supprimé introuvable.');
        }

        $actor = AuthModel::user();
        $this->db->beginTransaction();
        try {
            $restored = $this->model->restore($id);
            if ($restored) {
                $this->auditLog->record(
                    'torrent_restored',
                    (int) $actor['id'],
                    $actor['username'],
                    'torrent',
                    $id,
                    $torrent['username'],
                    $torrent['title']
                );
            }

            if ($restored) {
                $this->db->commit();
            } else {
                $this->db->rollBack();
            }
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        if (!$restored) {
            Flight::halt(404, 'Torrent supprimé introuvable.');
        }

        Flight::redirect('/admin/torrents/deleted?message=' . urlencode('Torrent restauré.'));
    }

    public function permanentlyDelete($id): void
    {
        $this->requireAdmin();
        $this->requireCsrf();

        $torrent = $this->model->findDeleted((int) $id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent supprimé introuvable.');
        }

        $actor = AuthModel::user();
        $this->db->beginTransaction();
        try {
            $deleted = $this->model->permanentlyDelete((int) $id);
            if ($deleted) {
                $this->auditLog->record(
                    'torrent_hard_deleted',
                    (int) $actor['id'],
                    $actor['username'],
                    'torrent',
                    (int) $id,
                    $torrent['username'],
                    $torrent['title']
                );
            }

            if ($deleted) {
                $this->db->commit();
            } else {
                $this->db->rollBack();
            }
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        if (!$deleted) {
            Flight::halt(404, 'Torrent supprimé introuvable.');
        }

        $this->removePurgedTorrentFiles($torrent);
        Flight::redirect('/admin/torrents/deleted?message=' . urlencode('Torrent supprimé définitivement.'));
    }

    public function moderate($id): void
    {
        $this->requireAdmin();
        $this->requireCsrf();

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['published', 'rejected'], true)) {
            Flight::halt(400, 'Statut de modération invalide.');
        }

        if ($this->model->find((int) $id) === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }
        $actor = AuthModel::user();
        if (!$this->model->setPendingStatus((int) $id, $status, (int) $actor['id'], (string) $actor['username'])) {
            Flight::redirect('/admin/torrents/pending?message=' . urlencode('Ce torrent a déjà été traité.'));
            return;
        }

        $message = $status === 'published' ? 'Torrent publié.' : 'Torrent rejeté.';
        Flight::redirect('/admin/torrents/pending?message=' . urlencode($message));
    }

    public function download($id): void
    {
        $torrent = $this->model->find((int) $id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        $user = AuthModel::user();
        $isAdmin = AuthModel::isAdmin();
        $isOwner = (int) ($user['id'] ?? 0) === (int) $torrent['user_id'];
        if ($torrent['status_name'] !== 'published' && !$isAdmin && !$isOwner) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        $relativePath = $torrent['torrent_file_path'] ?? '';
        if (!is_string($relativePath)
            || !preg_match('#^/uploads/torrents/[^/\\\\]{1,255}\.torrent$#u', $relativePath)) {
            Flight::halt(404, 'Fichier torrent introuvable.');
        }
        $filePath = __DIR__ . '/../../public' . $relativePath;
        if (!is_file($filePath)) {
            Flight::halt(404, 'Fichier torrent introuvable.');
        }

        if ($user === null) {
            Flight::halt(403, 'Connectez-vous pour télécharger ce torrent.');
        }
        $this->model->recordDownload((int) $user['id'], (int) $id);
        $stats = $this->model->getTransferStats((int) $user['id']);
        if ($stats !== null) {
            AuthModel::syncTransferStats((int) $user['id'], $stats);
        }

        $downloadName = (string) ($torrent['file_name'] ?? 'torrent');
        if (strtolower(pathinfo($downloadName, PATHINFO_EXTENSION)) !== 'torrent') {
            $downloadName .= '.torrent';
        }
        $downloadName = str_replace(["\r", "\n", '"', '\\'], '_', $downloadName);
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName);

        header('Content-Type: application/x-bittorrent');
        header("Content-Disposition: attachment; filename=\"{$fallbackName}\"; filename*=UTF-8''" . rawurlencode($downloadName));
        header('Content-Length: ' . (string) filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
    }

    public function show($id): void
    {
        $torrent = $this->model->find($id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        $torrent['formatted_file_size'] = ByteFormatter::format((float) $torrent['file_size']);
        $user = AuthModel::user();
        $isAdmin = AuthModel::isAdmin();
        $isOwner = (int) ($user['id'] ?? 0) === (int) $torrent['user_id'];
        if ($torrent['status_name'] !== 'published' && !$isAdmin && !$isOwner) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        Flight::render('torrents/show', [
            'torrent' => $torrent,
            'statusHistory' => $this->model->getStatusHistory((int) $id),
            'message' => $_GET['message'] ?? null,
            'user' => $user,
            'csrf' => AuthModel::csrfToken(),
            'canManage' => $isAdmin,
        ]);
    }

    public function create(): void
    {
        Flight::render('torrents/form', [
            'torrent' => $this->emptyTorrent(),
            'categories' => $this->model->getCategories(),
            'errors' => [],
            'editing' => false,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validatedData([], false);
        $user = AuthModel::user();
        $data['values']['user_id'] = (int) $user['id'];
        unset($data['errors']['user_id']);
        if ($data['errors']) {
            $this->renderForm($data['values'], $data['errors'], false);
            return;
        }

        $valuesBeforeUploads = $data['values'];
        try {
            $savedUploads = $this->saveUploads($data['uploads'], $data['values']['file_name']);
            $data['values'] = array_merge($data['values'], $savedUploads);
        } catch (\RuntimeException $exception) {
            $this->renderForm($data['values'], ['general' => $exception->getMessage()], false);
            return;
        }

        try {
            $id = $this->model->create($data['values']);
        } catch (\PDOException $exception) {
            $this->removeUploads($savedUploads);
            $this->renderForm(
                $valuesBeforeUploads,
                ['general' => 'Impossible de créer le torrent. Vérifiez les données sélectionnées.'],
                false
            );
            return;
        }

        Flight::redirect('/torrents/' . $id . '?message=' . urlencode('Torrent créé avec succès.'));
    }

    public function edit($id): void
    {
        $torrent = $this->model->find($id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }
        $this->requireOwnerOrAdmin($torrent);

        Flight::render('torrents/form', [
            'torrent' => array_merge($torrent, [
                'file_name' => $this->fileNameBase((string) ($torrent['file_name'] ?? '')),
            ]),
            'categories' => $this->model->getCategories(),
            'errors' => [],
            'editing' => true,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }

    public function update($id): void
    {
        if ($this->model->find($id) === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }
        $torrent = $this->model->find($id);
        $this->requireOwnerOrAdmin($torrent);
        $this->requireCsrf();

        $data = $this->validatedData($torrent, true);
        $data['values']['user_id'] = (int) $torrent['user_id'];
        unset($data['errors']['user_id']);
        if ($data['errors']) {
            $data['values']['id'] = $id;
            $this->renderForm($data['values'], $data['errors'], true);
            return;
        }

        $valuesBeforeUploads = $data['values'];
        try {
            $savedUploads = $this->saveUploads($data['uploads'], $data['values']['file_name'], $torrent);
            $data['values'] = array_merge($data['values'], $savedUploads);
        } catch (\RuntimeException $exception) {
            $data['values']['id'] = $id;
            $this->renderForm($data['values'], ['general' => $exception->getMessage()], true);
            return;
        }

        try {
            $actor = AuthModel::user();
            $this->model->update($id, $data['values'], (int) $actor['id'], (string) $actor['username']);
        } catch (\PDOException $exception) {
            $this->removeUploadsExcept($savedUploads, $torrent);
            $valuesBeforeUploads['id'] = $id;
            $this->renderForm($valuesBeforeUploads, ['general' => 'Impossible de modifier le torrent. Vérifiez les données sélectionnées.'], true);
            return;
        }

        $this->removeReplacedUploads($torrent, $savedUploads);
        Flight::redirect('/torrents/' . $id . '?message=' . urlencode('Torrent modifié avec succès.'));
    }

    public function delete($id): void
    {
        $torrent = $this->model->find($id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }
        $this->requireOwnerOrAdmin($torrent);
        $this->requireCsrf();

        $actor = AuthModel::user();
        $this->db->beginTransaction();
        try {
            $deleted = $this->model->delete((int) $id);
            if ($deleted) {
                $this->auditLog->record(
                    'torrent_soft_deleted',
                    (int) $actor['id'],
                    $actor['username'],
                    'torrent',
                    (int) $id,
                    $torrent['username'],
                    $torrent['title']
                );
            }

            if ($deleted) {
                $this->db->commit();
            } else {
                $this->db->rollBack();
            }
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        if (!$deleted) {
            Flight::halt(404, 'Torrent introuvable.');
        }
        Flight::redirect('/?message=' . urlencode('Torrent supprimé avec succès.'));
    }

    private function renderForm(array $torrent, array $errors, bool $editing): void
    {
        Flight::render('torrents/form', [
            'torrent' => $torrent,
            'categories' => $this->model->getCategories(),
            'errors' => $errors,
            'editing' => $editing,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
        ]);
    }

    private function validatedData(array $existing, bool $editing): array
    {
        $fileSizeInput = trim((string) ($_POST['file_size'] ?? ''));
        $fileSize = filter_var($fileSizeInput, FILTER_VALIDATE_FLOAT);
        $fileSizeIsValid = $fileSize !== false
            && is_finite((float) $fileSize)
            && $fileSize >= 0
            && $fileSize <= PHP_INT_MAX;
        $fileSizeBytes = $fileSizeIsValid
            ? (int) round($fileSize)
            : (int) ($existing['file_size'] ?? 0);

        $values = [
            'user_id' => (int) (AuthModel::user()['id'] ?? 0),
            'category_id' => (int) ($_POST['category_id'] ?? 0),
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'file_name' => trim((string) ($_POST['file_name'] ?? $this->fileNameBase((string) ($existing['file_name'] ?? '')))),
            'file_size' => $fileSizeBytes,
            'image_path' => $existing['image_path'] ?? null,
            'torrent_file_path' => $existing['torrent_file_path'] ?? null,
            'seeders' => (int) ($existing['seeders'] ?? 0),
            'leechers' => (int) ($existing['leechers'] ?? 0),
            'status_id' => (int) ($existing['status_id'] ?? $this->model->getStatusId('pending')),
        ];
        $errors = [];
        $uploads = [];

        if ($values['user_id'] <= 0) {
            $errors['user_id'] = 'Sélectionnez un utilisateur.';
        }
        if ($values['category_id'] <= 0) {
            $errors['category_id'] = 'Sélectionnez une catégorie.';
        }
        if ($values['title'] === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif (strlen($values['title']) > 255) {
            $errors['title'] = 'Le titre ne doit pas dépasser 255 caractères.';
        }
        if ($values['status_id'] <= 0) {
            $errors['status_id'] = 'Sélectionnez un statut.';
        }
        if (!$fileSizeIsValid) {
            $errors['file_size'] = 'Saisissez une taille en octets supérieure ou égale à zéro.';
        }
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _.-]{0,79}$/u', $values['file_name'])
            || preg_match('/[ .]$/u', $values['file_name'])
            || preg_match('/\.(torrent|jpe?g|png|gif|webp)$/i', $values['file_name'])
            || preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/i', $values['file_name'])) {
            $errors['file_name'] = 'Saisissez un nom de fichier valide, sans extension.';
        } elseif ($this->model->fileNameExists($values['file_name'], isset($existing['id']) ? (int) $existing['id'] : null)) {
            $errors['file_name'] = 'Ce nom de fichier est déjà utilisé.';
        }

        $this->validateUpload('torrent_file', 'torrent', $editing, $uploads, $errors);
        $this->validateUpload('image', 'image', $editing, $uploads, $errors);
        if ($editing && $values['file_name'] !== $this->fileNameBase((string) ($existing['file_name'] ?? ''))) {
            if (!empty($existing['torrent_file_path']) && !isset($uploads['torrent_file'])) {
                $errors['torrent_file'] = 'Sélectionnez un nouveau fichier .torrent pour changer le nom.';
            }
            if (!empty($existing['image_path']) && !isset($uploads['image'])) {
                $errors['image'] = 'Sélectionnez une nouvelle image pour changer le nom.';
            }
        }

        return ['values' => $values, 'errors' => $errors, 'uploads' => $uploads];
    }

    private function validateUpload(string $field, string $kind, bool $editing, array &$uploads, array &$errors): void
    {
        $upload = $_FILES[$field] ?? null;
        if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if (!$editing) {
                $errors[$field] = $kind === 'image'
                    ? 'Sélectionnez une image.'
                    : 'Sélectionnez un fichier .torrent.';
            }
            return;
        }

        if ((int) ($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[$field] = 'Le téléversement a échoué. Vérifiez la taille du fichier.';
            return;
        }

        $temporaryPath = (string) ($upload['tmp_name'] ?? '');
        $size = (int) ($upload['size'] ?? 0);
        $maxSize = $kind === 'image' ? self::MAX_IMAGE_SIZE : self::MAX_TORRENT_SIZE;
        if ($size <= 0 || $size > $maxSize || !is_uploaded_file($temporaryPath)) {
            $errors[$field] = $kind === 'image'
                ? 'L’image doit peser au maximum 5 Mo.'
                : 'Le fichier .torrent doit peser au maximum 10 Mo.';
            return;
        }

        if ($kind === 'image') {
            $imageInfo = @getimagesize($temporaryPath);
            $extensions = [
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_GIF => 'gif',
                IMAGETYPE_WEBP => 'webp',
            ];
            if ($imageInfo === false || !isset($extensions[$imageInfo[2]])) {
                $errors[$field] = 'L’image doit être au format JPG, PNG, GIF ou WebP.';
                return;
            }
            $uploads[$field] = [
                'temporary_path' => $temporaryPath,
                'extension' => $extensions[$imageInfo[2]],
                'size' => $size,
            ];
            return;
        }

        $originalName = (string) ($upload['name'] ?? '');
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'torrent') {
            $errors[$field] = 'Le fichier doit avoir l’extension .torrent.';
            return;
        }
        $uploads[$field] = [
            'temporary_path' => $temporaryPath,
            'extension' => 'torrent',
            'size' => $size,
        ];
    }

    private function saveUploads(array $uploads, string $fileName, array $existing = []): array
    {
        $saved = [];
        foreach ($uploads as $field => $upload) {
            $directory = $field === 'image' ? 'images' : 'torrents';
            $extension = $upload['extension'];
            $filename = $fileName . '.' . $extension;
            $absoluteDirectory = __DIR__ . '/../../public/uploads/' . $directory;
            if (!is_dir($absoluteDirectory)
                && !mkdir($absoluteDirectory, 0775, true)
                && !is_dir($absoluteDirectory)) {
                $this->removeUploadsExcept($saved, $existing);
                throw new \RuntimeException('Impossible de préparer le stockage des fichiers.');
            }

            $absolutePath = $absoluteDirectory . '/' . $filename;
            $pathKey = $field === 'image' ? 'image_path' : 'torrent_file_path';
            $relativePath = '/uploads/' . $directory . '/' . $filename;
            if (is_file($absolutePath) && $relativePath !== ($existing[$pathKey] ?? null)) {
                $this->removeUploadsExcept($saved, $existing);
                throw new \RuntimeException('Un fichier portant ce nom existe déjà.');
            }
            if (!move_uploaded_file($upload['temporary_path'], $absolutePath)) {
                $this->removeUploadsExcept($saved, $existing);
                throw new \RuntimeException('Impossible d’enregistrer le fichier téléversé.');
            }

            $saved[$pathKey] = $relativePath;
        }

        return $saved;
    }

    private function removeReplacedUploads(array $oldTorrent, array $newUploads): void
    {
        $replaced = [];
        foreach (['image_path', 'torrent_file_path'] as $pathKey) {
            if (isset($newUploads[$pathKey]) && $newUploads[$pathKey] !== ($oldTorrent[$pathKey] ?? null)) {
                $replaced[$pathKey] = $oldTorrent[$pathKey] ?? null;
            }
        }
        $this->removeUploads($replaced);
    }

    private function removeUploads(array $uploads): void
    {
        foreach (['image_path', 'torrent_file_path'] as $pathKey) {
            $path = $uploads[$pathKey] ?? null;
            if (!is_string($path)
                || !preg_match('#^/uploads/(?:images|torrents)/[^/\\\\]{1,255}$#u', $path)) {
                continue;
            }

            $absolutePath = __DIR__ . '/../../public' . $path;
            if (is_file($absolutePath)) {
                unlink($absolutePath);
            }
        }
    }

    private function removePurgedTorrentFiles(array $torrent): void
    {
        $uploadsRoot = realpath(__DIR__ . '/../../public/uploads');
        if ($uploadsRoot === false) {
            return;
        }

        foreach (['image_path', 'torrent_file_path'] as $pathKey) {
            $path = $torrent[$pathKey] ?? null;
            if ($path === null || $path === '') {
                continue;
            }
            if (!is_string($path) || !preg_match('#^/uploads/(?:images|torrents)/[^/\\\\]{1,255}$#u', $path)) {
                throw new \RuntimeException('Le chemin d’un fichier associé au torrent est invalide.');
            }
            if ($this->model->hasUploadPathInUse($path)) {
                continue;
            }

            $absolutePath = __DIR__ . '/../../public' . $path;
            $realPath = realpath($absolutePath);
            if ($realPath === false || !is_file($realPath)) {
                continue;
            }

            $uploadsPrefix = rtrim($uploadsRoot, '/\\') . DIRECTORY_SEPARATOR;
            $isInsideUploads = DIRECTORY_SEPARATOR === '\\'
                ? strncasecmp($realPath, $uploadsPrefix, strlen($uploadsPrefix)) === 0
                : strpos($realPath, $uploadsPrefix) === 0;
            if (!$isInsideUploads) {
                throw new \RuntimeException('Un fichier associé au torrent se trouve hors du stockage autorisé.');
            }
            if (!unlink($absolutePath)) {
                throw new \RuntimeException('Impossible de supprimer un fichier associé au torrent.');
            }
        }
    }

    private function removeUploadsExcept(array $uploads, array $existing): void
    {
        foreach (['image_path', 'torrent_file_path'] as $pathKey) {
            if (($uploads[$pathKey] ?? null) === ($existing[$pathKey] ?? null)) {
                unset($uploads[$pathKey]);
            }
        }
        $this->removeUploads($uploads);
    }

    private function fileNameBase(string $fileName): string
    {
        return preg_replace('/\.(torrent|jpe?g|png|gif|webp)$/i', '', $fileName);
    }

    private function requireCsrf(): void
    {
        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            Flight::halt(403, 'Requête non valide.');
        }
    }

    private function requireAdmin(): void
    {
        if (!AuthModel::isAdmin()) {
            Flight::halt(403, 'Accès réservé aux administrateurs.');
        }
    }

    private function requireOwnerOrAdmin(array $torrent): void
    {
        $user = AuthModel::user();
        if (!AuthModel::isAdmin() && ((int) ($user['id'] ?? 0) !== (int) $torrent['user_id'])) {
            Flight::halt(403, 'Vous ne pouvez pas modifier ce torrent.');
        }
    }

    private function emptyTorrent(): array
    {
        return [
            'user_id' => '',
            'category_id' => '',
            'status_id' => '',
            'title' => '',
            'description' => '',
            'file_name' => '',
            'file_size' => 0,
            'image_path' => null,
            'torrent_file_path' => null,
            'seeders' => 0,
            'leechers' => 0,
        ];
    }

}
