<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

final class ManagerMiddleware
{
    public function __construct(private Engine $app)
    {
    }

    public function before(array $params): bool
    {
        if (!isset($_SESSION['user']['id'])) {
            $this->app->redirect('/login', 303);
            return false;
        }

        if (!in_array($_SESSION['user']['role'] ?? null, ['admin', 'gestionnaire'], true)) {
            $this->app->response()->status(403);
            $this->app->render('access/forbidden', [
                'message' => 'Cette action est réservée aux gestionnaires et aux administrateurs.',
            ]);
            return false;
        }

        return true;
    }
}
