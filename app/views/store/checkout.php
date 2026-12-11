<?php
$values = $values ?? ['nom' => '', 'telephone' => '', 'adresse' => ''];
$errors = $errors ?? [];
$cart = $cart ?? [];
$cartProducts = $cart_products ?? [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrfToken = $csrf_token ?? '';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Livraison - StockManager Boutique</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-body-tertiary">
<main class="container py-4">
    <a href="/boutique" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour à la boutique</a>
    <h1 class="h2 mt-3">Coordonnées de livraison</h1>
    <div class="row g-4">
        <section class="col-lg-7">
            <div class="card"><div class="card-body">
                <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <form method="post" action="/boutique/commander" data-resilient>
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><?= \app\utils\Idempotency::field() ?>
                    <div class="mb-3"><label class="form-label" for="nom">Nom du destinataire</label><input class="form-control" id="nom" name="nom" maxlength="100" required value="<?= $escape((string) $values['nom']) ?>"></div>
                    <div class="mb-3"><label class="form-label" for="telephone">Téléphone</label><input class="form-control" id="telephone" name="telephone" type="tel" maxlength="20" required value="<?= $escape((string) $values['telephone']) ?>"></div>
                    <div class="mb-3"><label class="form-label" for="adresse">Adresse de livraison</label><textarea class="form-control" id="adresse" name="adresse" rows="3" maxlength="500" required><?= $escape((string) $values['adresse']) ?></textarea></div>
                    <div class="alert alert-info"><i class="bi bi-cash-coin me-1"></i>Paiement à la livraison. La commande réserve le stock dès sa création.</div>
                    <button class="btn btn-primary" type="submit">Confirmer la commande</button>
                </form>
            </div></div>
        </section>
        <aside class="col-lg-5"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Récapitulatif</h2></div><div class="card-body">
            <?php foreach ($cartProducts as $item): ?>
                <?php $quantity = (int) ($cart[(int) $item['id']] ?? 0); ?>
                <div class="d-flex justify-content-between gap-2 mb-2"><span><?= $escape((string) $item['nom']) ?> × <?= $quantity ?></span><span><?= number_format((float) $item['prix_vente'] * $quantity, 2, ',', ' ') ?> Ar</span></div>
            <?php endforeach; ?>
            <hr><div class="d-flex justify-content-between"><strong>Total</strong><strong><?= number_format((float) ($cart_total ?? 0), 2, ',', ' ') ?> Ar</strong></div>
        </div></div></aside>
    </div>
</main>
<script nonce="<?= $escape((string) \Flight::get('csp_nonce')) ?>" src="/assets/app.js"></script>
</body>
</html>
