<?php
/**
 * Carte de document réutilisable (accueil, bibliothèque, profil, mes documents).
 * Variable attendue : $doc (tableau issu de DOCUMENT_SELECT).
 */

if (!defined('APP_ROOT')) {
    exit('Accès direct interdit.');
}

$doc = $doc ?? [];
$isHidden = ($doc['status'] ?? 'published') === 'hidden';
?>
<article class="card doc-card h-100">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
            <span class="badge cat-badge cat-<?= e($doc['category_slug'] ?? 'cours') ?>">
                <?= e($doc['category_name'] ?? 'Document') ?>
            </span>
            <?php if ($isHidden): ?>
                <span class="badge bg-secondary">Masqué</span>
            <?php endif; ?>
        </div>

        <h3 class="doc-title">
            <a href="<?= url('document.php?id=' . (int) $doc['id']) ?>"><?= e($doc['title']) ?></a>
        </h3>

        <p class="doc-desc"><?= e(excerpt($doc['description'] ?? '', 105)) ?></p>

        <ul class="doc-meta list-unstyled mb-3">
            <li><i class="bi bi-journal-bookmark"></i><?= e($doc['subject_name'] ?? 'Matière') ?></li>
            <li><i class="bi bi-mortarboard"></i><?= e($doc['level_code'] ?? '') ?> · Semestre <?= (int) ($doc['semester'] ?? 1) ?></li>
            <li><i class="bi bi-person"></i><?= e(($doc['first_name'] ?? '') . ' ' . ($doc['last_name'] ?? '')) ?></li>
        </ul>

        <div class="doc-footer mt-auto">
            <small class="text-muted">
                <?= e(fr_date($doc['created_at'] ?? null)) ?>
                <span class="mx-1">·</span>
                <i class="bi bi-download"></i> <?= (int) ($doc['downloads'] ?? 0) ?>
            </small>
            <a class="btn btn-sm btn-primary" href="<?= url('download.php?id=' . (int) $doc['id']) ?>">
                <i class="bi bi-download me-1"></i>PDF
            </a>
        </div>
    </div>
</article>
