<?php
/**
 * ISITShare — Fiche détaillée d'un document
 */
require_once __DIR__ . '/includes/config.php';

$id  = get_int('id');
$doc = $id > 0 ? find_document($id) : null;
$me  = current_user();

$canView = false;
if ($doc) {
    $isOwner = $me && (int) $me['id'] === (int) $doc['user_id'];
    $isAdmin = $me && $me['role'] === 'admin';
    $canView = $doc['status'] === 'published' || $isOwner || $isAdmin;
}

if (!$doc || !$canView) {
    http_response_code(404);
    $page_title = 'Document introuvable';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="empty-state">
        <i class="bi bi-exclamation-octagon"></i>
        <p class="mb-1 fw-semibold">Document introuvable</p>
        <p class="mb-3">Ce document n'existe pas ou a été retiré de la plateforme.</p>
        <a class="btn btn-primary btn-sm" href="<?= url('library.php') ?>">Retour à la bibliothèque</a>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$isOwner = $me && (int) $me['id'] === (int) $doc['user_id'];
$isAdmin = $me && $me['role'] === 'admin';

$similarStmt = db()->prepare(
    DOCUMENT_SELECT . " WHERE d.status = 'published' AND d.subject_id = ? AND d.id <> ? ORDER BY d.created_at DESC LIMIT 3"
);
$similarStmt->execute([(int) $doc['subject_id'], (int) $doc['id']]);
$similar = $similarStmt->fetchAll();

$page_title = $doc['title'];
$active     = 'library';
require __DIR__ . '/includes/header.php';
?>

<nav aria-label="Fil d'Ariane" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Accueil</a></li>
        <li class="breadcrumb-item"><a href="<?= url('library.php') ?>">Bibliothèque</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e(excerpt($doc['title'], 45)) ?></li>
    </ol>
</nav>

<section class="doc-detail-head mb-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge cat-badge cat-<?= e($doc['category_slug']) ?>"><?= e($doc['category_name']) ?></span>
                <span class="badge bg-light text-dark"><?= e($doc['level_code']) ?></span>
                <span class="badge bg-light text-dark">Semestre <?= (int) $doc['semester'] ?></span>
                <?php if ($doc['status'] === 'hidden'): ?>
                    <span class="badge bg-warning text-dark"><i class="bi bi-eye-slash me-1"></i>Masqué</span>
                <?php endif; ?>
            </div>
            <h1 class="h3 mb-2"><?= e($doc['title']) ?></h1>
            <p class="meta mb-0">
                <i class="bi bi-journal-bookmark me-1"></i><?= e($doc['subject_name']) ?>
                <span class="mx-2">·</span>
                <i class="bi bi-person me-1"></i><?= e($doc['first_name'] . ' ' . $doc['last_name']) ?>
                <span class="mx-2">·</span>
                <i class="bi bi-calendar3 me-1"></i><?= e(fr_date($doc['created_at'])) ?>
            </p>
        </div>
        <div class="d-flex flex-column gap-2">
            <a class="btn btn-accent px-4" href="<?= url('download.php?id=' . (int) $doc['id']) ?>">
                <i class="bi bi-download me-1"></i>Télécharger le PDF
            </a>
            <?php if ($isAdmin): ?>
                <a class="btn btn-outline-light btn-sm" href="<?= url('admin/document-form.php?id=' . (int) $doc['id']) ?>">
                    <i class="bi bi-pencil-square me-1"></i>Modifier (admin)
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3" style="letter-spacing:.5px;">Description</h2>
                <p class="mb-0" style="white-space: pre-line;"><?= e($doc['description'] ?: 'Aucune description fournie par l\'auteur.') ?></p>
            </div>
        </div>

        <?php if ($similar): ?>
            <div class="section-title">
                <h2 class="h5"><i class="bi bi-diagram-3 me-2 text-primary"></i>Dans la même matière</h2>
            </div>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                <?php foreach ($similar as $doc): ?>
                    <div class="col">
                        <?php require __DIR__ . '/includes/document-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="pdf-icon"><i class="bi bi-file-earmark-pdf"></i></span>
                    <div class="overflow-hidden">
                        <div class="fw-semibold text-truncate" title="<?= e($doc['original_name']) ?>">
                            <?= e($doc['original_name']) ?>
                        </div>
                        <small class="text-muted"><?= e(format_size($doc['file_size'])) ?> · PDF</small>
                    </div>
                </div>

                <dl class="detail-list row mb-0">
                    <dt class="col-6">Matière</dt>
                    <dd class="col-6 text-end"><?= e($doc['subject_name']) ?></dd>

                    <dt class="col-6">Type</dt>
                    <dd class="col-6 text-end"><?= e($doc['category_name']) ?></dd>

                    <dt class="col-6">Niveau</dt>
                    <dd class="col-6 text-end"><?= e($doc['level_name']) ?></dd>

                    <dt class="col-6">Semestre</dt>
                    <dd class="col-6 text-end"><?= (int) $doc['semester'] ?></dd>

                    <dt class="col-6">Spécialité</dt>
                    <dd class="col-6 text-end"><?= e($doc['specialty_name'] ?? 'Commune') ?></dd>

                    <dt class="col-6">Publié le</dt>
                    <dd class="col-6 text-end"><?= e(fr_date($doc['created_at'])) ?></dd>

                    <dt class="col-6">Téléchargements</dt>
                    <dd class="col-6 text-end"><?= (int) $doc['downloads'] ?></dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.5px;">Partagé par</h2>
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar-circle"><?= e(mb_strtoupper(mb_substr($doc['first_name'], 0, 1))) ?></span>
                    <div>
                        <div class="fw-semibold"><?= e($doc['first_name'] . ' ' . $doc['last_name']) ?></div>
                        <small class="text-muted">Étudiant ISITCom</small>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($isOwner || $isAdmin): ?>
            <div class="card border-danger-subtle">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.5px;">Gestion</h2>
                    <p class="small text-muted">
                        <?= $isAdmin && !$isOwner ? 'Vous êtes administrateur : vous pouvez supprimer ce document.' : 'Vous êtes l\'auteur de ce document.' ?>
                    </p>
                    <form action="<?= url('document-delete.php') ?>" method="post"
                          data-confirm="Supprimer définitivement « <?= e($doc['title']) ?> » ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-trash me-1"></i>Supprimer ce document
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
