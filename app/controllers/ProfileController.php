<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\User;
use app\utils\Csrf;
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

    private function currentUser(): ?array
    {
        $sessionUser = $_SESSION['user'] ?? null;
        return $sessionUser ? $this->users->findById((int) $sessionUser['id']) : null;
    }

    private function render(array $user, array $errors, ?array $flash): void
    {
        $flash = $flash ?? $this->consumeFlash();
        $this->app->render('profile/index', [
            'user' => $user,
            'errors' => $errors,
            'flash' => $flash,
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
