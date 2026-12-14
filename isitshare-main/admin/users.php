<?php
/**
 * ISITShare — Administration : liste des utilisateurs
 */
require_once __DIR__ . '/../includes/config.php';

require_admin();

$q = get('q');

$sql = 'SELECT u.*, l.code AS level_code, l.name AS level_name, s.name AS specialty_name,
               (SELECT COUNT(*) FROM documents d WHERE d.user_id = u.id) AS documents_count
        FROM users u
        LEFT JOIN levels l ON l.id = u.level_id
        LEFT JOIN specialties s ON s.id = u.specialty_id';

$params = [];
if ($q !== '') {
    $like               = '%' . like_escape($q) . '%';
    $sql .= ' WHERE (u.first_name LIKE :q_first OR u.last_name LIKE :q_last OR u.email LIKE :q_email)';
    $params[':q_first'] = $like;
    $params[':q_last']  = $like;
    $params[':q_email'] = $like;
}
$sql .= ' ORDER BY u.created_at DESC, u.id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title  = 'Utilisateurs';
$active      = 'admin';
$adminActive = 'users';
require __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 mb-1"><i class="bi bi-people me-2 text-primary"></i>Utilisateurs</h1>
    <p class="text-muted mb-0 small"><?= count($users) ?> compte<?= count($users) > 1 ? 's' : '' ?> inscrit<?= count($users) > 1 ? 's' : '' ?>.</p>
</div>

<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<form class="filter-card mb-4" method="get" action="<?= url('admin/users.php') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label" for="q">Rechercher un utilisateur</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>"
                   placeholder="Nom, prénom ou adresse e-mail…">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Rechercher</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= url('admin/users.php') ?>">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (!$users): ?>
    <div class="empty-state">
        <i class="bi bi-person-x"></i>
        <p class="mb-1 fw-semibold">Aucun utilisateur trouvé.</p>
        <p class="mb-0">Modifiez votre recherche.</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>E-mail</th>
                    <th class="d-none d-md-table-cell">Niveau</th>
                    <th class="d-none d-lg-table-cell">Spécialité</th>
                    <th class="text-center">Documents</th>
                    <th>Rôle</th>
                    <th class="d-none d-lg-table-cell">Inscription</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-circle"><?= e(mb_strtoupper(mb_substr($user['first_name'], 0, 1))) ?></span>
                                <span class="fw-semibold"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></span>
                            </div>
                        </td>
                        <td class="small"><?= e($user['email']) ?></td>
                        <td class="small d-none d-md-table-cell"><?= e($user['level_code'] ?? '—') ?></td>
                        <td class="small d-none d-lg-table-cell"><?= e($user['specialty_name'] ?? '—') ?></td>
                        <td class="text-center"><?= (int) $user['documents_count'] ?></td>
                        <td>
                            <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?>">
                                <?= $user['role'] === 'admin' ? 'Administrateur' : 'Étudiant' ?>
                            </span>
                        </td>
                        <td class="small d-none d-lg-table-cell"><?= e(fr_date($user['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
