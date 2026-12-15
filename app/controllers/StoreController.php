<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\utils\Csrf;
use app\utils\Idempotency;
use DomainException;
use flight\Engine;

final class StoreController
{
    private const CATALOG_PER_PAGE = 12;
    private const ORDERS_PER_PAGE = 15;
    private Order $orders;

    public function __construct(private Engine $app)
    {
        $this->orders = new Order($app->db());
    }

    public function index(): void
    {
        $search = trim((string) ($this->app->request()->query->q ?? ''));
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $total = $this->orders->countAvailableProducts($search);
        $totalPages = max(1, (int) ceil($total / self::CATALOG_PER_PAGE));
        $page = min($page, $totalPages);
        $cart = $this->cart();
        $cartProducts = $this->orders->productsForCart($cart);
        $this->app->render('store/index', [
            'products' => $this->orders->paginateAvailableProducts($search, self::CATALOG_PER_PAGE, ($page - 1) * self::CATALOG_PER_PAGE),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'cart' => $cart,
            'cart_products' => $cartProducts,
            'cart_total' => $this->cartTotal($cartProducts, $cart),
            'search' => $search,
            'csrf_token' => Csrf::token(),
            'user' => $_SESSION['user'] ?? null,
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function updateCart(): void
    {
        if (!Csrf::isValid($this->csrfToken())) {
            $this->flash('error', 'Le formulaire a expiré. Rechargez la page et réessayez.');
            $this->app->redirect('/boutique', 303);
            return;
        }

        $data = $this->app->request()->data;
        $action = is_string($data->action ?? null) ? $data->action : '';
        $productId = filter_var($data->product_id ?? null, FILTER_VALIDATE_INT);
        $cart = $this->cart();

        if ($action === 'remove' && $productId !== false && $productId > 0) {
            unset($cart[$productId]);
            $_SESSION['cart'] = $cart;
            $this->flash('success', 'Article retiré du panier.');
            $this->app->redirect('/boutique', 303);
            return;
        }

        $quantity = filter_var($data->quantity ?? null, FILTER_VALIDATE_INT);
        if ($action !== 'add' || $productId === false || $productId < 1 || $quantity === false || $quantity < 1 || $quantity > 99) {
            $this->flash('error', 'Choisissez un article et une quantité valide.');
            $this->app->redirect('/boutique', 303);
            return;
        }

        $products = $this->orders->productsForCart([$productId => $quantity]);
        $product = $products[0] ?? null;
        $newQuantity = (int) ($cart[$productId] ?? 0) + $quantity;
        if ($product === null || $newQuantity > (int) $product['stock_actuel']) {
            $this->flash('error', 'La quantité demandée dépasse le stock disponible.');
            $this->app->redirect('/boutique', 303);
            return;
        }

        $cart[$productId] = $newQuantity;
        $_SESSION['cart'] = $cart;
        $this->flash('success', 'Article ajouté au panier.');
        $this->app->redirect('/boutique', 303);
    }

    public function checkout(): void
    {
        if (!$this->requireVisitor()) {
            return;
        }
        if ($this->cart() === []) {
            $this->flash('error', 'Votre panier est vide.');
            $this->app->redirect('/boutique', 303);
            return;
        }
        $user = $_SESSION['user'];
        $this->app->render('store/checkout', [
            'values' => ['nom' => $user['nom'] ?? '', 'telephone' => '', 'adresse' => ''],
            'errors' => [],
            'csrf_token' => Csrf::token(),
            'user' => $user,
        ]);
    }

    public function placeOrder(): void
    {
        if (!$this->requireVisitor()) {
            return;
        }

        $data = $this->app->request()->data;
        $values = [
            'nom' => trim((string) ($data->nom ?? '')),
            'telephone' => trim((string) ($data->telephone ?? '')),
            'adresse' => trim((string) ($data->adresse ?? '')),
        ];
        $errors = [];
        $userId = (int) $_SESSION['user']['id'];
        $idempotencyKey = Idempotency::fromRequest($data->{Idempotency::FIELD} ?? null);
        if (!Csrf::isValid($this->csrfToken())) {
            $errors[] = 'La session du formulaire a expiré. Rechargez la page et réessayez.';
        } elseif ($this->replayOrder($idempotencyKey, $userId)) {
            // Commande déjà créée par un premier envoi dont la réponse s'est perdue.
            return;
        }
        if ($values['nom'] === '' || mb_strlen($values['nom']) > 100) {
            $errors[] = 'Le nom de livraison est obligatoire (100 caractères maximum).';
        }
        if (!preg_match('/^\+?[0-9\s\-\/\(\)]{6,20}$/', $values['telephone'])) {
            $errors[] = 'Saisissez un numéro de téléphone valide.';
        }
        if ($values['adresse'] === '' || mb_strlen($values['adresse']) > 500) {
            $errors[] = 'L’adresse de livraison est obligatoire (500 caractères maximum).';
        }

        if ($errors !== []) {
            $this->renderCheckout($values, $errors);
            return;
        }

        $message = 'Commande créée. Le paiement se fera à la livraison.';
        $db = $this->app->db();
        try {
            $orderId = $this->orders->create(
                $userId,
                $values['nom'],
                $values['telephone'],
                $values['adresse'],
                $this->cart(),
                static function (int $orderId) use ($db, $idempotencyKey, $userId, $message): void {
                    Idempotency::remember($db, $idempotencyKey, $userId, '/boutique/commander', '/mes-commandes/' . $orderId, $message);
                }
            );
        } catch (\Throwable $exception) {
            // Deux envois simultanés avec la même clé : le second a été annulé.
            if ($this->replayOrder($idempotencyKey, $userId)) {
                return;
            }
            if (!$exception instanceof DomainException) {
                throw $exception;
            }
            $this->renderCheckout($values, [$exception->getMessage()]);
            return;
        }

        unset($_SESSION['cart']);
        $this->flash('success', $message);
        $this->app->redirect('/mes-commandes/' . $orderId, 303);
    }

    /** Redirige vers la commande déjà créée avec cette clé, s'il y en a une. */
    private function replayOrder(?string $key, int $userId): bool
    {
        $previous = Idempotency::previous($this->app->db(), $key, $userId, '/boutique/commander');
        if ($previous === null) {
            return false;
        }
        unset($_SESSION['cart']);
        $this->flash('success', $previous['message'] . ' Cette demande avait déjà été reçue : aucune commande en double.');
        $this->app->redirect($previous['redirect'], 303);
        return true;
    }

    public function myOrders(): void
    {
        if (!$this->requireVisitor()) {
            return;
        }
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $visitorId = (int) $_SESSION['user']['id'];
        $total = $this->orders->countForVisitor($visitorId);
        $totalPages = max(1, (int) ceil($total / self::ORDERS_PER_PAGE));
        $page = min($page, $totalPages);
        $this->app->render('store/orders', [
            'orders' => $this->orders->forVisitor($visitorId, self::ORDERS_PER_PAGE, ($page - 1) * self::ORDERS_PER_PAGE),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrf_token' => Csrf::token(),
            'flash' => $this->consumeFlash(),
            'user' => $_SESSION['user'],
        ]);
    }

    public function showOrder(string $id): void
    {
        if (!$this->requireVisitor()) {
            return;
        }
        $order = $this->orders->findForVisitor((int) $id, (int) $_SESSION['user']['id']);
        if ($order === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('store/order-detail', [
            'order' => $order,
            'lines' => $this->orders->lines((int) $id),
            'history' => $this->orders->history((int) $id),
            'flash' => $this->consumeFlash(),
            'csrf_token' => Csrf::token(),
            'user' => $_SESSION['user'],
        ]);
    }

    public function cancelOrder(string $id): void
    {
        if (!$this->requireVisitor()) {
            return;
        }
        if (!Csrf::isValid($this->csrfToken())) {
            $this->flash('error', 'La demande d’annulation est invalide.');
            $this->app->redirect('/mes-commandes', 303);
            return;
        }

        try {
            $this->orders->updateStatus(
                (int) $id,
                'annulee',
                (int) $_SESSION['user']['id'],
                'visiteur'
            );
            $this->flash('success', 'La commande a été annulée et le stock a été libéré.');
        } catch (DomainException $exception) {
            $this->flash('error', $exception->getMessage());
        }
        $this->app->redirect('/mes-commandes/' . (int) $id, 303);
    }

    private function renderCheckout(array $values, array $errors): void
    {
        $cart = $this->cart();
        $cartProducts = $this->orders->productsForCart($cart);
        $this->app->render('store/checkout', [
            'values' => $values,
            'errors' => $errors,
            'csrf_token' => Csrf::token(),
            'user' => $_SESSION['user'],
            'cart_products' => $cartProducts,
            'cart' => $cart,
            'cart_total' => $this->cartTotal($cartProducts, $cart),
        ]);
    }

    private function requireVisitor(): bool
    {
        $user = $_SESSION['user'] ?? null;
        if (!is_array($user) || !isset($user['id'])) {
            $this->app->redirect('/login', 303);
            return false;
        }
        if (($user['role'] ?? '') !== 'visiteur') {
            $this->app->response()->status(403);
            $this->app->render('access/forbidden', [
                'message' => 'La boutique et les commandes clients sont réservées aux comptes visiteurs.',
            ]);
            return false;
        }
        return true;
    }

    private function cart(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) {
            return [];
        }
        $normalized = [];
        foreach ($cart as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;
            if ($productId > 0 && $quantity > 0 && $quantity <= 99) {
                $normalized[$productId] = $quantity;
            }
        }
        return $normalized;
    }

    private function cartTotal(array $products, array $cart): float
    {
        $total = 0.0;
        foreach ($products as $product) {
            $total += (float) $product['prix_vente'] * (int) ($cart[(int) $product['id']] ?? 0);
        }
        return round($total, 2);
    }

    private function csrfToken(): ?string
    {
        $token = $this->app->request()->data->csrf_token ?? null;
        return is_string($token) ? $token : null;
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['store_flash'] = ['type' => $type, 'message' => $message];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['store_flash'] ?? null;
        unset($_SESSION['store_flash']);
        return $flash;
    }
}
