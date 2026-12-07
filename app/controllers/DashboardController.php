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
        $this->app->render('dashboard/index', [
            'indicators' => $this->dashboard->indicators($period),
            'alerts' => $this->dashboard->alerts(),
            'chart' => $this->dashboard->chartData($period),
            'period' => $period,
            'updated_at' => date('d/m/Y H:i'),
        ]);
    }
}
