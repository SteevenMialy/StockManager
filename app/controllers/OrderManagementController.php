<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\models\UserPreference;
use app\utils\AuditLogger;
use app\utils\Csrf;
use app\utils\Idempotency;
use app\utils\Lang;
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
        $query = $this->app->request()->query;
        $page = max(1, (int) ($query->page ?? 1));
        // Filtre "en retard" : même condition SQL que l'alerte du tableau de bord.
        $lateOnly = ($query->retard ?? '') === '1';
        $total = $this->orders->countForManagement($lateOnly);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $this->app->render('orders/index', [
            'orders' => $this->orders->forManagement(self::PER_PAGE, ($page - 1) * self::PER_PAGE, $lateOnly),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'lateOnly' => $lateOnly,
            'lateCount' => $this->orders->countLate(),
            'lateDelays' => Order::LATE_AFTER_DAYS,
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

        $userId = (int) $_SESSION['user']['id'];
        $redirect = '/commandes/' . (int) $id;
        $idempotencyKey = Idempotency::fromRequest($this->app->request()->data->{Idempotency::FIELD} ?? null);
        if ($this->replayStatus($idempotencyKey, $userId, $redirect)) {
            return;
        }

        $message = 'Le statut de la commande a été mis à jour.';
        $db = $this->app->db();
        $before = $this->orders->findForManagement((int) $id);
        try {
            $this->orders->updateStatus(
                (int) $id,
                $status,
                $userId,
                (string) $_SESSION['user']['role'],
                static function () use ($db, $idempotencyKey, $userId, $redirect, $message): void {
                    Idempotency::remember($db, $idempotencyKey, $userId, $redirect . '/statut', $redirect, $message);
                }
            );
            AuditLogger::log('order_status_changed', 'commande', (int) $id, [
                'ancien_statut' => $before['statut'] ?? null,
                'nouveau_statut' => $status,
            ]);
            $this->setFlash('success', $message);
            $this->notifyCustomer((int) $id, $status);
        } catch (\Throwable $exception) {
            // Deux envois simultanés avec la même clé : le second a été annulé.
            if ($this->replayStatus($idempotencyKey, $userId, $redirect)) {
                return;
            }
            if (!$exception instanceof DomainException) {
                throw $exception;
            }
            $this->setFlash('error', $exception->getMessage());
        }
        $this->app->redirect($redirect, 303);
    }

    /** Un changement de statut déjà appliqué avec cette clé n'est pas rejoué. */
    private function replayStatus(?string $key, int $userId, string $redirect): bool
    {
        $previous = Idempotency::previous($this->app->db(), $key, $userId, $redirect . '/statut');
        if ($previous === null) {
            return false;
        }
        $this->setFlash('success', $previous['message'] . ' Cette demande avait déjà été reçue : elle n’a pas été appliquée deux fois.');
        $this->app->redirect($previous['redirect'], 303);
        return true;
    }

    /**
     * E-mail de suivi au client, seulement s'il a activé les notifications
     * dans ses préférences, et rédigé dans la langue qu'il a choisie.
     */
    private function notifyCustomer(int $orderId, string $status): void
    {
        $order = $this->orders->findForManagement($orderId);
        if ($order === null) {
            return;
        }

        $preferences = (new UserPreference($this->app->db()))->forUser((int) $order['id_utilisateur']);
        if (!$preferences['notifications']) {
            return;
        }

        $locale = $preferences['langue'];
        $mailer = $this->app->mailer();
        $params = [
            'id' => $orderId,
            'name' => (string) $order['client'],
            'status' => Lang::t('status.' . $status, [], $locale),
            'url' => $mailer->url('/mes-commandes/' . $orderId),
        ];
        $mailer->send(
            (string) $order['email'],
            Lang::t('mail.order_status.subject', $params, $locale),
            Lang::t('mail.order_status.body', $params, $locale)
        );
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
