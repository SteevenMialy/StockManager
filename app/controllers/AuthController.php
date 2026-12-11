<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerification;
use app\models\User;
use app\models\UserPreference;
use app\utils\AuditLogger;
use app\utils\Csrf;
use app\utils\VerificationMailer;
use flight\Engine;
use PDOException;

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
            $this->app->redirect(($_SESSION['user']['role'] ?? '') === 'visiteur' ? '/boutique' : '/');
            return;
        }

        $this->app->render('auth/login', [
            'csrf_token' => Csrf::token(),
            'email' => '',
            'error' => null,
            'notice' => $this->consumeFlash(),
        ]);
    }

    public function showRegistration(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }

        $this->renderRegistration('', '', []);
    }

    public function register(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }

        $request = $this->app->request();
        $name = trim((string) ($request->data->nom ?? ''));
        $email = trim((string) ($request->data->email ?? ''));
        $password = is_string($request->data->password ?? null) ? $request->data->password : '';
        $confirmation = is_string($request->data->password_confirmation ?? null) ? $request->data->password_confirmation : '';
        $csrfToken = $request->data->csrf_token ?? null;
        $errors = [];

        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $errors[] = 'La session du formulaire a expiré. Rechargez la page et réessayez.';
        }
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Saisissez une adresse e-mail valide.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }
        if ($email !== '' && $this->users()->findByEmail($email) !== null) {
            $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
        }

        if ($errors !== []) {
            $this->renderRegistration($name, $email, $errors);
            return;
        }

        try {
            $userId = $this->users()->createAccount($name, $email, $password);
        } catch (PDOException $exception) {
            if (stripos($exception->getMessage(), 'unique') !== false) {
                $this->renderRegistration($name, $email, ['Un compte existe déjà avec cette adresse e-mail.']);
                return;
            }
            throw $exception;
        }

        // Lien de vérification de l'adresse, envoyé dès l'inscription.
        $token = (new EmailVerification($this->app->db()))->createToken($userId, $email);
        (new VerificationMailer($this->app->mailer()))->sendAccountVerification($name, $email, $token);

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Votre compte visiteur a été créé. Un lien de vérification a été envoyé à ' . $email
                . ' : confirmez votre adresse pour pouvoir passer commande. Vous pouvez déjà vous connecter.',
        ];
        $this->app->redirect('/login', 303);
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
            'SELECT id, nom, email, mot_de_passe, role, actif, email_verified_at FROM utilisateur WHERE email = ? COLLATE NOCASE LIMIT 1',
            [$email]
        );

        $validPassword = password_verify($password, $user['mot_de_passe'] ?? '');
        if (!$user || (int) $user['actif'] !== 1 || !$validPassword) {
            $this->recordFailedAttempt();
            // L'adresse saisie est journalisée, jamais le mot de passe.
            AuditLogger::log('login_failed', 'utilisateur', $user ? (int) $user['id'] : null, ['email' => $email], $user ? (int) $user['id'] : null);
            $this->renderError('Identifiants incorrects.', $email);
            return;
        }

        session_regenerate_id(true);
        unset($_SESSION['login_attempts']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'id_utilisateur' => (int) $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
            'email_verified' => $user['email_verified_at'] !== null,
        ];
        // Préférences lues en base (et non dans un cookie) : elles suivent l'utilisateur sur tout navigateur.
        $preferences = (new UserPreference($this->app->db()))->forUser((int) $user['id']);
        $_SESSION['user']['langue'] = $preferences['langue'];
        $_SESSION['user']['notifications'] = $preferences['notifications'];
        AuditLogger::log('login_success', 'utilisateur', (int) $user['id']);

        $this->app->redirect($user['role'] === 'visiteur' ? '/boutique' : '/');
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

        AuditLogger::log('logout', 'utilisateur', isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null);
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

    private function renderRegistration(string $name, string $email, array $errors): void
    {
        $this->app->render('auth/register', [
            'csrf_token' => Csrf::token(),
            'name' => $name,
            'email' => $email,
            'errors' => $errors,
        ]);
    }

    private function users(): User
    {
        return new User($this->app->db());
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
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
