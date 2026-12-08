<?php

declare(strict_types=1);

namespace app\middlewares;

use app\models\User;
use flight\Engine;

final class AuthMiddleware
{
    private User $users;

    public function __construct(private Engine $app)
    {
        $this->users = new User($app->db());
    }

    public function before(array $params): bool
    {
        $sessionUser = $_SESSION['user'] ?? null;
        if (!is_array($sessionUser) || !isset($sessionUser['id'])) {
            $this->app->redirect('/login', 303);
            return false;
        }

        $user = $this->users->findSessionById((int) $sessionUser['id']);
        if ($user === null || (int) $user['actif'] !== 1) {
            unset($_SESSION['user']);
            $this->app->redirect('/login', 303);
            return false;
        }

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'id_utilisateur' => (int) $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        if ($user['role'] === 'visiteur') {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $visitorPaths = ['/profil', '/logout', '/mes-commandes', '/boutique/commander'];
            $isVisitorPath = in_array($path, $visitorPaths, true)
                || strpos($path, '/mes-commandes/') === 0;
            if (!$isVisitorPath) {
                $this->app->redirect('/boutique', 303);
                return false;
            }
        }

        return true;
    }
}
