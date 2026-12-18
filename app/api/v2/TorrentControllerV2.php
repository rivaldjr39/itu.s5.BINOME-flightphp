<?php

namespace app\api\v2;

use app\api\TorrentPresenterV2;
use app\models\AuthModel;
use app\models\TorrentModel;
use Flight;

class TorrentControllerV2
{
    private $model;

    public function __construct($db)
    {
        $this->model = new TorrentModel($db);
    }

    public function list(): void
    {
        $page = $this->queryInteger('page', 1);
        $limit = $this->queryInteger('limite', 10);
        if ($page === null || $page < 1 || $limit === null || $limit < 1 || $limit > 100) {
            $this->validationError('Paramètres de pagination invalides', [
                'page' => $page === null || $page < 1 ? 'La page doit être un entier positif.' : null,
                'limite' => $limit === null || $limit < 1 || $limit > 100
                    ? 'La limite doit être comprise entre 1 et 100.'
                    : null,
            ]);
            return;
        }

        $status = $_GET['statut'] ?? null;
        if ($status !== null && (!is_string($status) || !$this->isKnownStatus($status))) {
            $this->validationError('Filtre de statut invalide', [
                'statut' => 'Le statut demandé est inconnu.',
            ]);
            return;
        }

        $filters = [
            'page' => $page,
            'limite' => $limit,
            'status' => $status,
        ];
        $result = $this->model->getAll($filters);

        Flight::json([
            'data' => array_map([TorrentPresenterV2::class, 'presenter'], $result['items']),
            'meta' => [
                'page' => $page,
                'limite' => $limit,
                'total' => $result['total'],
            ],
        ]);
    }

    public function show($id): void
    {
        $id = $this->validId($id);
        if ($id === null) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }

