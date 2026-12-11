<?php
$products = $products ?? [];
$cart = $cart ?? [];
$cartProducts = $cart_products ?? [];
$search = $search ?? '';
$user = $user ?? null;
$flash = $flash ?? null;
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
$cartIsStale = count($cartProducts) < count($cart);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrfToken = $csrf_token ?? '';
$pageUrl = static fn(int $number): string => '/boutique?' . http_build_query(array_filter([
    'q' => $search,
    'page' => $number,
], static fn($value): bool => $value !== ''));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Boutique - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand bg-body border-bottom">
    <div class="container"><a class="navbar-brand fw-semibold" href="/boutique"><i class="bi bi-box-seam text-primary me-2"></i>StockManager Boutique</a>
        <div class="d-flex align-items-center gap-2">
            <?php if ($user !== null): ?>
                <a class="btn btn-outline-primary btn-sm" href="/mes-commandes"><i class="bi bi-receipt me-1"></i>Mes commandes</a>
                <form method="post" action="/logout" class="m-0"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><button class="btn btn-outline-secondary btn-sm" type="submit">Déconnexion</button></form>
            <?php else: ?>
                <a class="btn btn-outline-primary btn-sm" href="/login">Connexion</a>
                <a class="btn btn-primary btn-sm" href="/inscription">Créer un compte</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div><h1 class="h2 mb-1">Catalogue</h1><p class="text-secondary mb-0">Produits disponibles en stock. Paiement à la livraison.</p></div>
        <form class="d-flex gap-2" method="get" action="/boutique">
            <label class="visually-hidden" for="q">Rechercher un produit</label>
            <input class="form-control" id="q" type="search" name="q" value="<?= $escape($search) ?>" placeholder="Produit ou référence">
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i><span class="visually-hidden">Rechercher</span></button>
        </form>
    </div>
    <?php if ($flash !== null): ?><div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?>" role="status"><?= $escape((string) ($flash['message'] ?? '')) ?></div><?php endif; ?>
    <?php if ($user !== null && ($user['email_verified'] ?? true) === false): ?><div class="alert alert-warning" role="status"><i class="bi bi-exclamation-triangle me-1"></i>Votre adresse e-mail n'est pas encore vérifiée : ouvrez le lien reçu par e-mail pour pouvoir passer commande. <a href="/profil#adresse-email">Renvoyer le lien</a></div><?php endif; ?>
    <?php if ($cartIsStale): ?><div class="alert alert-warning" role="status">Un ou plusieurs articles du panier ne sont plus disponibles. Vérifiez le panier avant de commander.</div><?php endif; ?>
    <div class="row g-4">
        <section class="col-lg-8" aria-label="Produits disponibles">
            <?php if ($products === []): ?>
                <div class="card"><div class="card-body text-center py-5"><i class="bi bi-search display-5 text-secondary"></i><p class="mb-0 mt-3">Aucun produit disponible pour cette recherche.</p></div></div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($products as $product): ?>
                        <div class="col-md-6">
                            <article class="card h-100">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between gap-2"><h2 class="h5"><?= $escape((string) $product['nom']) ?></h2><span class="badge text-bg-success align-self-start"><?= (int) $product['stock_actuel'] ?> en stock</span></div>
                                    <p class="small text-secondary mb-2"><?= $escape((string) $product['reference']) ?><?= !empty($product['categorie']) ? ' · ' . $escape((string) $product['categorie']) : '' ?></p>
                                    <?php if (!empty($product['description'])): ?><p class="text-secondary"><?= $escape((string) $product['description']) ?></p><?php endif; ?>
                                    <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
                                        <strong class="fs-5"><?= number_format((float) $product['prix_vente'], 2, ',', ' ') ?> Ar</strong>
                                        <form method="post" action="/boutique/panier" class="d-flex gap-2">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                            <label class="visually-hidden" for="qty-<?= (int) $product['id'] ?>">Quantité</label>
                                            <input class="form-control form-control-sm" id="qty-<?= (int) $product['id'] ?>" type="number" name="quantity" min="1" max="<?= (int) $product['stock_actuel'] ?>" value="1" style="width:5rem">
                                            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-cart-plus me-1"></i>Ajouter</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4" aria-label="Pagination du catalogue">
                    <p class="small text-secondary text-center"><?= $total ?> produit(s) · page <?= $page ?> sur <?= $totalPages ?></p>
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="<?= $escape($pageUrl($page - 1)) ?>" rel="prev">Précédent</a></li><?php endif; ?>
                        <?php for ($number = 1; $number <= $totalPages; $number++): ?><li class="page-item<?= $number === $page ? ' active' : '' ?>"><a class="page-link" href="<?= $escape($pageUrl($number)) ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a></li><?php endfor; ?>
                        <?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="<?= $escape($pageUrl($page + 1)) ?>" rel="next">Suivant</a></li><?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </section>
        <aside class="col-lg-4" aria-label="Panier">
            <div class="card">
                <div class="card-header"><h2 class="h5 mb-0"><i class="bi bi-cart3 me-2"></i>Panier <span class="badge text-bg-primary"><?= array_sum($cart) ?></span></h2></div>
                <div class="card-body">
                    <?php if ($cartProducts === []): ?>
                        <p class="text-secondary mb-0">Votre panier est vide.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($cartProducts as $item): ?>
                                <?php $quantity = (int) ($cart[(int) $item['id']] ?? 0); ?>
                                <li class="list-group-item px-0 d-flex justify-content-between gap-2">
                                    <div><span class="fw-semibold"><?= $escape((string) $item['nom']) ?></span><br><small class="text-secondary"><?= $quantity ?> × <?= number_format((float) $item['prix_vente'], 2, ',', ' ') ?> Ar</small></div>
                                    <form method="post" action="/boutique/panier"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Retirer <?= $escape((string) $item['nom']) ?>"><i class="bi bi-trash"></i></button></form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="d-flex justify-content-between border-top pt-3 mb-3"><strong>Total</strong><strong><?= number_format((float) $cart_total, 2, ',', ' ') ?> Ar</strong></div>
                        <p class="small text-secondary">Paiement à la livraison. Aucun frais de livraison ajouté.</p>
                        <?php if ($user !== null && ($user['role'] ?? '') === 'visiteur'): ?>
                            <a class="btn btn-primary w-100" href="/boutique/commander">Passer la commande</a>
                        <?php elseif ($user === null): ?>
                            <a class="btn btn-primary w-100" href="/login">Connectez-vous pour commander</a>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">La commande en ligne est réservée aux comptes visiteurs.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</main>
</body>
</html>
