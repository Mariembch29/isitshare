<?php
/**
 * ISITShare — Bibliothèque : liste des documents + recherche + filtres + pagination
 */
require_once __DIR__ . '/includes/config.php';

$pdo = db();

$q           = get('q');
$level       = get_int('level');
$semester    = get_int('semester');
$subjectId   = get_int('subject');
$categoryId  = get_int('category');
$specialtyId = get_int('specialty');

$where  = ["d.status = 'published'"];
$params = [];

if ($q !== '') {
    // Attention : avec PDO en mode natif, un paramètre nommé ne peut pas être
    // réutilisé plusieurs fois dans la même requête -> un paramètre par colonne.
    $where[]              = '(d.title LIKE :q_title OR s.name LIKE :q_subject OR d.description LIKE :q_desc)';
    $like                 = '%' . like_escape($q) . '%';
    $params[':q_title']   = $like;
    $params[':q_subject'] = $like;
    $params[':q_desc']    = $like;
}
if ($level > 0) {
    $where[]          = 'd.level_id = :level';
    $params[':level'] = $level;
}
if ($semester > 0) {
    $where[]             = 'd.semester = :semester';
    $params[':semester'] = $semester;
}
if ($subjectId > 0) {
    $where[]            = 'd.subject_id = :subject';
    $params[':subject'] = $subjectId;
}
if ($categoryId > 0) {
    $where[]             = 'd.category_id = :category';
    $params[':category'] = $categoryId;
}
if ($specialtyId > 0) {
    $where[]              = 'd.specialty_id = :specialty';
    $params[':specialty'] = $specialtyId;
}

$whereSql = implode(' AND ', $where);

/* Nombre total de résultats */
$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM documents d JOIN subjects s ON s.id = d.subject_id WHERE ' . $whereSql
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$pages = max(1, (int) ceil($total / DOCS_PER_PAGE));
$page  = min(max(1, get_int('page', 1)), $pages);
$offset = ($page - 1) * DOCS_PER_PAGE;

/* Page courante */
$sql  = DOCUMENT_SELECT . ' WHERE ' . $whereSql . ' ORDER BY d.created_at DESC, d.id DESC LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', DOCS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$documents = $stmt->fetchAll();

$hasFilters = $q !== '' || $level > 0 || $semester > 0 || $subjectId > 0 || $categoryId > 0 || $specialtyId > 0;

$page_title = 'Bibliothèque';
$active     = 'library';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-collection me-2 text-primary"></i>Bibliothèque</h1>
        <p class="text-muted mb-0 small">
            <?= number_format($total, 0, ',', ' ') ?> document<?= $total > 1 ? 's' : '' ?>
            <?= $hasFilters ? 'correspondant à votre recherche' : 'disponible' . ($total > 1 ? 's' : '') ?>
        </p>
    </div>
    <?php if (is_logged_in()): ?>
        <a class="btn btn-primary" href="<?= url('upload.php') ?>">
            <i class="bi bi-cloud-arrow-up me-1"></i>Ajouter un document
        </a>
    <?php endif; ?>
</div>

<form class="filter-card mb-4" method="get" action="<?= url('library.php') ?>" data-autosubmit>
    <div class="row g-2 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="q">Recherche</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control search-input" id="q" name="q"
                       value="<?= e($q) ?>" placeholder="Titre, matière ou mot-clé…">
            </div>
        </div>

        <div class="col-6 col-lg-2">
            <label class="form-label" for="level">Niveau</label>
            <select class="form-select" id="level" name="level">
                <option value="">Tous</option>
                <?php foreach (all_levels() as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $level === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e($item['code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-lg-2">
            <label class="form-label" for="semester">Semestre</label>
            <select class="form-select" id="semester" name="semester">
                <option value="">Tous</option>
                <option value="1" <?= $semester === 1 ? 'selected' : '' ?>>Semestre 1</option>
                <option value="2" <?= $semester === 2 ? 'selected' : '' ?>>Semestre 2</option>
            </select>
        </div>

        <div class="col-6 col-lg-2">
            <label class="form-label" for="category">Type</label>
            <select class="form-select" id="category" name="category">
                <option value="">Tous</option>
                <?php foreach (all_categories() as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $categoryId === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e($item['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-lg-2">
            <label class="form-label" for="subject">Matière</label>
            <select class="form-select" id="subject" name="subject">
                <option value="">Toutes</option>
                <?php foreach (all_subjects() as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $subjectId === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e($item['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-lg-3">
            <label class="form-label" for="specialty">Spécialité</label>
            <select class="form-select" id="specialty" name="specialty">
                <option value="">Toutes</option>
                <?php foreach (all_specialties() as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $specialtyId === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e($item['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12 col-lg-9 d-flex flex-wrap gap-2 justify-content-lg-end">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i>Filtrer
            </button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-outline-secondary" href="<?= url('library.php') ?>">
                    <i class="bi bi-x-circle me-1"></i>Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (!$documents): ?>
    <div class="empty-state">
        <i class="bi bi-search"></i>
        <p class="mb-1 fw-semibold">Aucun document trouvé.</p>
        <p class="mb-3">Essayez un autre mot-clé ou retirez quelques filtres.</p>
        <?php if ($hasFilters): ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= url('library.php') ?>">Voir tous les documents</a>
        <?php elseif (is_logged_in()): ?>
            <a class="btn btn-primary btn-sm" href="<?= url('upload.php') ?>">Ajouter le premier document</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($documents as $doc): ?>
            <div class="col">
                <?php require __DIR__ . '/includes/document-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="mt-4" aria-label="Pagination de la bibliothèque">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= url('library.php?' . query_string(['page' => max(1, $page - 1)])) ?>" aria-label="Précédent">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= url('library.php?' . query_string(['page' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= url('library.php?' . query_string(['page' => min($pages, $page + 1)])) ?>" aria-label="Suivant">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
