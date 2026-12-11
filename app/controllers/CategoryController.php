<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Category;
use app\utils\AuditLogger;
use app\utils\Csrf;
use flight\Engine;
use PDOException;

final class CategoryController
{
    private const PER_PAGE = 10;
    private Category $categories;

    public function __construct(private Engine $app)
    {
        $this->categories = new Category($app->db());
    }

    public function index(): void
    {
        $query = trim((string) ($this->app->request()->query->q ?? ''));
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $total = $this->categories->count($query);
        $categories = $this->categories->paginate($query, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        $this->app->render('categories/index', [
            'categories' => $categories,
            'query' => $query,
            'page' => $page,
            'totalPages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'flash' => $this->consumeFlash(),
            'csrf_token' => Csrf::token(),
        ]);
    }

    public function create(): void
    {
        $this->renderForm('Nouvelle categorie', ['id' => null, 'nom' => '', 'actif' => 1]);
    }

    public function edit(string $id): void
    {
        $id = (int) $id;
        $category = $this->categories->findById($id);
        if ($category === null) {
            $this->app->notFound();
            return;
        }
        $this->renderForm('Modifier la categorie', $category);
    }

    public function save(?string $id = null): void
    {
        $id = $id !== null ? (int) $id : null;
        $data = $this->app->request()->data;
        $csrfToken = $data->csrf_token ?? null;
        $name = trim((string) ($data->nom ?? ''));
        $active = isset($data->actif) ? 1 : 0;
        $category = ['id' => $id, 'nom' => $name, 'actif' => $active];

        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->renderForm('Categorie', $category, ['Le formulaire est invalide ou a expire.']);
            return;
        }

        $errors = [];
        if ($name === '') {
            $errors[] = 'Le nom de la categorie est obligatoire.';
        } elseif (mb_strlen($name) > 100) {
            $errors[] = 'Le nom ne doit pas depasser 100 caracteres.';
        }
        if ($id !== null && $this->categories->findById($id) === null) {
            $this->app->notFound();
            return;
        }
        if ($errors !== []) {
            $this->renderForm($id === null ? 'Nouvelle categorie' : 'Modifier la categorie', $category, $errors);
            return;
        }

        try {
            if ($id === null) {
                $this->categories->create($name, $active);
                $this->setFlash('success', 'Categorie creee avec succes.');
            } else {
                $this->categories->update($id, $name, $active);
                $this->setFlash('success', 'Categorie modifiee avec succes.');
            }
        } catch (PDOException $exception) {
            if (strpos(strtolower($exception->getMessage()), 'unique') !== false) {
                $this->renderForm($id === null ? 'Nouvelle categorie' : 'Modifier la categorie', $category, ['Une categorie portant ce nom existe deja.']);
                return;
            }
            throw $exception;
        }

        $this->app->redirect('/categories');
    }

    public function delete(string $id): void
    {
        $id = (int) $id;
        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->setFlash('error', 'La demande de suppression est invalide.');
            $this->app->redirect('/categories');
            return;
        }

        if ($this->categories->findById($id) === null) {
            $this->app->notFound();
            return;
        }
        if ($this->categories->activeProductCount($id) > 0) {
            $this->setFlash('error', 'Suppression impossible : cette categorie est utilisee par des produits actifs.');
            $this->app->redirect('/categories');
            return;
        }

        $this->categories->delete($id);
        AuditLogger::log('soft_delete', 'categorie', $id, ['nom' => AuditLogger::targetName('categorie', $id)]);
        $this->setFlash('success', 'Categorie supprimee avec succes.');
        $this->app->redirect('/categories');
    }

    public function permanentDelete(string $id): void
    {
        $id = (int) $id;
        $csrfToken = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->setFlash('error', 'La demande de suppression définitive est invalide.');
            $this->app->redirect('/categories');
            return;
        }

        $check = $this->app->db()->prepare('SELECT COUNT(*) FROM produit WHERE id_categorie = ?');
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            $this->setFlash('error', 'Suppression définitive impossible : cette catégorie est liée à un produit.');
            $this->app->redirect('/categories');
            return;
        }

        $name = AuditLogger::targetName('categorie', $id);
        $this->categories->permanentDelete($id);
        if (AuditLogger::targetName('categorie', $id) === null && $name !== null) {
            AuditLogger::log('hard_delete', 'categorie', $id, ['nom' => $name]);
        }
        $this->setFlash('success', 'Catégorie supprimée définitivement.');
        $this->app->redirect('/categories');
    }

    private function renderForm(string $title, array $category, array $errors = []): void
    {
        $this->app->render('categories/form', [
            'title' => $title,
            'category' => $category,
            'errors' => $errors,
            'csrf_token' => Csrf::token(),
        ]);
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
