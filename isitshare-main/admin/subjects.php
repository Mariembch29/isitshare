<?php
/**
 * ISITShare — Administration : gestion des matières (ajouter / modifier / supprimer)
 */
require_once __DIR__ . '/../includes/config.php';

require_admin();

$pdo = db();

$form = ['id' => 0, 'name' => '', 'code' => '', 'specialty_id' => 0];

/* Pré-remplissage du formulaire en modification */
$editId = get_int('edit');
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM subjects WHERE id = ?');
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if ($row) {
        $form = [
            'id'           => (int) $row['id'],
            'name'         => $row['name'],
            'code'         => (string) $row['code'],
            'specialty_id' => (int) ($row['specialty_id'] ?? 0),
        ];
    } else {
        flash('warning', 'Matière introuvable.');
        redirect(url('admin/subjects.php'));
    }
}

if (is_post()) {
    verify_csrf();

    if (post('action') === 'delete') {
        $subjectId = post_int('id');
        try {
            $pdo->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
            flash('success', 'La matière a été supprimée.');
        } catch (PDOException $exception) {
            flash('danger', 'Suppression impossible : des documents sont encore rattachés à cette matière.');
        }
        redirect(url('admin/subjects.php'));
    }

    $form = [
        'id'           => post_int('id'),
        'name'         => post('name'),
        'code'         => post('code'),
        'specialty_id' => post_int('specialty_id'),
    ];

    $errors = [];

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
        $errors[] = 'Le nom de la matière doit contenir entre 2 et 120 caractères.';
    }
    if (mb_strlen($form['code']) > 20) {
        $errors[] = 'Le code ne doit pas dépasser 20 caractères.';
    }

    $specialtyIds = array_map(static fn($s) => (int) $s['id'], all_specialties());
    if ($form['specialty_id'] > 0 && !in_array($form['specialty_id'], $specialtyIds, true)) {
        $errors[] = 'La spécialité sélectionnée est invalide.';
    }

    if (!$errors) {
        $specialtyId = $form['specialty_id'] > 0 ? $form['specialty_id'] : null;
        $code        = $form['code'] !== '' ? $form['code'] : null;

        if ($form['id'] > 0) {
            $pdo->prepare('UPDATE subjects SET name = ?, code = ?, specialty_id = ? WHERE id = ?')
                ->execute([$form['name'], $code, $specialtyId, $form['id']]);
            flash('success', 'La matière a été mise à jour.');
        } else {
            $pdo->prepare('INSERT INTO subjects (name, code, specialty_id) VALUES (?, ?, ?)')
                ->execute([$form['name'], $code, $specialtyId]);
            flash('success', 'La matière a été ajoutée.');
        }

        redirect(url('admin/subjects.php'));
    }

    foreach ($errors as $error) {
        flash('danger', $error);
    }
}

$subjects = $pdo->query(
    'SELECT s.*, sp.code AS specialty_code, sp.name AS specialty_name,
            (SELECT COUNT(*) FROM documents d WHERE d.subject_id = s.id) AS documents_count
     FROM subjects s
     LEFT JOIN specialties sp ON sp.id = s.specialty_id
     ORDER BY s.name'
)->fetchAll();

$page_title  = 'Matières';
$active      = 'admin';
$adminActive = 'subjects';
require __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 mb-1"><i class="bi bi-book me-2 text-primary"></i>Matières</h1>
    <p class="text-muted mb-0 small"><?= count($subjects) ?> matière<?= count($subjects) > 1 ? 's' : '' ?> enregistrée<?= count($subjects) > 1 ? 's' : '' ?>.</p>
</div>

<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 text-uppercase text-muted mb-3" style="letter-spacing:.5px;">
                    <?= $form['id'] > 0 ? 'Modifier la matière' : 'Ajouter une matière' ?>
                </h2>
                <form method="post" action="<?= url('admin/subjects.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label" for="name">Nom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="120"
                               value="<?= e($form['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="code">Code</label>
                        <input type="text" class="form-control" id="code" name="code" maxlength="20"
                               value="<?= e($form['code']) ?>" placeholder="Ex : BDD">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="specialty_id">Spécialité</label>
                        <select class="form-select" id="specialty_id" name="specialty_id">
                            <option value="0">Matière commune</option>
                            <?php foreach (all_specialties() as $specialty): ?>
                                <option value="<?= (int) $specialty['id'] ?>" <?= $form['specialty_id'] === (int) $specialty['id'] ? 'selected' : '' ?>>
                                    <?= e($specialty['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1"></i><?= $form['id'] > 0 ? 'Enregistrer' : 'Ajouter' ?>
                        </button>
                        <?php if ($form['id'] > 0): ?>
                            <a class="btn btn-outline-secondary" href="<?= url('admin/subjects.php') ?>">Annuler</a>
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
                        <th>Matière</th>
                        <th class="d-none d-md-table-cell">Code</th>
                        <th class="d-none d-md-table-cell">Spécialité</th>
                        <th class="text-center">Documents</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($subject['name']) ?></td>
                            <td class="small d-none d-md-table-cell"><?= e($subject['code'] ?? '—') ?></td>
                            <td class="small d-none d-md-table-cell">
                                <?= e($subject['specialty_code'] ?? 'Commune') ?>
                            </td>
                            <td class="text-center"><?= (int) $subject['documents_count'] ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" title="Modifier"
                                       href="<?= url('admin/subjects.php?edit=' . (int) $subject['id']) ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="<?= url('admin/subjects.php') ?>" method="post" class="d-inline"
                                          data-confirm="Supprimer la matière « <?= e($subject['name']) ?> » ?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $subject['id'] ?>">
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
            Une matière utilisée par des documents ne peut pas être supprimée : modifiez d'abord ces documents.
        </p>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
