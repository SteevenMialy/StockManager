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
        $this->app->render('dashboard/index', [
            'indicators' => $this->dashboard->indicators(),
            'alerts' => $this->dashboard->alerts(),
            'updated_at' => date('d/m/Y H:i'),
        ]);
    }
}
