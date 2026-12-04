<?php

namespace app\controllers;

use app\models\TorrentModel;
use Flight;

class TorrentController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new TorrentModel($db);
    }

    public function index(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'category_id' => (int) ($_GET['category_id'] ?? 0),
            'page' => (int) ($_GET['page'] ?? 1),
        ];

        Flight::render('torrents/index', [
            'result' => $this->model->getAll($filters),
            'categories' => $this->model->getCategories(),
            'NbTorrents' => $this->model->getnbTorrents(),
            'filters' => $filters,
            'message' => $_GET['message'] ?? null,
        ]);
    }

    public function show($id): void
    {
        $torrent = $this->model->find($id);
        if ($torrent === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        Flight::render('torrents/show', [
            'torrent' => $torrent,
            'message' => $_GET['message'] ?? null,
        ]);
    }

    public function create(): void
    {
        Flight::render('torrents/form', [
            'torrent' => $this->emptyTorrent(),
            'categories' => $this->model->getCategories(),
            'users' => $this->model->getUsers(),
            'statuses' => $this->model->getStatuses(),
            'errors' => [],
            'editing' => false,
        ]);
    }

    public function store(): void
    {
        $data = $this->validatedData();
        if ($data['errors']) {
            $this->renderForm($data['values'], $data['errors'], false);
            return;
        }

        try {
            $id = $this->model->create($data['values']);
        } catch (\PDOException $exception) {
            $this->renderForm(
                $data['values'],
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

        Flight::render('torrents/form', [
            'torrent' => $torrent,
            'categories' => $this->model->getCategories(),
            'users' => $this->model->getUsers(),
            'statuses' => $this->model->getStatuses(),
            'errors' => [],
            'editing' => true,
        ]);
    }

    public function update($id): void
    {
        if ($this->model->find($id) === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        $data = $this->validatedData();
        if ($data['errors']) {
            $data['values']['id'] = $id;
            $this->renderForm($data['values'], $data['errors'], true);
            return;
        }

        try {
            $this->model->update($id, $data['values']);
        } catch (\PDOException $exception) {
            $data['values']['id'] = $id;
            $this->renderForm($data['values'], ['general' => 'Impossible de modifier le torrent. Vérifiez les données sélectionnées.'], true);
            return;
        }

        Flight::redirect('/torrents/' . $id . '?message=' . urlencode('Torrent modifié avec succès.'));
    }

    public function delete($id): void
    {
        if ($this->model->find($id) === null) {
            Flight::halt(404, 'Torrent introuvable.');
        }

        $this->model->delete($id);
        Flight::redirect('/?message=' . urlencode('Torrent supprimé avec succès.'));
    }

    private function renderForm(array $torrent, array $errors, bool $editing): void
    {
        Flight::render('torrents/form', [
            'torrent' => $torrent,
            'categories' => $this->model->getCategories(),
            'users' => $this->model->getUsers(),
            'statuses' => $this->model->getStatuses(),
            'errors' => $errors,
            'editing' => $editing,
        ]);
    }

    private function validatedData(): array
    {
        $values = [
            'user_id' => (int) ($_POST['user_id'] ?? 0),
            'category_id' => (int) ($_POST['category_id'] ?? 0),
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'file_name' => trim((string) ($_POST['file_name'] ?? '')),
            'file_size' => max(0, (int) ($_POST['file_size'] ?? 0)),
            'seeders' => max(0, (int) ($_POST['seeders'] ?? 0)),
            'leechers' => max(0, (int) ($_POST['leechers'] ?? 0)),
            'status_id' => (int) ($_POST['status_id'] ?? 0),
        ];
        $errors = [];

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

        return ['values' => $values, 'errors' => $errors];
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
            'seeders' => 0,
            'leechers' => 0,
        ];
    }

}
