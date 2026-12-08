<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\User;
use app\utils\Csrf;
use flight\Engine;

final class AdminController
{
    private const PER_PAGE = 20;
    private User $users;

    public function __construct(private Engine $app)
    {
        $this->users = new User($app->db());
    }

    public function index(): void
    {
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $total = $this->users->countForAdministration();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $this->app->render('admin/users', [
            'users' => $this->users->forAdministration(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $this->consumeFlash(),
            'csrf_token' => Csrf::token(),
        ]);
    }

    public function updateRole(string $id): void
    {
        $data = $this->app->request()->data;
        $role = is_string($data->role ?? null) ? $data->role : '';
        $csrfToken = $data->csrf_token ?? null;

        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->setFlash('error', 'La demande est invalide ou a expiré.');
            $this->app->redirect('/admin', 303);
            return;
        }

        if (!in_array($role, ['visiteur', 'utilisateur', 'gestionnaire'], true)) {
            $this->setFlash('error', 'Le rôle sélectionné n’est pas autorisé.');
            $this->app->redirect('/admin', 303);
            return;
        }

        $user = $this->users->findById((int) $id);
        if ($user === null || $user['role'] === 'admin') {
            $this->setFlash('error', 'Ce compte est introuvable ou son rôle est protégé.');
            $this->app->redirect('/admin', 303);
            return;
        }

        if ($user['role'] === $role) {
            $this->setFlash('info', 'Ce compte possède déjà ce rôle.');
            $this->app->redirect('/admin', 303);
            return;
        }

        if (!$this->users->updateRole((int) $id, $role)) {
            $this->setFlash('error', 'Le rôle de ce compte n’a pas pu être modifié.');
            $this->app->redirect('/admin', 303);
            return;
        }

        $this->setFlash('success', 'Le rôle de l’utilisateur a été mis à jour.');
        $this->app->redirect('/admin', 303);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
