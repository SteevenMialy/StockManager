<?php

declare(strict_types=1);

namespace app\middlewares;

use app\models\User;
use app\models\UserPreference;
use flight\Engine;

final class AuthMiddleware
{
    private User $users;
    private UserPreference $preferences;

    public function __construct(private Engine $app)
    {
        $this->users = new User($app->db());
        $this->preferences = new UserPreference($app->db());
    }

    public function before(array $params): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $isApi = $path === '/api' || strpos($path, '/api/') === 0;

        $sessionUser = $_SESSION['user'] ?? null;
        if (!is_array($sessionUser) || !isset($sessionUser['id'])) {
            if ($isApi) {
                $this->denyApi('Authentification requise', 401);
                return false;
            }
            $this->app->redirect('/login', 303);
            return false;
        }

        $user = $this->users->findSessionById((int) $sessionUser['id']);
        if ($user === null || (int) $user['actif'] !== 1) {
            unset($_SESSION['user']);
            if ($isApi) {
                $this->denyApi('Authentification requise', 401);
                return false;
            }
            $this->app->redirect('/login', 303);
            return false;
        }

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'id_utilisateur' => (int) $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
            'email_verified' => $user['email_verified_at'] !== null,
        ];
        // Relues à chaque requête : un changement fait depuis un autre navigateur s'applique aussitôt.
        $preferences = $this->preferences->forUser((int) $user['id']);
        $_SESSION['user']['langue'] = $preferences['langue'];
        $_SESSION['user']['notifications'] = $preferences['notifications'];

        if ($user['role'] === 'visiteur') {
            $visitorPaths = ['/profil', '/logout', '/mes-commandes', '/boutique/commander', '/verifier-email/renvoyer'];
            $isVisitorPath = in_array($path, $visitorPaths, true)
                || strpos($path, '/mes-commandes/') === 0
                || strpos($path, '/profil/') === 0;
            if (!$isVisitorPath) {
                if ($isApi) {
                    $this->denyApi('Accès réservé aux employés connectés', 403);
                    return false;
                }
                $this->app->redirect('/boutique', 303);
                return false;
            }
        }

        return true;
    }

    /**
     * Refus d'accès à l'API en JSON. Un middleware qui retourne simplement
     * false force un 403 « Forbidden » générique dans FlightPHP : halt()
     * permet d'imposer le statut et le corps voulus, puis arrête le script.
     */
    private function denyApi(string $message, int $code): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $isV2 = $path === '/api/v2' || strpos($path, '/api/v2/') === 0;
        $payload = $isV2
            ? ['erreur' => ['code' => $code === 401 ? 'UNAUTHORIZED' : 'FORBIDDEN', 'message' => $message]]
            : ['erreur' => $message];
        $this->app->response()->header('Content-Type', 'application/json');
        $this->app->halt($code, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), true);
    }
}
