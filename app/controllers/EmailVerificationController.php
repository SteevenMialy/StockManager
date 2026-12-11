<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerification;
use app\models\User;
use app\utils\AuditLogger;
use app\utils\Csrf;
use app\utils\VerificationMailer;
use flight\Engine;

final class EmailVerificationController
{
    private const MESSAGES = [
        'expired' => 'Ce lien de vérification a expiré. Demandez-en un nouveau depuis votre profil.',
        'used' => 'Ce lien a déjà été utilisé ou a été remplacé par un lien plus récent.',
        'invalid' => 'Ce lien de vérification est invalide.',
        'taken' => 'Cette adresse e-mail est désormais utilisée par un autre compte : le changement est annulé.',
    ];

    public function __construct(private Engine $app)
    {
    }

    /** GET /verifier-email/@token : route publique, le lien peut être ouvert sans être connecté. */
    public function verify(string $token): void
    {
        $result = (new EmailVerification($this->app->db()))->confirm($token);

        if ($result['status'] === 'valid') {
            AuditLogger::log(
                $result['type'] === 'change' ? 'email_changed' : 'email_verified',
                'utilisateur',
                $result['user_id'],
                ['email' => $result['email']],
                $result['user_id']
            );
            $message = $result['type'] === 'change'
                ? 'Votre nouvelle adresse e-mail est confirmée et remplace l\'ancienne.'
                : 'Votre adresse e-mail est confirmée. Toutes les fonctions de votre compte sont disponibles.';
        } else {
            $this->app->response()->status(400);
            $message = self::MESSAGES[$result['status']] ?? self::MESSAGES['invalid'];
        }

        $this->app->render('auth/verify-email', [
            'success' => $result['status'] === 'valid',
            'message' => $message,
            'isLoggedIn' => !empty($_SESSION['user']),
        ]);
    }

    /** POST /verifier-email/renvoyer : renvoie le lien de l'adresse en attente ou du compte. */
    public function resend(): void
    {
        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->flashAndBack('danger', 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $user = (new User($this->app->db()))->findById((int) ($_SESSION['user']['id'] ?? 0));
        if ($user === null) {
            $this->app->redirect('/login', 303);
            return;
        }

        $pendingEmail = $user['email_en_attente'] ?? null;
        if ($pendingEmail === null && $user['email_verified_at'] !== null) {
            $this->flashAndBack('success', 'Votre adresse e-mail est déjà confirmée.');
            return;
        }

        $verifications = new EmailVerification($this->app->db());
        $limitError = $verifications->sendLimitError((int) $user['id']);
        if ($limitError !== null) {
            $this->flashAndBack('warning', $limitError);
            return;
        }

        $mails = new VerificationMailer($this->app->mailer());
        if ($pendingEmail !== null) {
            $token = $verifications->createToken((int) $user['id'], (string) $pendingEmail);
            $mails->sendEmailChange((string) $user['nom'], (string) $pendingEmail, $token);
            $this->flashAndBack('success', 'Un nouveau lien a été envoyé à ' . $pendingEmail . '.');
            return;
        }

        $token = $verifications->createToken((int) $user['id'], (string) $user['email']);
        $mails->sendAccountVerification((string) $user['nom'], (string) $user['email'], $token);
        $this->flashAndBack('success', 'Un nouveau lien de vérification a été envoyé à ' . $user['email'] . '.');
    }

    private function flashAndBack(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        $this->app->redirect('/profil', 303);
    }
}
