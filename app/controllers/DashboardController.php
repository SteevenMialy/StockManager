<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Dashboard;
use flight\Engine;

final class DashboardController
{
    private Dashboard $dashboard;

    public function __construct(private Engine $app)
    {
        $this->dashboard = new Dashboard($app->db());
    }

    public function index(): void
    {
        $requestedPeriod = (string) ($this->app->request()->query->period ?? 'month');
        $period = in_array($requestedPeriod, ['day', 'week', 'month'], true) ? $requestedPeriod : 'month';
        $user = $_SESSION['user'] ?? [];
        $canViewAllMovements = in_array($user['role'] ?? '', ['gestionnaire', 'admin'], true);
        $movementUserId = $canViewAllMovements ? null : (int) ($user['id'] ?? 0);
        $this->app->render('dashboard/index', [
            'indicators' => $this->dashboard->indicators($period, $movementUserId),
            'alerts' => $this->dashboard->alerts(),
            // Les commandes ne sont visibles que des gestionnaires et administrateurs.
            'alert_summary' => $this->dashboard->alertSummary($canViewAllMovements),
            'chart' => $this->dashboard->chartData($period, $movementUserId),
            'can_view_stock_value' => $canViewAllMovements,
            'period' => $period,
            'updated_at' => date('d/m/Y H:i'),
        ]);
    }
}
