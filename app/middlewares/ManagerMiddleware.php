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
            if ($this->isApiRequest()) {
                $message = 'Cette action est réservée aux gestionnaires et aux administrateurs.';
                $payload = $this->isApiV2Request()
                    ? ['erreur' => ['code' => 'FORBIDDEN', 'message' => $message]]
                    : ['erreur' => $message];
                $this->app->response()->header('Content-Type', 'application/json');
                $this->app->halt(403, json_encode($payload, JSON_UNESCAPED_UNICODE), true);
            }
            $this->app->response()->status(403);
            $this->app->render('access/forbidden', [
                'message' => 'Cette action est réservée aux gestionnaires et aux administrateurs.',
            ]);
            return false;
        }

        return true;
    }

    private function isApiRequest(): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path === '/api' || strpos($path, '/api/') === 0;
    }

    private function isApiV2Request(): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path === '/api/v2' || strpos($path, '/api/v2/') === 0;
    }
}
