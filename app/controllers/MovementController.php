<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Movement;
use flight\Engine;

final class MovementController
{
    private const PER_PAGE = 15;
    private Movement $movements;

    public function __construct(private Engine $app)
    {
        $this->movements = new Movement($app->db());
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $filters = [
            'type' => trim((string) ($query->type ?? '')),
            'product_id' => trim((string) ($query->product_id ?? '')),
            'supplier_id' => trim((string) ($query->supplier_id ?? '')),
            'user_id' => trim((string) ($query->user_id ?? '')),
            'date_from' => trim((string) ($query->date_from ?? '')),
            'date_to' => trim((string) ($query->date_to ?? '')),
            'sort' => trim((string) ($query->sort ?? 'date')),
            'direction' => trim((string) ($query->direction ?? 'desc')),
        ];
        $currentUser = $_SESSION['user'] ?? null;
        $canViewAll = in_array($currentUser['role'] ?? '', ['gestionnaire', 'admin'], true);
        if (!$canViewAll) {
            $filters['user_id'] = (string) ($currentUser['id'] ?? 0);
        }
        $page = max(1, (int) ($query->page ?? 1));
        $total = $this->movements->count($filters);

        $this->app->render('mouvements/index', [
            'movements' => $this->movements->paginate($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters' => $filters,
            'products' => $this->movements->products(),
            'suppliers' => $this->movements->suppliers(),
            'users' => $this->movements->users(),
            'can_view_all' => $canViewAll,
            'page' => $page,
            'totalPages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }
}
