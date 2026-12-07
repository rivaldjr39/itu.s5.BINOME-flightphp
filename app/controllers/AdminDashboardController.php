<?php

namespace app\controllers;

use app\models\AdminDashboardModel;
use app\models\AuthModel;
use Flight;

class AdminDashboardController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new AdminDashboardModel($db);
    }

    public function show(): void
    {
        $this->requireAdmin();

        $requestedPeriod = $_GET['period'] ?? '7';
        $periodDays = is_string($requestedPeriod) && in_array($requestedPeriod, ['7', '30', '90'], true)
            ? (int) $requestedPeriod
            : 7;
        $dashboard = $this->model->getSummary($periodDays);

        Flight::render('admin/dashboard', [
            'dashboard' => $dashboard,
            'periodDays' => $periodDays,
            'periodLabel' => $periodDays . ' derniers jours',
            'user' => AuthModel::user(),
            'csrf' => AuthModel::csrfToken(),
                'cspNonce' => Flight::get('csp_nonce'),
        ]);
    }

    private function requireAdmin(): void
    {
        if (!AuthModel::isAdmin()) {
            Flight::halt(403, 'Accès réservé aux administrateurs.');
        }
    }
}
