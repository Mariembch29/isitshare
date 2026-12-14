<?php
/**
 * ISITShare — Mes documents (auteur connecté)
 */
require_once __DIR__ . '/includes/config.php';

require_login();

$me  = current_user();
$stmt = db()->prepare(DOCUMENT_SELECT . ' WHERE d.user_id = ? ORDER BY d.created_at DESC, d.id DESC');
$stmt->execute([(int) $me['id']]);
$documents = $stmt->fetchAll();

$totalDownloads = array_sum(array_map(static fn($d) => (int) $d['downloads'], $documents));

$page_title = 'Mes documents';
$active     = 'my-docs';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-folder2-open me-2 text-primary"></i>Mes documents</h1>
        <p class="text-muted mb-0 small">
            <?= count($documents) ?> document<?= count($documents) > 1 ? 's' : '' ?> partagé<?= count($documents) > 1 ? 's' : '' ?>
            · <?= (int) $totalDownloads ?> téléchargement<?= $totalDownloads > 1 ? 's' : '' ?> au total
        </p>
    </div>
    <a class="btn btn-primary" href="<?= url('upload.php') ?>">
        <i class="bi bi-cloud-arrow-up me-1"></i>Ajouter un document
    </a>
</div>

<?php if (!$documents): ?>
    <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p class="mb-1 fw-semibold">Aucun document partagé pour l'instant.</p>
        <p class="mb-3">Ajoutez un cours, un TD ou un examen : vos camarades en profiteront.</p>
        <a class="btn btn-primary btn-sm" href="<?= url('upload.php') ?>">Partager mon premier document</a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Matière</th>
                    <th class="d-none d-md-table-cell">Niveau</th>
                    <th class="d-none d-lg-table-cell">Type</th>
                    <th class="d-none d-lg-table-cell">Ajouté le</th>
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
                                <?= e(excerpt($doc['title'], 55)) ?>
                            </a>
                            <div class="small text-muted d-md-none"><?= e($doc['subject_name']) ?> · <?= e($doc['level_code']) ?></div>
                        </td>
                        <td class="small"><?= e($doc['subject_name']) ?></td>
                        <td class="small d-none d-md-table-cell"><?= e($doc['level_code']) ?> · S<?= (int) $doc['semester'] ?></td>
                        <td class="d-none d-lg-table-cell">
                            <span class="badge cat-badge cat-<?= e($doc['category_slug']) ?>"><?= e($doc['category_name']) ?></span>
                        </td>
                        <td class="small d-none d-lg-table-cell"><?= e(fr_date($doc['created_at'])) ?></td>
                        <td class="text-center"><?= (int) $doc['downloads'] ?></td>
                        <td>
                            <?php if ($doc['status'] === 'published'): ?>
                                <span class="badge bg-success-subtle text-success-emphasis">Publié</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Masqué</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="<?= url('document.php?id=' . (int) $doc['id']) ?>"
                                   title="Voir la fiche"><i class="bi bi-eye"></i></a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= url('download.php?id=' . (int) $doc['id']) ?>"
                                   title="Télécharger"><i class="bi bi-download"></i></a>
                                <form action="<?= url('document-delete.php') ?>" method="post" class="d-inline"
                                      data-confirm="Supprimer définitivement « <?= e($doc['title']) ?> » ?">
                                    <?= csrf_field() ?>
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

<?php require __DIR__ . '/includes/footer.php'; ?>
