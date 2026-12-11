<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\PasswordReset;
use app\utils\AuditLogger;
use app\utils\Csrf;
use flight\Engine;

final class PasswordResetController
{
    /** Message identique que le compte existe ou non, pour ne rien révéler. */
    private const GENERIC_MESSAGE = 'Si un compte existe pour cette adresse, un lien de réinitialisation vient d\'être envoyé. Il est valable 30 minutes.';

    private const TOKEN_MESSAGES = [
        'expired' => 'Ce lien de réinitialisation a expiré. Faites une nouvelle demande.',
        'used' => 'Ce lien de réinitialisation a déjà été utilisé. Faites une nouvelle demande si nécessaire.',
        'invalid' => 'Ce lien de réinitialisation est invalide. Faites une nouvelle demande.',
    ];

    public function __construct(private Engine $app)
    {
    }

    public function showRequestForm(): void
    {
        $this->renderRequestForm('', null, null);
    }

    public function sendResetLink(): void
    {
        $request = $this->app->request();
        $email = trim((string) ($request->data->email ?? ''));
        $csrfToken = $request->data->csrf_token ?? null;

        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->renderRequestForm($email, 'La session du formulaire a expiré. Rechargez la page et réessayez.', null);
            return;
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->renderRequestForm($email, 'Saisissez une adresse e-mail valide.', null);
            return;
        }

        $resets = new PasswordReset($this->app->db());
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');

        // La limite est comptée en base, pour l'adresse comme pour l'IP, et
        // s'applique aussi aux adresses inconnues : elle ne révèle rien.
        if ($resets->isRateLimited($email, $ip)) {
            $this->app->response()->status(429);
            $this->renderRequestForm($email, 'Trop de demandes de réinitialisation. Réessayez dans une heure.', null);
            return;
        }

        $result = $resets->createRequest($email, $ip);
        $userId = $result !== null ? (int) $result['user']['id'] : null;
        // Journalisé même pour une adresse inconnue (utile pour repérer des essais) ; jamais le jeton.
        AuditLogger::log('password_reset_requested', 'utilisateur', $userId, ['email' => $email, 'compte_existe' => $result !== null], $userId);
        if ($result !== null) {
            $this->sendMail($result['user'], $result['token']);
        }

        $this->renderRequestForm('', null, self::GENERIC_MESSAGE);
    }

    public function showResetForm(string $token): void
    {
        $status = (new PasswordReset($this->app->db()))->tokenStatus($token);
        if ($status !== 'valid') {
            $this->app->response()->status(400);
        }

        $this->renderResetForm($token, $status, []);
    }

    public function resetPassword(string $token): void
    {
        $request = $this->app->request();
        $password = is_string($request->data->password ?? null) ? $request->data->password : '';
        $confirmation = is_string($request->data->password_confirmation ?? null) ? $request->data->password_confirmation : '';
        $csrfToken = $request->data->csrf_token ?? null;
        $errors = [];

        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $errors[] = 'La session du formulaire a expiré. Rechargez la page et réessayez.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }

        $resets = new PasswordReset($this->app->db());
        if ($errors !== []) {
            $this->renderResetForm($token, $resets->tokenStatus($token), $errors);
            return;
        }

        $status = $resets->resetPassword($token, $password);
        if ($status !== 'valid') {
            $this->app->response()->status(400);
            $this->renderResetForm($token, $status, []);
            return;
        }

        $userId = $resets->userIdForToken($token);
        AuditLogger::log('password_reset_done', 'utilisateur', $userId, [], $userId);

        // Un éventuel ancien utilisateur connecté dans ce navigateur est déconnecté.
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.',
        ];
        $this->app->redirect('/login', 303);
    }

    private function sendMail(array $user, string $token): void
    {
        $mailer = $this->app->mailer();
        $link = $mailer->url('/reinitialiser/' . $token);
        $body = "Bonjour {$user['nom']},\n\n"
            . "Une réinitialisation du mot de passe de votre compte StockManager a été demandée.\n"
            . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable " . PasswordReset::TOKEN_LIFETIME_MINUTES . " minutes, utilisable une seule fois) :\n\n"
            . $link . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail : votre mot de passe actuel reste valable.";

        $mailer->send((string) $user['email'], 'Réinitialisation de votre mot de passe', $body);
    }

    private function renderRequestForm(string $email, ?string $error, ?string $notice): void
    {
        $this->app->render('auth/forgot-password', [
            'csrf_token' => Csrf::token(),
            'email' => $email,
            'error' => $error,
            'notice' => $notice,
        ]);
    }

    private function renderResetForm(string $token, string $status, array $errors): void
    {
        $this->app->render('auth/reset-password', [
            'csrf_token' => Csrf::token(),
            'token' => $token,
            'tokenError' => self::TOKEN_MESSAGES[$status] ?? null,
            'errors' => $errors,
        ]);
    }
}
