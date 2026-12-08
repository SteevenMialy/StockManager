<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\utils\Csrf;
use DomainException;
use flight\Engine;

final class OrderManagementController
{
    private const PER_PAGE = 20;
    private Order $orders;

    public function __construct(private Engine $app)
    {
        $this->orders = new Order($app->db());
    }

    public function index(): void
    {
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $total = $this->orders->countForManagement();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $this->app->render('orders/index', [
            'orders' => $this->orders->forManagement(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(string $id): void
    {
        $order = $this->orders->findForManagement((int) $id);
        if ($order === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('orders/detail', [
            'order' => $order,
            'lines' => $this->orders->lines((int) $id),
            'history' => $this->orders->history((int) $id),
            'csrf_token' => Csrf::token(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function updateStatus(string $id): void
    {
        $token = $this->app->request()->data->csrf_token ?? null;
        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            $this->setFlash('error', 'La demande est invalide ou a expiré.');
            $this->app->redirect('/commandes/' . (int) $id, 303);
            return;
        }

        $status = $this->app->request()->data->statut ?? null;
        if (!is_string($status)) {
            $this->setFlash('error', 'Le statut fourni est invalide.');
            $this->app->redirect('/commandes/' . (int) $id, 303);
            return;
        }

        try {
            $this->orders->updateStatus(
                (int) $id,
                $status,
                (int) $_SESSION['user']['id'],
                (string) $_SESSION['user']['role']
            );
            $this->setFlash('success', 'Le statut de la commande a été mis à jour.');
        } catch (DomainException $exception) {
            $this->setFlash('error', $exception->getMessage());
        }
        $this->app->redirect('/commandes/' . (int) $id, 303);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['order_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['order_flash'] ?? null;
        unset($_SESSION['order_flash']);
        return $flash;
    }
}
