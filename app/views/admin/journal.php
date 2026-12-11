<?php
$pageTitle = 'Journal des actions';
$breadcrumb = 'Journal';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$filters = $filters ?? ['action' => '', 'user_id' => '', 'date_from' => '', 'date_to' => ''];
$activeFilters = array_filter($filters, static fn(string $value): bool => $value !== '');
$pageUrl = static fn(int $target): string => '/admin/journal?' . http_build_query($activeFilters + ['page' => $target]);
$formatDetails = static function (?string $json) use ($escape): string {
    $data = $json !== null && $json !== '' ? json_decode($json, true) : null;
    if (!is_array($data) || $data === []) {
        return '<span class="text-secondary">—</span>';
    }
    $parts = [];
    foreach ($data as $key => $value) {
        $text = match (true) {
            is_bool($value) => $value ? 'oui' : 'non',
            $value === null => '—',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        };
        $parts[] = '<strong>' . $escape((string) $key) . '</strong> : ' . $escape((string) $text);
    }
    return implode('<br>', $parts);
};
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="card mb-4">
    <div class="card-body">
        <form class="row g-2 align-items-end" method="get" action="/admin/journal">
            <div class="col-md-3">
                <label class="form-label" for="action">Action</label>
                <select class="form-select" id="action" name="action">
                    <option value="">Toutes</option>
                    <?php foreach ($actions as $code => $label): ?>
                        <option value="<?= $escape($code) ?>"<?= $filters['action'] === $code ? ' selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="user_id">Utilisateur</label>
                <select class="form-select" id="user_id" name="user_id">
                    <option value="">Tous</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user['id'] ?>"<?= $filters['user_id'] === (string) $user['id'] ? ' selected' : '' ?>><?= $escape((string) $user['nom'] . ' (' . $user['email'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="date_from">Du</label>
                <input class="form-control" type="date" id="date_from" name="date_from" value="<?= $escape($filters['date_from']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="date_to">Au</label>
                <input class="form-control" type="date" id="date_to" name="date_to" value="<?= $escape($filters['date_to']) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                <a class="btn btn-outline-secondary" href="/admin/journal">Effacer</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h4 class="mb-0"><?= (int) $total ?> entrée(s)</h4></div>
    <div class="card-body">
        <?php if ($entries === []): ?>
            <p class="text-secondary mb-0">Aucune action ne correspond à ces filtres.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Date</th><th>Action</th><th>Utilisateur</th><th>Cible</th><th>Détails</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td class="text-nowrap"><?= $escape((string) $entry['date_locale']) ?></td>
                        <td><span class="badge text-bg-secondary"><?= $escape((string) ($actions[$entry['action']] ?? $entry['action'])) ?></span></td>
                        <td><?= $entry['utilisateur'] !== null ? $escape((string) $entry['utilisateur']) : '<span class="text-secondary">—</span>' ?></td>
                        <td><?= $entry['cible_type'] !== null ? $escape((string) $entry['cible_type']) . ($entry['cible_id'] !== null ? ' #' . (int) $entry['cible_id'] : '') : '<span class="text-secondary">—</span>' ?></td>
                        <td class="small"><?= $formatDetails($entry['details']) ?></td>
                        <td class="small text-secondary"><?= $escape((string) ($entry['ip'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav aria-label="Pagination du journal"><ul class="pagination pagination-sm mb-0 justify-content-end">
                <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= $escape($pageUrl(max(1, $page - 1))) ?>">Précédent</a></li>
                <li class="page-item disabled"><span class="page-link">Page <?= (int) $page ?> / <?= (int) $totalPages ?></span></li>
                <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="<?= $escape($pageUrl(min($totalPages, $page + 1))) ?>">Suivant</a></li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
