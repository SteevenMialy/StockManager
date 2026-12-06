<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

final class AuthMiddleware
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

        return true;
    }
}
