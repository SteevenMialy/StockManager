<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLog;
use app\models\Trash;
use app\models\User;
use app\utils\AuditLogger;
use app\utils\Csrf;
use DomainException;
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

        AuditLogger::log('role_changed', 'utilisateur', (int) $id, [
            'nom' => (string) $user['nom'],
            'ancien_role' => (string) $user['role'],
            'nouveau_role' => $role,
        ]);
        $this->setFlash('success', 'Le rôle de l’utilisateur a été mis à jour.');
        $this->app->redirect('/admin', 303);
    }

    /** GET /admin/journal : journal paginé, filtrable par action, utilisateur et période. */
    public function journal(): void
    {
        $query = $this->app->request()->query->getData();
        $filters = AuditLog::normalizeFilters($query);
        $log = new AuditLog($this->app->db());

        $total = $log->count($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($query['page'] ?? 1)), $totalPages);

        $this->app->render('admin/journal', [
            'entries' => $log->search($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters' => $filters,
            'actions' => AuditLogger::ACTIONS,
            'users' => $log->users(),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    /** GET /admin/corbeille : liste paginée de tous les éléments supprimés, filtrable par type. */
    public function trash(): void
    {
        $query = $this->app->request()->query;
        $type = Trash::normalizeType($query->type ?? null);
        $trash = new Trash($this->app->db());

        $total = $trash->count($type);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($query->page ?? 1)), $totalPages);

        $this->app->render('admin/trash', [
            'items' => $trash->items($type, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'types' => Trash::TYPES,
            'type' => $type,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrf_token' => Csrf::token(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function restore(string $type, string $id): void
    {
        if (Trash::normalizeType($type) === '') {
            $this->app->notFound();
            return;
        }
        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->setFlash('error', 'La demande de restauration est invalide.');
            $this->app->redirect('/admin/corbeille');
            return;
        }
        try {
            (new Trash($this->app->db()))->restore($type, (int) $id);
        } catch (DomainException $exception) {
            $this->setFlash('error', $exception->getMessage());
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $name = AuditLogger::targetName($type, (int) $id);
        AuditLogger::log('restore', $type, (int) $id, ['nom' => $name]);
        $this->setFlash('success', '« ' . $name . ' » a été restauré.');
        $this->app->redirect('/admin/corbeille');
    }

    public function permanentDelete(string $type, string $id): void
    {
        $tables = ['categorie' => 'categorie', 'produit' => 'produit', 'fournisseur' => 'fournisseur'];
        if (!isset($tables[$type])) {
            $this->app->notFound();
            return;
        }
        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->setFlash('error', 'La demande de suppression définitive est invalide.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        $relations = [
            'categorie' => ['sql' => 'SELECT COUNT(*) FROM produit WHERE id_categorie = ?', 'label' => 'des produits'],
            'produit' => ['sql' => 'SELECT COUNT(*) FROM mouvement_stock WHERE id_produit = ?', 'label' => 'des mouvements'],
            'fournisseur' => ['sql' => 'SELECT COUNT(*) FROM mouvement_stock WHERE id_fournisseur = ?', 'label' => 'des mouvements'],
        ];
        $check = $this->app->db()->prepare($relations[$type]['sql']);
        $check->execute([(int) $id]);
        if ((int) $check->fetchColumn() > 0) {
            $this->setFlash('error', 'Suppression définitive impossible : l’élément est lié à ' . $relations[$type]['label'] . '.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        // Nom lu avant la suppression : la ligne n'existera plus ensuite.
        $name = AuditLogger::targetName($type, (int) $id);
        $statement = $this->app->db()->prepare('DELETE FROM ' . $tables[$type] . ' WHERE id = ? AND deleted_at IS NOT NULL');
        $statement->execute([(int) $id]);
        if ($statement->rowCount() === 0) {
            $this->setFlash('error', 'Cet élément est introuvable ou n’est plus dans la corbeille.');
            $this->app->redirect('/admin/corbeille');
            return;
        }
        AuditLogger::log('hard_delete', $type, (int) $id, ['nom' => $name]);
        $this->setFlash('success', '« ' . $name . ' » a été supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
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
