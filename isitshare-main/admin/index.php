<?php
/**
 * ISITShare — Dashboard administrateur
 */
require_once __DIR__ . '/../includes/config.php';

require_admin();

$pdo = db();

$totals = [
    'users'      => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'students'   => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'admins'     => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
    'documents'  => (int) $pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn(),
    'published'  => (int) $pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'published'")->fetchColumn(),
    'hidden'     => (int) $pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'hidden'")->fetchColumn(),
    'downloads'  => (int) $pdo->query('SELECT COALESCE(SUM(downloads), 0) FROM documents')->fetchColumn(),
    'subjects'   => (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
];

$byCategory = $pdo->query(
    'SELECT c.name, c.slug, COUNT(d.id) AS total
     FROM categories c
     LEFT JOIN documents d ON d.category_id = c.id
     GROUP BY c.id, c.name, c.slug
     ORDER BY total DESC, c.id'
)->fetchAll();

$maxCategory = max(1, ...array_map(static fn($row) => (int) $row['total'], $byCategory));

$topDocuments = $pdo->query(
    DOCUMENT_SELECT . " WHERE d.status = 'published' ORDER BY d.downloads DESC, d.title LIMIT 5"
)->fetchAll();

$latestUsers = $pdo->query(
    'SELECT u.*, l.code AS level_code, s.name AS specialty_name
     FROM users u
     LEFT JOIN levels l ON l.id = u.level_id
     LEFT JOIN specialties s ON s.id = u.specialty_id
     ORDER BY u.created_at DESC, u.id DESC LIMIT 5'
)->fetchAll();

$page_title  = 'Dashboard administrateur';
$active      = 'admin';
$adminActive = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-speedometer2 me-2 text-primary"></i>Tableau de bord</h1>
        <p class="text-muted mb-0 small">Vue d'ensemble de la plateforme ISITShare.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= url('admin/document-form.php') ?>">
        <i class="bi bi-plus-lg me-1"></i>Ajouter un document
    </a>
</div>

<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div class="stat-value"><?= $totals['users'] ?></div>
            <div class="stat-label">Utilisateurs</div>
            <div class="small text-muted mt-1"><?= $totals['students'] ?> étudiants · <?= $totals['admins'] ?> admin</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-file-earmark-pdf"></i></div>
            <div class="stat-value"><?= $totals['documents'] ?></div>
            <div class="stat-label">Documents</div>
            <div class="small text-muted mt-1"><?= $totals['published'] ?> publiés · <?= $totals['hidden'] ?> masqués</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-download"></i></div>
            <div class="stat-value"><?= number_format($totals['downloads'], 0, ',', ' ') ?></div>
            <div class="stat-label">Téléchargements</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="bi bi-journal-bookmark"></i></div>
            <div class="stat-value"><?= $totals['subjects'] ?></div>
            <div class="stat-label">Matières</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3" style="letter-spacing:.5px;">Répartition par type</h2>
                <?php foreach ($byCategory as $row): ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold"><?= e($row['name']) ?></span>
                            <span class="text-muted"><?= (int) $row['total'] ?></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar"
                                 style="width: <?= (int) round(((int) $row['total'] / $maxCategory) * 100) ?>%"
                                 aria-valuenow="<?= (int) $row['total'] ?>" aria-valuemin="0"
                                 aria-valuemax="<?= $maxCategory ?>"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <a class="btn btn-outline-primary btn-sm mt-2" href="<?= url('admin/categories.php') ?>">
                    Gérer les catégories <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3" style="letter-spacing:.5px;">Documents les plus téléchargés</h2>
                <?php if (!$topDocuments): ?>
                    <p class="text-muted small mb-0">Aucun document publié.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($topDocuments as $doc): ?>
                            <li class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                                <div class="overflow-hidden">
                                    <a class="fw-semibold d-block text-truncate"
                                       href="<?= url('document.php?id=' . (int) $doc['id']) ?>">
                                        <?= e($doc['title']) ?>
                                    </a>
                                    <small class="text-muted">
                                        <?= e($doc['subject_name']) ?> · <?= e($doc['level_code']) ?> ·
                                        <?= e($doc['category_name']) ?>
                                    </small>
                                </div>
                                <span class="badge badge-soft"><i class="bi bi-download me-1"></i><?= (int) $doc['downloads'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 text-uppercase text-muted mb-0" style="letter-spacing:.5px;">Derniers inscrits</h2>
                    <a class="btn btn-sm btn-outline-primary" href="<?= url('admin/users.php') ?>">Tous les utilisateurs</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>E-mail</th>
                                <th>Niveau</th>
                                <th>Spécialité</th>
                                <th>Rôle</th>
                                <th>Inscription</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($latestUsers as $user): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></td>
                                    <td class="small"><?= e($user['email']) ?></td>
                                    <td class="small"><?= e($user['level_code'] ?? '—') ?></td>
                                    <td class="small"><?= e($user['specialty_name'] ?? '—') ?></td>
                                    <td>
                                        <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?>">
                                            <?= $user['role'] === 'admin' ? 'Admin' : 'Étudiant' ?>
                                        </span>
                                    </td>
                                    <td class="small"><?= e(fr_date($user['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
