<?php

declare(strict_types=1);

namespace app\utils;

use PDO;

/**
 * Idempotence des formulaires sensibles (entrée, sortie, commande, statut).
 *
 * Le formulaire porte un champ caché "idempotency_key", tiré au hasard à
 * l'affichage. Si la connexion coupe après l'enregistrement mais avant la
 * réponse, l'utilisateur renvoie le même formulaire avec la même clé : le
 * serveur la reconnaît et renvoie le résultat déjà obtenu sans refaire l'action.
 */
final class Idempotency
{
    public const FIELD = 'idempotency_key';

    /** Nouvelle clé à placer dans le formulaire. */
    public static function newKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** Clé reçue, ou null si elle est absente ou mal formée. */
    public static function fromRequest(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-f0-9]{32}$/', $value) === 1 ? $value : null;
    }

    /**
     * Résultat déjà enregistré pour cette clé (redirection et message), ou
     * null si la requête n'a jamais abouti. Une clé appartenant à un autre
     * utilisateur ou à une autre route est ignorée.
     *
     * @return array{redirect: string, message: string}|null
     */
    public static function previous(PDO $db, ?string $key, int $userId, string $route): ?array
    {
        if ($key === null) {
            return null;
        }
        $statement = $db->prepare('SELECT resultat FROM requete_traitee WHERE cle = ? AND id_utilisateur = ? AND route = ?');
        $statement->execute([$key, $userId, $route]);
        $result = $statement->fetchColumn();
        $data = $result === false ? null : json_decode((string) $result, true);

        return is_array($data) && isset($data['redirect'], $data['message']) ? $data : null;
    }

    /**
     * Enregistre la clé. À appeler DANS la transaction de l'action : si
     * l'action échoue, la clé disparaît avec elle ; si deux envois arrivent en
     * même temps, la clé primaire fait échouer le second, qui est annulé.
     */
    public static function remember(PDO $db, ?string $key, int $userId, string $route, string $redirect, string $message): void
    {
        if ($key === null) {
            return;
        }
        $db->prepare('INSERT INTO requete_traitee (cle, id_utilisateur, route, resultat) VALUES (?, ?, ?, ?)')
            ->execute([$key, $userId, $route, json_encode(['redirect' => $redirect, 'message' => $message], JSON_UNESCAPED_UNICODE)]);
    }

    /** Champ caché à insérer dans un formulaire. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . self::newKey() . '">';
    }
}
