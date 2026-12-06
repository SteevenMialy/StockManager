<?php

declare(strict_types=1);

namespace app\controllers;

use app\utils\Csrf;
use flight\Engine;

final class AuthController
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;

    public function __construct(private Engine $app)
    {
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }

        $this->app->render('auth/login', [
            'csrf_token' => Csrf::token(),
            'email' => '',
            'error' => null,
        ]);
    }

    public function login(): void
    {
        $request = $this->app->request();
        $email = trim((string) ($request->data->email ?? ''));
        $password = (string) ($request->data->password ?? '');
        $csrfToken = $request->data->csrf_token ?? null;

        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->renderError('La session du formulaire a expiré. Recharge la page et réessaie.', $email);
            return;
        }

        if (!$this->canAttemptLogin()) {
            $this->renderError('Trop de tentatives. Réessaie dans quelques minutes.', $email);
            return;
        }

        $user = $this->app->db()->fetchRow(
            'SELECT id, nom, email, mot_de_passe, role, actif FROM utilisateur WHERE email = ? COLLATE NOCASE LIMIT 1',
            [$email]
        );

        $validPassword = password_verify($password, $user['mot_de_passe'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC6jz7jV5jZ9B7jS5O2');
        if (!$user || (int) $user['actif'] !== 1 || !$validPassword) {
            $this->recordFailedAttempt();
            $this->renderError('Identifiants incorrects.', $email);
            return;
        }

        session_regenerate_id(true);
        unset($_SESSION['login_attempts']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        $this->app->redirect('/');
    }

    public function logout(): void
    {
        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->app->response()->status(403);
            $this->app->render('access/forbidden', [
                'message' => 'La demande de déconnexion est invalide.',
            ]);
            return;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();

        $this->app->redirect('/login');
    }

    private function renderError(string $error, string $email): void
    {
        $this->app->render('auth/login', [
            'csrf_token' => Csrf::token(),
            'email' => $email,
            'error' => $error,
        ]);
    }

    private function canAttemptLogin(): bool
    {
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'started_at' => time()];
        if (time() - (int) $attempts['started_at'] >= self::WINDOW_SECONDS) {
            $_SESSION['login_attempts'] = ['count' => 0, 'started_at' => time()];
            return true;
        }

        return (int) $attempts['count'] < self::MAX_ATTEMPTS;
    }

    private function recordFailedAttempt(): void
    {
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = ['count' => 0, 'started_at' => time()];
        }
        $_SESSION['login_attempts']['count']++;
    }
}
