<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

/**
 * Règle d'accès avant vérification de l'adresse e-mail :
 * - la consultation (requêtes GET) reste possible ;
 * - toute action d'écriture est bloquée (passer commande, annuler, créer,
 *   modifier, supprimer…), sauf ce qui sert à gérer son propre compte :
 *   déconnexion, profil, renvoi du lien et changement d'adresse.
 * Doit être placé après AuthMiddleware, qui met à jour $_SESSION['user'].
 */
final class VerifiedEmailMiddleware
{
    /** Écritures autorisées sans adresse vérifiée. */
    private const ALLOWED_POSTS = [
        '/logout',
        '/profil',
        '/profil/email',
        '/profil/email/annuler',
        '/profil/preferences',
        '/verifier-email/renvoyer',
    ];

    /** Pages en lecture qui ne servent qu'à préparer une écriture bloquée. */
    private const BLOCKED_GETS = [
        '/boutique/commander',
    ];

    public function __construct(private Engine $app)
    {
    }

    public function before(array $params): bool
    {
        if (($_SESSION['user']['email_verified'] ?? false) === true) {
            return true;
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';

        $isBlocked = $method === 'GET' || $method === 'HEAD'
            ? in_array($path, self::BLOCKED_GETS, true)
            : !in_array($path, self::ALLOWED_POSTS, true);

        if (!$isBlocked) {
            return true;
        }

        if ($path === '/api' || strpos($path, '/api/') === 0) {
            $message = 'Confirmez d\'abord votre adresse e-mail avec le lien reçu.';
            $isV2 = $path === '/api/v2' || strpos($path, '/api/v2/') === 0;
            $payload = $isV2
                ? ['erreur' => ['code' => 'FORBIDDEN', 'message' => $message]]
                : ['erreur' => $message];
            $this->app->response()->header('Content-Type', 'application/json');
            $this->app->halt(403, json_encode($payload, JSON_UNESCAPED_UNICODE), true);
            return false;
        }

        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => 'Confirmez d\'abord votre adresse e-mail avec le lien reçu. Vous pouvez le renvoyer depuis cette page.',
        ];
        $this->app->redirect('/profil', 303);
        return false;
    }
}
