<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerification;
use app\models\User;
use app\models\UserPreference;
use app\utils\AuditLogger;
use app\utils\Csrf;
use app\utils\Lang;
use app\utils\VerificationMailer;
use flight\Engine;

final class ProfileController
{
    private User $users;

    public function __construct(private Engine $app)
    {
        $this->users = new User($app->db());
    }

    public function index(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }
        $this->render($user, [], null);
    }

    public function update(): void
    {
        $sessionUser = $_SESSION['user'] ?? null;
        $user = $sessionUser ? $this->users->findById((int) $sessionUser['id']) : null;
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $name = trim((string) ($data->nom ?? ''));
        $oldPassword = (string) ($data->ancien_mot_de_passe ?? '');
        $newPassword = (string) ($data->nouveau_mot_de_passe ?? '');
        $confirmation = (string) ($data->confirmation_mot_de_passe ?? '');
        $errors = [];

        if (!Csrf::isValid(is_string($data->csrf_token ?? null) ? $data->csrf_token : null)) {
            $errors[] = 'Le formulaire est invalide ou a expire.';
        }
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Le nom est obligatoire et doit contenir au maximum 100 caracteres.';
        }
        if ($newPassword !== '' || $confirmation !== '' || $oldPassword !== '') {
            if (!password_verify($oldPassword, (string) $user['mot_de_passe'])) {
                $errors[] = 'L’ancien mot de passe est incorrect.';
            }
            if (strlen($newPassword) < 8) {
                $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caracteres.';
            }
            if ($newPassword !== $confirmation) {
                $errors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
            }
        }

        if ($errors !== []) {
            $user['nom'] = $name;
            $this->render($user, $errors, null);
            return;
        }

        $this->users->updateName((int) $user['id'], $name);
        if ($newPassword !== '') {
            $this->users->updatePassword((int) $user['id'], $newPassword);
        }
        $_SESSION['user']['nom'] = $name;
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Profil mis a jour avec succes.'];
        $this->app->redirect('/profil');
    }

    /**
     * POST /profil/email : demande de changement d'adresse.
     * La nouvelle adresse est mise en attente et doit être confirmée par le
     * lien qui lui est envoyé ; l'ancienne reste active jusqu'à la confirmation.
     */
    public function changeEmail(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $newEmail = trim((string) ($data->nouvel_email ?? ''));
        $password = (string) ($data->mot_de_passe_actuel ?? '');
        $errors = [];

        if (!Csrf::isValid(is_string($data->csrf_token ?? null) ? $data->csrf_token : null)) {
            $errors[] = 'Le formulaire est invalide ou a expiré.';
        } elseif ($user['email_verified_at'] === null) {
            $errors[] = 'Confirmez d\'abord votre adresse actuelle avant d\'en choisir une nouvelle.';
        } elseif (strlen($newEmail) > 254 || filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Saisissez une nouvelle adresse e-mail valide.';
        } elseif (strcasecmp($newEmail, (string) $user['email']) === 0) {
            $errors[] = 'La nouvelle adresse est identique à l\'adresse actuelle.';
        } elseif (!password_verify($password, (string) $user['mot_de_passe'])) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        } elseif ($this->users->isEmailTaken($newEmail, (int) $user['id'])) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        } else {
            $limitError = (new EmailVerification($this->app->db()))->sendLimitError((int) $user['id']);
            if ($limitError !== null) {
                $errors[] = $limitError;
            }
        }

        if ($errors !== []) {
            $this->render($user, $errors, null, $newEmail);
            return;
        }

        $token = (new EmailVerification($this->app->db()))->requestEmailChange((int) $user['id'], $newEmail);
        $mails = new VerificationMailer($this->app->mailer());
        $mails->sendEmailChange((string) $user['nom'], $newEmail, $token);
        $mails->notifyOldAddress((string) $user['nom'], (string) $user['email'], $newEmail);
        AuditLogger::log('email_change_requested', 'utilisateur', (int) $user['id'], [
            'ancienne_adresse' => (string) $user['email'],
            'nouvelle_adresse' => $newEmail,
        ]);

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Un lien de confirmation a été envoyé à ' . $newEmail . '. Votre adresse actuelle reste utilisée jusqu\'à la confirmation.',
        ];
        $this->app->redirect('/profil', 303);
    }

    /** POST /profil/preferences : langue et notifications, enregistrées en base. */
    public function savePreferences(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $language = (string) ($data->langue ?? '');
        if (!Csrf::isValid(is_string($data->csrf_token ?? null) ? $data->csrf_token : null)) {
            $this->render($user, [Lang::t('prefs.invalid')], null);
            return;
        }
        // Liste blanche côté serveur : seule une langue proposée peut être enregistrée.
        if (!isset(Lang::SUPPORTED[$language])) {
            $this->render($user, [Lang::t('prefs.invalid_language')], null);
            return;
        }
        // Case à cocher : absente du formulaire quand elle est décochée.
        $notifications = ($data->notifications ?? '') === '1';

        (new UserPreference($this->app->db()))->save((int) $user['id'], $language, $notifications);
        $_SESSION['user']['langue'] = $language;
        $_SESSION['user']['notifications'] = $notifications;

        // Message affiché dans la nouvelle langue choisie.
        $_SESSION['flash'] = ['type' => 'success', 'message' => Lang::t('prefs.saved', [], $language)];
        $this->app->redirect('/profil#preferences', 303);
    }

    /** POST /profil/email/annuler : abandonne le changement d'adresse en attente. */
    public function cancelEmailChange(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->render($user, ['Le formulaire est invalide ou a expiré.'], null);
            return;
        }

        (new EmailVerification($this->app->db()))->cancelEmailChange((int) $user['id']);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le changement d\'adresse e-mail a été annulé.'];
        $this->app->redirect('/profil', 303);
    }

    private function currentUser(): ?array
    {
        $sessionUser = $_SESSION['user'] ?? null;
        return $sessionUser ? $this->users->findById((int) $sessionUser['id']) : null;
    }

    private function render(array $user, array $errors, ?array $flash, string $newEmail = ''): void
    {
        $flash = $flash ?? $this->consumeFlash();
        $this->app->render('profile/index', [
            'user' => $user,
            'errors' => $errors,
            'flash' => $flash,
            'newEmail' => $newEmail,
            'preferences' => (new UserPreference($this->app->db()))->forUser((int) $user['id']),
            'csrf_token' => Csrf::token(),
        ]);
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
