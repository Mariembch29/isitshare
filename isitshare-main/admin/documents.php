<?php
/**
 * ISITShare — Administration : gestion des documents (masquer / republier / supprimer)
 */
require_once __DIR__ . '/../includes/config.php';

require_admin();

$pdo = db();

/* --- Actions (POST uniquement) --- */
if (is_post()) {
    verify_csrf();

    $action = post('action');
    $docId  = post_int('id');
    $doc    = $docId > 0 ? find_document($docId) : null;

    if (!$doc) {
        flash('danger', 'Document introuvable.');
    } elseif ($action === 'toggle') {
        $newStatus = $doc['status'] === 'published' ? 'hidden' : 'published';
        $pdo->prepare('UPDATE documents SET status = ? WHERE id = ?')->execute([$newStatus, $docId]);
        flash('success', $newStatus === 'published'
            ? 'Le document est de nouveau visible dans la bibliothèque.'
            : 'Le document a été masqué : il n\'apparaît plus dans la bibliothèque.');
    } elseif ($action === 'delete') {
        delete_stored_file($doc['file_name']);
        $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([$docId]);
        flash('success', 'Le document « ' . $doc['title'] . ' » a été supprimé définitivement.');
    }

    $back = query_string();
    redirect(url('admin/documents.php' . ($back !== '' ? '?' . $back : '')));
}

/* --- Filtres --- */
$q        = get('q');
$status   = get('status');
$where    = ['1 = 1'];
$params   = [];

if ($q !== '') {
    $like                = '%' . like_escape($q) . '%';
    $where[]             = '(d.title LIKE :q_title OR u.last_name LIKE :q_last OR u.first_name LIKE :q_first)';
    $params[':q_title']  = $like;
    $params[':q_last']   = $like;
    $params[':q_first']  = $like;
}
if (in_array($status, ['published', 'hidden'], true)) {
    $where[]         = 'd.status = :status';
    $params[':status'] = $status;
}

$sql  = DOCUMENT_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY d.created_at DESC, d.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

$page_title  = 'Documents (administration)';
$active      = 'admin';
$adminActive = 'documents';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Documents</h1>
        <p class="text-muted mb-0 small"><?= count($documents) ?> document<?= count($documents) > 1 ? 's' : '' ?> affiché<?= count($documents) > 1 ? 's' : '' ?>.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= url('admin/document-form.php') ?>">
        <i class="bi bi-plus-lg me-1"></i>Ajouter un document
    </a>
</div>

<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<form class="filter-card mb-4" method="get" action="<?= url('admin/documents.php') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label" for="q">Recherche</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>"
                   placeholder="Titre du document ou nom de l'auteur…">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="status">Statut</label>
            <select class="form-select" id="status" name="status">
                <option value="">Tous</option>
                <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Publiés</option>
                <option value="hidden" <?= $status === 'hidden' ? 'selected' : '' ?>>Masqués</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Filtrer</button>
            <?php if ($q !== '' || $status !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= url('admin/documents.php') ?>">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (!$documents): ?>
    <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p class="mb-1 fw-semibold">Aucun document trouvé.</p>
        <p class="mb-0">Modifiez la recherche ou les filtres.</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Document</th>
                    <th class="d-none d-md-table-cell">Auteur</th>
                    <th class="d-none d-lg-table-cell">Matière</th>
                    <th class="d-none d-lg-table-cell">Type</th>
                    <th class="text-center">Téléch.</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td>
                            <a class="fw-semibold" href="<?= url('document.php?id=' . (int) $doc['id']) ?>">
                                <?= e(excerpt($doc['title'], 50)) ?>
                            </a>
                            <div class="small text-muted"><?= e($doc['level_code']) ?> · S<?= (int) $doc['semester'] ?> · <?= e(fr_date($doc['created_at'])) ?></div>
                        </td>
                        <td class="small d-none d-md-table-cell"><?= e($doc['first_name'] . ' ' . $doc['last_name']) ?></td>
                        <td class="small d-none d-lg-table-cell"><?= e($doc['subject_name']) ?></td>
                        <td class="d-none d-lg-table-cell">
                            <span class="badge cat-badge cat-<?= e($doc['category_slug']) ?>"><?= e($doc['category_name']) ?></span>
                        </td>
                        <td class="text-center"><?= (int) $doc['downloads'] ?></td>
                        <td>
                            <?php if ($doc['status'] === 'published'): ?>
                                <span class="badge bg-success-subtle text-success-emphasis">Publié</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Masqué</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                <a class="btn btn-sm btn-outline-primary" title="Voir"
                                   href="<?= url('document.php?id=' . (int) $doc['id']) ?>"><i class="bi bi-eye"></i></a>

                                <a class="btn btn-sm btn-outline-secondary" title="Modifier"
                                   href="<?= url('admin/document-form.php?id=' . (int) $doc['id']) ?>"><i class="bi bi-pencil"></i></a>

                                <form action="<?= url('admin/documents.php') ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning"
                                            title="<?= $doc['status'] === 'published' ? 'Masquer' : 'Republier' ?>">
                                        <i class="bi bi-<?= $doc['status'] === 'published' ? 'eye-slash' : 'eye' ?>"></i>
                                    </button>
                                </form>

                                <form action="<?= url('admin/documents.php') ?>" method="post" class="d-inline"
                                      data-confirm="Supprimer définitivement « <?= e($doc['title']) ?> » et son fichier ?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