        $torrent = $this->model->find($id);
        if ($torrent === null) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }

        Flight::json(['data' => TorrentPresenterV2::presenter($torrent)]);
    }

    public function create(): void
    {
        $user = $this->authenticatedUser();
        if ($user === null || !$this->validCsrfHeader()) {
            return;
        }

        $data = $this->jsonBody();
        if ($data === null) {
            return;
        }

        $values = $this->validatedTorrentData($data, null, (int) $user['id']);
        if ($values === null) {
            return;
        }

        $id = $this->model->create($values);
        $torrent = $this->model->find($id);
        if ($torrent === null) {
            $this->error('INTERNAL_ERROR', 'Torrent créé mais introuvable', 500);
            return;
        }

        Flight::response()->header('Location', '/api/v2/torrents/' . $id);
        Flight::json(['data' => TorrentPresenterV2::presenter($torrent)], 201);
    }

    public function update($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $id = $this->validId($id);
        if ($id === null) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }

        $torrent = $this->model->find($id);
        if ($torrent === null) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }
        if (!$this->canManage($torrent, $user)) {
            return;
        }
        if (!$this->validCsrfHeader()) {
            return;
        }

        $data = $this->jsonBody();
        if ($data === null) {
            return;
        }

        $values = $this->validatedTorrentData($data, $torrent, (int) $user['id']);
        if ($values === null) {
            return;
        }

        if (!$this->model->update(
            $id,
            $values,
            (int) $user['id'],
            (string) $user['username']
        )) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }

        $updatedTorrent = $this->model->find($id);
        Flight::json([
            'data' => $updatedTorrent === null ? null : TorrentPresenterV2::presenter($updatedTorrent),
        ]);
    }

    public function delete($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $id = $this->validId($id);
        if ($id === null) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }

        $torrent = $this->model->find($id);
        if ($torrent === null) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }
        if (!$this->canManage($torrent, $user)) {
            return;
        }
        if (!$this->validCsrfHeader()) {
            return;
        }
        if (!$this->model->delete($id)) {
            $this->error('NOT_FOUND', 'Torrent introuvable', 404);
            return;
        }

        Flight::response()->status(204);
        Flight::response()->clearBody();
    }

    private function validatedTorrentData(array $data, ?array $existing, int $userId): ?array
    {
        $errors = [];
        $title = $data['title'] ?? null;
        $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT);
        $fileName = $data['file_name'] ?? null;
        $fileSize = filter_var($data['file_size'] ?? null, FILTER_VALIDATE_INT);
        $description = $data['description'] ?? ($existing['description'] ?? null);

        if (!is_string($title) || trim($title) === '' || strlen(trim($title)) > 255) {
            $errors['title'] = 'Le titre est obligatoire et ne doit pas dépasser 255 caractères.';
        }
        if ($categoryId === false || $categoryId < 1) {
            $errors['category_id'] = 'La catégorie doit être un identifiant positif.';
        } elseif (!$this->categoryExists($categoryId)) {
            $errors['category_id'] = 'La catégorie sélectionnée est invalide.';
        }
        if (!is_int($fileSize) || $fileSize < 0) {
            $errors['file_size'] = 'La taille doit être un nombre entier positif ou nul.';
        }
        if (!is_string($fileName)) {
            $errors['file_name'] = 'Le nom du fichier est obligatoire.';
        } else {
            $fileName = trim($fileName);
            if (!$this->validFileName($fileName)
                || $this->model->fileNameExists(
                    $fileName,
                    isset($existing['id']) ? (int) $existing['id'] : null
                )) {
                $errors['file_name'] = 'Le nom de fichier est invalide ou déjà utilisé.';
            } elseif ($existing !== null
                && $fileName !== $existing['file_name']
                && (!empty($existing['torrent_file_path']) || !empty($existing['image_path']))) {
                $errors['file_name'] = 'Le nom de fichier ne peut pas être modifié via cette API.';
            }
        }
        if ($description !== null && !is_string($description)) {
            $errors['description'] = 'La description doit être du texte.';
        }

        if ($errors !== []) {
            $this->validationError('Données du torrent invalides', $errors);
            return null;
        }

        $statusId = $existing === null
            ? $this->model->getStatusId('pending')
            : (int) $existing['status_id'];
        if ($statusId < 1) {
            $this->error('INTERNAL_ERROR', 'Statut de torrent indisponible', 500);
            return null;
        }

        return [
            'user_id' => $existing === null ? $userId : (int) $existing['user_id'],
            'category_id' => $categoryId,
            'status_id' => $statusId,
            'title' => trim($title),
            'description' => $description === null ? null : trim($description),
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'image_path' => $existing['image_path'] ?? null,
            'torrent_file_path' => $existing['torrent_file_path'] ?? null,
            'seeders' => (int) ($existing['seeders'] ?? 0),
            'leechers' => (int) ($existing['leechers'] ?? 0),
        ];
    }

    private function validFileName(string $fileName): bool
    {
        return preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _.-]{0,79}$/u', $fileName) === 1
            && preg_match('/[ .]$/u', $fileName) !== 1
            && preg_match('/\.(torrent|jpe?g|png|gif|webp)$/i', $fileName) !== 1
            && preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/i', $fileName) !== 1;
    }

    private function categoryExists(int $categoryId): bool
    {
        foreach ($this->model->getCategories() as $category) {
            if ((int) $category['id'] === $categoryId) {
                return true;
            }
        }

        return false;
    }

    private function isKnownStatus(string $status): bool
    {
        foreach ($this->model->getStatuses() as $knownStatus) {
            if ($knownStatus['name'] === $status) {
                return true;
            }
        }

        return false;
    }

    private function queryInteger(string $name, int $default): ?int
    {
        $value = $_GET[$name] ?? $default;
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return $integer === false ? null : $integer;
    }

    private function validId($id): ?int
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
    }

    private function authenticatedUser(): ?array
    {
        $user = AuthModel::user();
        if ($user === null) {
            $this->error('AUTHENTICATION_REQUIRED', 'Authentification requise', 401);
            return null;
        }

        return $user;
    }

    private function canManage(array $torrent, array $user): bool
    {
        if (AuthModel::isAdmin() || (int) $torrent['user_id'] === (int) $user['id']) {
            return true;
        }

        $this->error('FORBIDDEN', 'Vous ne pouvez pas modifier ce torrent', 403);
        return false;
    }

    private function validCsrfHeader(): bool
    {
        if (AuthModel::validCsrfToken(Flight::request()->getHeader('X-CSRF-Token'))) {
            return true;
        }

        $this->error('CSRF_INVALID', 'Jeton CSRF invalide', 403);
        return false;
    }

    private function jsonBody(): ?array
    {
        $data = json_decode(Flight::request()->getBody());
        if (!$data instanceof \stdClass) {
            $this->validationError('Corps JSON invalide', [
                'body' => 'Un objet JSON valide est requis.',
            ]);
            return null;
        }

        return get_object_vars($data);
    }

    private function validationError(string $message, array $fields): void
    {
        $this->error('VALIDATION', $message, 422, $fields);
    }

    private function error(string $code, string $message, int $httpStatus, array $fields = []): void
    {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => (object) array_filter($fields, static function ($value): bool {
                    return $value !== null;
                }),
            ],
        ], $httpStatus);
    }
}
