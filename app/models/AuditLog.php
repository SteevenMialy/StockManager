<?php

declare(strict_types=1);

namespace app\models;

use app\utils\AuditLogger;
use DateTimeImmutable;
use PDO;

/** Lecture du journal des actions sensibles pour l'écran /admin/journal. */
final class AuditLog
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Nettoie les filtres reçus dans l'URL : seules les valeurs valides sont gardées
     * (action connue, identifiant entier, dates au format AAAA-MM-JJ).
     */
    public static function normalizeFilters(array $query): array
    {
        $action = (string) ($query['action'] ?? '');
        $userId = (string) ($query['user_id'] ?? '');

        return [
            'action' => isset(AuditLogger::ACTIONS[$action]) ? $action : '',
            'user_id' => ctype_digit($userId) ? $userId : '',
            'date_from' => self::validDate((string) ($query['date_from'] ?? '')),
            'date_to' => self::validDate((string) ($query['date_to'] ?? '')),
        ];
    }

    public function count(array $filters): int
    {
        [$where, $params] = $this->where($filters);
        $statement = $this->db->prepare('SELECT COUNT(*) FROM audit_log a' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($filters);
        $statement = $this->db->prepare(
            "SELECT a.id, a.action, a.cible_type, a.cible_id, a.details, a.ip,
                    datetime(a.created_at, 'localtime') AS date_locale,
                    u.nom AS utilisateur, u.email AS utilisateur_email
             FROM audit_log a
             LEFT JOIN utilisateur u ON u.id = a.id_utilisateur{$where}
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ? OFFSET ?"
        );
        $position = 1;
        foreach ($params as $param) {
            $statement->bindValue($position++, $param);
        }
        $statement->bindValue($position++, $limit, PDO::PARAM_INT);
        $statement->bindValue($position, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Utilisateurs présents dans le journal, pour le filtre. */
    public function users(): array
    {
        return $this->db->query(
            'SELECT DISTINCT u.id, u.nom, u.email FROM audit_log a
             INNER JOIN utilisateur u ON u.id = a.id_utilisateur
             ORDER BY u.nom COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function where(array $filters): array
    {
        $conditions = [];
        $params = [];
        if ($filters['action'] !== '') {
            $conditions[] = 'a.action = ?';
            $params[] = $filters['action'];
        }
        if ($filters['user_id'] !== '') {
            $conditions[] = 'a.id_utilisateur = ?';
            $params[] = (int) $filters['user_id'];
        }
        // Les dates sont stockées en UTC : la comparaison se fait en heure locale.
        if ($filters['date_from'] !== '') {
            $conditions[] = "date(a.created_at, 'localtime') >= ?";
            $params[] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = "date(a.created_at, 'localtime') <= ?";
            $params[] = $filters['date_to'];
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }

    private static function validDate(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }
}
