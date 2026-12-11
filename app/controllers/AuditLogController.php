<?php

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\AuthModel;
use DateTimeImmutable;
use Flight;

class AuditLogController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new AuditLogModel($db);
    }

    public function index(): void
    {
        if (!AuthModel::isAdmin()) {
            Flight::halt(403, 'Accès réservé aux administrateurs.');
        }

        $actionLabels = $this->model->getActionLabels();
        $requestedAction = $this->getStringFilter('action');
        $filters = [
            'action' => isset($actionLabels[$requestedAction]) ? $requestedAction : '',
            'user' => substr($this->getStringFilter('user'), 0, 100),
            'from' => '',
            'to' => '',
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
        ];
        $errors = [];

        if ($requestedAction !== '' && !isset($actionLabels[$requestedAction])) {
            $errors[] = 'Le filtre d’action sélectionné est invalide.';
        }
        foreach (['from', 'to'] as $dateFilter) {
            $requestedDate = $this->getStringFilter($dateFilter);
            if ($requestedDate !== '') {
                $filters[$dateFilter] = $this->validDate($requestedDate);
                if ($filters[$dateFilter] === '') {
                    $errors[] = 'Une date de filtre est invalide.';
                }
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $errors[] = 'La date de début doit précéder la date de fin.';
            $filters['to'] = '';
        }

        $logs = $this->model->getEvents($filters);
        $filters['page'] = $logs['page'];

        Flight::render('admin/audit-log', [
            'logs' => $logs,
            'filters' => $filters,
            'errors' => $errors,
            'actionLabels' => $actionLabels,
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
            'cspNonce' => Flight::get('csp_nonce'),
        ]);
    }

    private function getStringFilter(string $name): string
    {
        $value = $_GET[$name] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function validDate(string $value): string
    {
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }
}
