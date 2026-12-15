<?php

declare(strict_types=1);

namespace app\models;

use DomainException;
use PDO;
use RuntimeException;

final class Order
{
    public function __construct(private PDO $db)
    {
    }

    public function countAvailableProducts(string $search = ''): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM produit p
             INNER JOIN v_stock_actuel v ON v.id_produit = p.id
             LEFT JOIN categorie c ON c.id = p.id_categorie
             WHERE p.actif = 1 AND v.stock_actuel > 0
                   AND (p.nom LIKE ? OR p.reference LIKE ? OR c.nom LIKE ?)'
        );
        $like = '%' . $search . '%';
        $statement->execute([$like, $like, $like]);
        return (int) $statement->fetchColumn();
    }

    public function paginateAvailableProducts(string $search, int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.reference, p.nom, p.description, p.prix_vente,
                    c.nom AS categorie, v.stock_actuel
             FROM produit p
             INNER JOIN v_stock_actuel v ON v.id_produit = p.id
             LEFT JOIN categorie c ON c.id = p.id_categorie
             WHERE p.actif = 1 AND v.stock_actuel > 0
                   AND (p.nom LIKE ? OR p.reference LIKE ? OR c.nom LIKE ?)
             ORDER BY p.nom COLLATE NOCASE
             LIMIT ? OFFSET ?'
        );
        $like = '%' . $search . '%';
        $statement->bindValue(1, $like, PDO::PARAM_STR);
        $statement->bindValue(2, $like, PDO::PARAM_STR);
        $statement->bindValue(3, $like, PDO::PARAM_STR);
        $statement->bindValue(4, $limit, PDO::PARAM_INT);
        $statement->bindValue(5, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function productsForCart(array $cart): array
    {
        $ids = array_values(array_filter(array_map('intval', array_keys($cart)), static fn(int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare(
            "SELECT p.id, p.reference, p.nom, p.prix_vente, v.stock_actuel
             FROM produit p
             INNER JOIN v_stock_actuel v ON v.id_produit = p.id
             WHERE p.actif = 1 AND v.stock_actuel > 0 AND p.id IN ({$placeholders})
             ORDER BY p.nom COLLATE NOCASE"
        );
        $statement->execute($ids);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(
        int $visitorId,
        string $deliveryName,
        string $deliveryPhone,
        string $deliveryAddress,
        array $cart,
        ?callable $beforeCommit = null
    ): int {
        if ($cart === []) {
            throw new DomainException('Votre panier est vide.');
        }

        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $products = [];
            $stockStatement = $this->db->prepare(
                'SELECT p.id, p.reference, p.nom, p.prix_vente, v.stock_actuel
                 FROM produit p
                 INNER JOIN v_stock_actuel v ON v.id_produit = p.id
                 WHERE p.id = ? AND p.actif = 1'
            );
            foreach ($cart as $productId => $quantity) {
                $productId = (int) $productId;
                $quantity = (int) $quantity;
                if ($productId < 1 || $quantity < 1) {
                    throw new DomainException('Le panier contient un article ou une quantité invalide.');
                }

                $stockStatement->execute([$productId]);
                $product = $stockStatement->fetch(PDO::FETCH_ASSOC);
                if (!$product || (int) $product['stock_actuel'] < $quantity) {
                    throw new DomainException('Le stock a changé pour un article du panier. Vérifiez les quantités disponibles.');
                }

                $product['quantity'] = $quantity;
                $products[] = $product;
            }

            $total = 0.0;
            foreach ($products as $product) {
                $total += (float) $product['prix_vente'] * (int) $product['quantity'];
            }
            $total = round($total, 2);

            $this->db->prepare(
                'INSERT INTO commande (id_utilisateur, nom_livraison, telephone_livraison, adresse_livraison, total)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$visitorId, $deliveryName, $deliveryPhone, $deliveryAddress, $total]);
            $orderId = (int) $this->db->lastInsertId();

            $lineStatement = $this->db->prepare(
                'INSERT INTO ligne_commande (id_commande, id_produit, reference_produit, nom_produit, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $movementType = $this->movementTypeId('sortie');
            $movementStatement = $this->db->prepare(
                'INSERT INTO mouvement_stock
                    (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
                 VALUES (?, ?, ?, NULL, NULL, ?, CURRENT_TIMESTAMP, ?)'
            );
            $linkStatement = $this->db->prepare(
                "INSERT INTO commande_mouvement (id_commande, id_mouvement, action) VALUES (?, ?, 'reservation')"
            );

            foreach ($products as $product) {
                $lineStatement->execute([
                    $orderId,
                    (int) $product['id'],
                    $product['reference'],
                    $product['nom'],
                    (int) $product['quantity'],
                    (float) $product['prix_vente'],
                ]);
                $movementStatement->execute([
                    (int) $product['id'],
                    $movementType,
                    (int) $product['quantity'],
                    'Commande #' . $orderId . ' - réservation',
                    $visitorId,
                ]);
                $linkStatement->execute([$orderId, (int) $this->db->lastInsertId()]);
            }

            $this->db->prepare(
                "INSERT INTO historique_commande (id_commande, id_utilisateur, ancien_statut, nouveau_statut)
                 VALUES (?, ?, NULL, 'nouvelle')"
            )->execute([$orderId, $visitorId]);
            // Ex. : enregistrement de la clé d'idempotence dans la même transaction.
            if ($beforeCommit !== null) {
                $beforeCommit($orderId);
            }
            $this->db->exec('COMMIT');
            return $orderId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            } else {
                $this->db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    public function countForVisitor(int $visitorId): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM commande WHERE id_utilisateur = ?'
        );
        $statement->execute([$visitorId]);
        return (int) $statement->fetchColumn();
    }

    public function forVisitor(int $visitorId, int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            'SELECT id, statut, total, created_at FROM commande
             WHERE id_utilisateur = ? ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $visitorId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->bindValue(3, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForVisitor(int $orderId, int $visitorId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, id_utilisateur, nom_livraison, telephone_livraison, adresse_livraison,
                    statut, total, created_at, updated_at
             FROM commande WHERE id = ? AND id_utilisateur = ?'
        );
        $statement->execute([$orderId, $visitorId]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);
        return $order ?: null;
    }

    /**
     * Délai maximal (en jours) qu'une commande peut passer dans chaque statut
     * avant d'être considérée en retard. Les statuts finaux (livree, annulee)
     * ne sont jamais en retard.
     */
    /**
     * Transitions de statut autorisées, contrôlées dans updateStatus().
     * Le gestionnaire et l'administrateur suivent tout le tableau ; le client
     * peut seulement annuler sa commande tant qu'elle est nouvelle ou confirmée.
     */
    public const TRANSITIONS = [
        'nouvelle' => ['confirmee', 'annulee'],
        'confirmee' => ['preparation', 'annulee'],
        'preparation' => ['expediee', 'annulee'],
        'expediee' => ['livree'],
        'livree' => [],
        'annulee' => [],
    ];

    public const LATE_AFTER_DAYS = [
        'nouvelle' => 2,
        'confirmee' => 2,
        'preparation' => 3,
        'expediee' => 5,
    ];

    /**
     * Condition SQL "commande en retard" (alias de table : c). La date de
     * référence est le dernier changement de statut (historique_commande),
     * ou la date de création si l'historique est vide. Partagée par l'alerte
     * du tableau de bord et le filtre /commandes?retard=1.
     */
    public static function lateCondition(): string
    {
        $cases = '';
        foreach (self::LATE_AFTER_DAYS as $status => $days) {
            $cases .= sprintf(" WHEN '%s' THEN datetime('now', '-%d days')", $status, (int) $days);
        }
        $statuses = "'" . implode("', '", array_keys(self::LATE_AFTER_DAYS)) . "'";

        return "(c.statut IN ({$statuses})
            AND COALESCE(
                (SELECT MAX(h.created_at) FROM historique_commande h WHERE h.id_commande = c.id),
                c.created_at
            ) < CASE c.statut{$cases} END)";
    }

    public function countLate(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM commande c WHERE ' . self::lateCondition())->fetchColumn();
    }

    public function countForManagement(bool $lateOnly = false): int
    {
        $where = $lateOnly ? ' WHERE ' . self::lateCondition() : '';
        return (int) $this->db->query('SELECT COUNT(*) FROM commande c' . $where)->fetchColumn();
    }

    public function forManagement(int $limit, int $offset, bool $lateOnly = false): array
    {
        $late = self::lateCondition();
        $where = $lateOnly ? ' WHERE ' . $late : '';
        $statement = $this->db->prepare(
            "SELECT c.id, c.nom_livraison, c.statut, c.total, c.created_at, u.nom AS client, u.email,
                    CASE WHEN {$late} THEN 1 ELSE 0 END AS en_retard
             FROM commande c
             INNER JOIN utilisateur u ON u.id = c.id_utilisateur{$where}
             ORDER BY CASE c.statut
                 WHEN 'nouvelle' THEN 1 WHEN 'confirmee' THEN 2 WHEN 'preparation' THEN 3
                 WHEN 'expediee' THEN 4 WHEN 'livree' THEN 5 ELSE 6 END, c.created_at ASC, c.id ASC
             LIMIT ? OFFSET ?"
        );
        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->bindValue(2, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForManagement(int $orderId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT c.*, u.nom AS client, u.email
             FROM commande c INNER JOIN utilisateur u ON u.id = c.id_utilisateur
             WHERE c.id = ?'
        );
        $statement->execute([$orderId]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);
        return $order ?: null;
    }

    public function lines(int $orderId): array
    {
        $statement = $this->db->prepare(
            'SELECT reference_produit, nom_produit, quantite, prix_unitaire
             FROM ligne_commande WHERE id_commande = ? ORDER BY id'
        );
        $statement->execute([$orderId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function history(int $orderId): array
    {
        $statement = $this->db->prepare(
            "SELECT h.ancien_statut, h.nouveau_statut, h.created_at,
                    datetime(h.created_at, 'localtime') AS date_locale, u.nom AS acteur
             FROM historique_commande h
             INNER JOIN utilisateur u ON u.id = h.id_utilisateur
             WHERE h.id_commande = ? ORDER BY h.created_at, h.id"
        );
        $statement->execute([$orderId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus(int $orderId, string $newStatus, int $actorId, string $actorRole, ?callable $beforeCommit = null): void
    {
        $allowedStatuses = ['confirmee', 'preparation', 'expediee', 'livree', 'annulee'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            throw new DomainException('Le statut demandé est invalide.');
        }

        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $statement = $this->db->prepare('SELECT id_utilisateur, statut FROM commande WHERE id = ?');
            $statement->execute([$orderId]);
            $order = $statement->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new DomainException('Cette commande est introuvable.');
            }

            $oldStatus = (string) $order['statut'];
            $isManager = in_array($actorRole, ['gestionnaire', 'admin'], true);
            $isOwner = (int) $order['id_utilisateur'] === $actorId;
            if (!$isManager && !$isOwner) {
                throw new DomainException('Vous ne pouvez pas modifier cette commande.');
            }

            if (!in_array($newStatus, self::TRANSITIONS[$oldStatus] ?? [], true)) {
                throw new DomainException('Cette transition de statut n’est pas autorisée.');
            }
            if (!$isManager && ($oldStatus !== 'nouvelle' && $oldStatus !== 'confirmee' || $newStatus !== 'annulee')) {
                throw new DomainException('Vous pouvez annuler uniquement une commande nouvelle ou confirmée.');
            }

            if ($newStatus === 'annulee') {
                $this->releaseReservedStock($orderId, $actorId);
            }

            $this->db->prepare(
                'UPDATE commande SET statut = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
            )->execute([$newStatus, $orderId]);
            $this->db->prepare(
                'INSERT INTO historique_commande (id_commande, id_utilisateur, ancien_statut, nouveau_statut)
                 VALUES (?, ?, ?, ?)'
            )->execute([$orderId, $actorId, $oldStatus, $newStatus]);
            if ($beforeCommit !== null) {
                $beforeCommit($orderId);
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            } else {
                $this->db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    private function releaseReservedStock(int $orderId, int $actorId): void
    {
        $reservationStatement = $this->db->prepare(
            "SELECT ms.id_produit, ms.quantite
             FROM commande_mouvement cm
             INNER JOIN mouvement_stock ms ON ms.id = cm.id_mouvement
             WHERE cm.id_commande = ? AND cm.action = 'reservation'"
        );
        $reservationStatement->execute([$orderId]);
        $reservations = $reservationStatement->fetchAll(PDO::FETCH_ASSOC);

        $entryType = $this->movementTypeId('entree');
        $movementStatement = $this->db->prepare(
            'INSERT INTO mouvement_stock
                (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
             VALUES (?, ?, ?, NULL, NULL, ?, CURRENT_TIMESTAMP, ?)'
        );
        $linkStatement = $this->db->prepare(
            "INSERT INTO commande_mouvement (id_commande, id_mouvement, action) VALUES (?, ?, 'liberation')"
        );
        foreach ($reservations as $reservation) {
            $movementStatement->execute([
                (int) $reservation['id_produit'],
                $entryType,
                (int) $reservation['quantite'],
                'Commande #' . $orderId . ' - annulation',
                $actorId,
            ]);
            $linkStatement->execute([$orderId, (int) $this->db->lastInsertId()]);
        }
    }

    private function movementTypeId(string $code): int
    {
        $statement = $this->db->prepare('SELECT id FROM typemouvement WHERE code = ? LIMIT 1');
        $statement->execute([$code]);
        $id = (int) $statement->fetchColumn();
        if ($id < 1) {
            throw new RuntimeException('Le type de mouvement "' . $code . '" est introuvable.');
        }
        return $id;
    }
}
