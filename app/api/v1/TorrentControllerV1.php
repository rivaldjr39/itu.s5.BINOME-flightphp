<?php

namespace app\api\v1;

use app\models\TorrentModel;
use app\models\AuthModel;
use app\api\v1\TorrentPresenterV1;
use Flight;

class TorrentControllerV1
{
    private $model;

    public function __construct($db)
    {
        $this->model = new TorrentModel($db);
    }

    public function show($id): void
    {
        $torrent = $this->model->find((int) $id);
        if ($torrent === null) {
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }

        \Reponse::ok(TorrentPresenterV1::presenter($torrent));
    }

    public function list(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'category_id' => (int) ($_GET['category_id'] ?? 0),
            'page' => (int) ($_GET['page'] ?? 1),
            'sort' => $_GET['sort'] ?? 'created_at',
            'direction' => $_GET['direction'] ?? 'desc',
        ];

        $result = $this->model->getAll($filters);
        $result['items'] = array_map([TorrentPresenterV1::class, 'presenter'], $result['items']);
        \Reponse::ok($result);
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
            \Reponse::erreur('Torrent créé mais introuvable', 500);
            return;
        }

        Flight::response()->header('Location', '/api/V1/torrents/' . $id);
        \Reponse::ok(TorrentPresenterV1::presenter($torrent), 201);
    }

    public function update($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }

        $torrent = $this->model->find($id);
        if ($torrent === null) {
            \Reponse::erreur('Torrent introuvable', 404);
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
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }

        $updatedTorrent = $this->model->find($id);
        \Reponse::ok($updatedTorrent === null ? null : TorrentPresenterV1::presenter($updatedTorrent));
    }

    public function delete($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }

        $torrent = $this->model->find($id);
        if ($torrent === null) {
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }
        if (!$this->canManage($torrent, $user)) {
            return;
        }
        if (!$this->validCsrfHeader()) {
            return;
        }
        if (!$this->model->delete($id)) {
            \Reponse::erreur('Torrent introuvable', 404);
            return;
        }

        Flight::response()->status(204);
        Flight::response()->clearBody();
    }

    private function authenticatedUser(): ?array
    {
        $user = AuthModel::user();
        if ($user === null) {
            \Reponse::erreur('Authentification requise', 401);
            return null;
        }

        return $user;
    }

    private function canManage(array $torrent, array $user): bool
    {
        if (AuthModel::isAdmin() || (int) $torrent['user_id'] === (int) $user['id']) {
            return true;
        }

        \Reponse::erreur('Vous ne pouvez pas modifier ce torrent', 403);
        return false;
    }

    private function validCsrfHeader(): bool
    {
        if (AuthModel::validCsrfToken(Flight::request()->getHeader('X-CSRF-Token'))) {
            return true;
        }

        \Reponse::erreur('Jeton CSRF invalide', 403);
        return false;
    }

    private function jsonBody(): ?array
    {
        $data = json_decode(Flight::request()->getBody());
        if (!$data instanceof \stdClass) {
            \Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }

        return get_object_vars($data);
    }

    private function validatedTorrentData(array $data, ?array $existing, int $userId): ?array
    {
        $title = $data['title'] ?? null;
        $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT);
        $fileName = $data['file_name'] ?? null;
        $fileSize = filter_var($data['file_size'] ?? null, FILTER_VALIDATE_INT);
        $description = $data['description'] ?? ($existing['description'] ?? null);

        if (!is_string($title)
            || trim($title) === ''
            || strlen(trim($title)) > 255
            || $categoryId === false
            || $categoryId < 1
            || !is_string($fileName)
            || !is_int($fileSize)
            || $fileSize < 0
            || ($description !== null && !is_string($description))) {
            \Reponse::erreur('Données du torrent invalides', 400);
            return null;
        }

        $categoryExists = false;
        foreach ($this->model->getCategories() as $category) {
            if ((int) $category['id'] === $categoryId) {
                $categoryExists = true;
                break;
            }
        }
        if (!$categoryExists) {
            \Reponse::erreur('Catégorie invalide', 400);
            return null;
        }

        $fileName = trim($fileName);
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _.-]{0,79}$/u', $fileName)
            || preg_match('/[ .]$/u', $fileName)
            || preg_match('/\.(torrent|jpe?g|png|gif|webp)$/i', $fileName)
            || preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/i', $fileName)
            || $this->model->fileNameExists($fileName, isset($existing['id']) ? (int) $existing['id'] : null)) {
            \Reponse::erreur('Nom de fichier invalide ou déjà utilisé', 400);
            return null;
        }

        if ($existing !== null
            && $fileName !== $existing['file_name']
            && (!empty($existing['torrent_file_path']) || !empty($existing['image_path']))) {
            \Reponse::erreur('Le nom de fichier ne peut pas être modifié via cette API', 400);
            return null;
        }

        $statusId = $existing === null
            ? $this->model->getStatusId('pending')
            : (int) $existing['status_id'];
        if ($statusId < 1) {
            \Reponse::erreur('Statut de torrent indisponible', 500);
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
}
