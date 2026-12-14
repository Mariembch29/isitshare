<?php
/**
 * ISITShare — Profil de l'étudiant connecté
 */
require_once __DIR__ . '/includes/config.php';

require_login();

$me  = current_user();
$pdo = db();

$stmt = $pdo->prepare(DOCUMENT_SELECT . ' WHERE d.user_id = ? ORDER BY d.created_at DESC, d.id DESC');
$stmt->execute([(int) $me['id']]);
$documents = $stmt->fetchAll();

$stats = [
    'documents'   => count($documents),
    'published'   => count(array_filter($documents, static fn($d) => $d['status'] === 'published')),
    'downloads'   => array_sum(array_map(static fn($d) => (int) $d['downloads'], $documents)),
    'last'        => $documents[0]['created_at'] ?? null,
];

$page_title = 'Mon profil';
$active     = '';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-person-circle me-2 text-primary"></i>Mon profil</h1>
        <p class="text-muted mb-0 small">Vos informations et les documents que vous avez partagés.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary btn-sm" href="<?= url('my-documents.php') ?>">
            <i class="bi bi-folder2-open me-1"></i>Gérer mes documents
        </a>
        <a class="btn btn-primary btn-sm" href="<?= url('upload.php') ?>">
            <i class="bi bi-plus-lg me-1"></i>Ajouter un document
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                <span class="avatar-circle mx-auto mb-3" style="width:64px;height:64px;font-size:1.5rem;">
                    <?= e(mb_strtoupper(mb_substr($me['first_name'], 0, 1))) ?>
                </span>
                <h2 class="h5 mb-1"><?= e($me['first_name'] . ' ' . $me['last_name']) ?></h2>
                <p class="text-muted small mb-2"><?= e($me['email']) ?></p>
                <span class="badge <?= $me['role'] === 'admin' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?>">
                    <?= $me['role'] === 'admin' ? 'Administrateur' : 'Étudiant' ?>
                </span>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-muted">Niveau</span>
                    <strong><?= e($me['level_name'] ?? '—') ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-muted">Spécialité</span>
                    <strong><?= e($me['specialty_name'] ?? '—') ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-muted">Inscrit le</span>
                    <strong><?= e(fr_date($me['created_at'])) ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-muted">Documents partagés</span>
                    <strong><?= $stats['documents'] ?></strong>
                </li>
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-value"><?= $stats['documents'] ?></div>
                    <div class="stat-label">Documents</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-value"><?= $stats['published'] ?></div>
                    <div class="stat-label">En ligne</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-value"><?= $stats['downloads'] ?></div>
                    <div class="stat-label">Téléchargements</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-value" style="font-size:1.05rem;"><?= e(fr_date($stats['last'])) ?></div>
                    <div class="stat-label">Dernier ajout</div>
                </div>
            </div>
        </div>

        <div class="section-title">
            <h2 class="h5"><i class="bi bi-collection me-2 text-primary"></i>Mes documents partagés</h2>
            <a class="btn btn-sm btn-outline-primary" href="<?= url('my-documents.php') ?>">Tout voir</a>
        </div>

        <?php if (!$documents): ?>
            <div class="empty-state">
                <i class="bi bi-folder2-open"></i>
                <p class="mb-1 fw-semibold">Vous n'avez encore rien partagé.</p>
                <p class="mb-3">Votre premier document aidera sûrement un camarade.</p>
                <a class="btn btn-primary btn-sm" href="<?= url('upload.php') ?>">Ajouter un document</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 g-3">
                <?php foreach (array_slice($documents, 0, 4) as $doc): ?>
                    <div class="col">
                        <?php require __DIR__ . '/includes/document-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
