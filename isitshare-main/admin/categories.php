<?php
/**
 * ISITShare — Administration : gestion des catégories (types de documents)
 */
require_once __DIR__ . '/../includes/config.php';

require_admin();

$pdo = db();

$form = ['id' => 0, 'name' => '', 'slug' => ''];

$editId = get_int('edit');
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if ($row) {
        $form = ['id' => (int) $row['id'], 'name' => $row['name'], 'slug' => $row['slug']];
    } else {
        flash('warning', 'Catégorie introuvable.');
        redirect(url('admin/categories.php'));
    }
}

if (is_post()) {
    verify_csrf();

    if (post('action') === 'delete') {
        $categoryId = post_int('id');
        try {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$categoryId]);
            flash('success', 'La catégorie a été supprimée.');
        } catch (PDOException $exception) {
            flash('danger', 'Suppression impossible : des documents sont encore rattachés à cette catégorie.');
        }
        redirect(url('admin/categories.php'));
    }

    $form = [
        'id'   => post_int('id'),
        'name' => post('name'),
        'slug' => post('slug'),
    ];

    $errors = [];

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 50) {
        $errors[] = 'Le nom de la catégorie doit contenir entre 2 et 50 caractères.';
    }

    if ($form['slug'] === '') {
        $form['slug'] = slugify($form['name']);
    }
    if (!preg_match('/^[a-z0-9-]{2,50}$/', $form['slug'])) {
        $errors[] = 'Le slug ne doit contenir que des lettres minuscules, des chiffres et des tirets (2 à 50 caractères).';
    }

    if (!$errors) {
        try {
            if ($form['id'] > 0) {
                $pdo->prepare('UPDATE categories SET name = ?, slug = ? WHERE id = ?')
                    ->execute([$form['name'], $form['slug'], $form['id']]);
                flash('success', 'La catégorie a été mise à jour.');
            } else {
                $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)')
                    ->execute([$form['name'], $form['slug']]);
                flash('success', 'La catégorie a été ajoutée.');
            }
            redirect(url('admin/categories.php'));
        } catch (PDOException $exception) {
            flash('danger', 'Ce nom ou ce slug est déjà utilisé par une autre catégorie.');
        }
    }

    foreach ($errors as $error) {
        flash('danger', $error);
    }
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM documents d WHERE d.category_id = c.id) AS documents_count
     FROM categories c
     ORDER BY c.id'
)->fetchAll();

$page_title  = 'Catégories';
$active      = 'admin';
$adminActive = 'categories';
require __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 mb-1"><i class="bi bi-tags me-2 text-primary"></i>Catégories de documents</h1>
    <p class="text-muted mb-0 small">
        Cours, résumés, TD, TP, examens, corrections… <?= count($categories) ?> catégorie<?= count($categories) > 1 ? 's' : '' ?> au total.
    </p>
</div>

<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3" style="letter-spacing:.5px;">
                    <?= $form['id'] > 0 ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?>
                </h2>
                <form method="post" action="<?= url('admin/categories.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label" for="name">Nom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="50"
                               value="<?= e($form['name']) ?>" placeholder="Ex : Fiches de révision" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="slug">Slug</label>
                        <input type="text" class="form-control" id="slug" name="slug" maxlength="50"
                               value="<?= e($form['slug']) ?>" placeholder="Laisser vide pour générer">
                        <div class="form-text">Identifiant technique (couleur du badge, filtres).</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1"></i><?= $form['id'] > 0 ? 'Enregistrer' : 'Ajouter' ?>
                        </button>
                        <?php if ($form['id'] > 0): ?>
                            <a class="btn btn-outline-secondary" href="<?= url('admin/categories.php') ?>">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Catégorie</th>
                        <th>Slug</th>
                        <th class="text-center">Documents</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <span class="badge cat-badge cat-<?= e($category['slug']) ?>"><?= e($category['name']) ?></span>
                            </td>
                            <td class="small text-muted"><?= e($category['slug']) ?></td>
                            <td class="text-center"><?= (int) $category['documents_count'] ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" title="Modifier"
                                       href="<?= url('admin/categories.php?edit=' . (int) $category['id']) ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="<?= url('admin/categories.php') ?>" method="post" class="d-inline"
                                          data-confirm="Supprimer la catégorie « <?= e($category['name']) ?> » ?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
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
        <p class="small text-muted mt-2 mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Une catégorie utilisée par des documents ne peut pas être supprimée.
        </p>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
