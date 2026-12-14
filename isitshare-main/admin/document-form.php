<?php
/**
 * ISITShare — Administration : ajouter ou modifier un document
 * ?id=0 (absent) => création ; ?id=N => modification
 */
require_once __DIR__ . '/../includes/config.php';

require_admin();

$pdo = db();

$id      = get_int('id');
$editing = $id > 0;
$doc     = $editing ? find_document($id) : null;

if ($editing && !$doc) {
    flash('danger', 'Document introuvable.');
    redirect(url('admin/documents.php'));
}

$me         = current_user();
$subjects   = all_subjects();
$levels     = all_levels();
$categories = all_categories();
$errors     = [];

if (is_post() && empty($_POST)) {
    $errors[] = 'Le formulaire est trop volumineux : la limite du serveur est dépassée (fichier de 10 Mo maximum).';
}

if (is_post() && $_POST) {
    verify_csrf();

    $title       = post('title');
    $description = post('description');
    $subjectId   = post_int('subject_id');
    $levelId     = post_int('level_id');
    $semester    = post_int('semester');
    $categoryId  = post_int('category_id');

    if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
        $errors['title'] = 'Le titre doit contenir entre 3 et 180 caractères.';
    }
    if (mb_strlen($description) > 1000) {
        $errors['description'] = 'La description ne doit pas dépasser 1000 caractères.';
    }

    $subject = find_subject($subjectId);
    if (!$subject) {
        $errors['subject_id'] = 'Veuillez choisir une matière valide.';
    }

    if (!in_array($levelId, array_map(static fn($l) => (int) $l['id'], $levels), true)) {
        $errors['level_id'] = 'Veuillez choisir un niveau valide.';
    }
    if (!in_array($semester, [1, 2], true)) {
        $errors['semester'] = 'Veuillez choisir un semestre valide.';
    }
    if (!in_array($categoryId, array_map(static fn($c) => (int) $c['id'], $categories), true)) {
        $errors['category_id'] = 'Veuillez choisir un type de document valide.';
    }

    $fileData    = null;
    $fileError   = (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
    $hasNewFile  = isset($_FILES['file']) && $fileError !== UPLOAD_ERR_NO_FILE;

    if (!$editing && !$hasNewFile) {
        $errors['file'] = 'Veuillez joindre un fichier PDF.';
    }

    if ($hasNewFile) {
        try {
            $fileData = store_pdf_upload($_FILES['file']);
        } catch (RuntimeException $exception) {
            $errors['file'] = $exception->getMessage();
        }
    }

    // Formulaire invalide : on supprime le fichier déjà copié (pas de fichier orphelin).
    if ($errors && $fileData) {
        delete_stored_file($fileData['file_name']);
        $fileData = null;
    }

    if (!$errors) {
        $specialtyId = $subject['specialty_id'] !== null ? (int) $subject['specialty_id'] : null;

        if ($editing) {
            if ($fileData) {
                delete_stored_file($doc['file_name']);
                $stmt = $pdo->prepare(
                    'UPDATE documents
                     SET subject_id = ?, level_id = ?, specialty_id = ?, category_id = ?, title = ?,
                         description = ?, semester = ?, file_name = ?, original_name = ?, file_size = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $subjectId, $levelId, $specialtyId, $categoryId, $title,
                    $description !== '' ? $description : null, $semester,
                    $fileData['file_name'], $fileData['original_name'], $fileData['file_size'],
                    $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE documents
                     SET subject_id = ?, level_id = ?, specialty_id = ?, category_id = ?, title = ?,
                         description = ?, semester = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $subjectId, $levelId, $specialtyId, $categoryId, $title,
                    $description !== '' ? $description : null, $semester,
                    $id,
                ]);
            }

            flash('success', 'Le document a été mis à jour.');
            redirect(url('admin/documents.php'));
        }

        $stmt = $pdo->prepare(
            'INSERT INTO documents
                (user_id, subject_id, level_id, specialty_id, category_id, title, description, semester,
                 file_name, original_name, file_size, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "published")'
        );
        $stmt->execute([
            (int) $me['id'], $subjectId, $levelId, $specialtyId, $categoryId, $title,
            $description !== '' ? $description : null, $semester,
            $fileData['file_name'], $fileData['original_name'], $fileData['file_size'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        flash('success', 'Le document a été ajouté et publié.');
        redirect(url('document.php?id=' . $newId));
    }
}

/* Valeurs affichées dans le formulaire */
$values = [
    'title'       => $editing ? $doc['title'] : '',
    'description' => $editing ? (string) $doc['description'] : '',
    'subject_id'  => $editing ? (string) $doc['subject_id'] : '',
    'level_id'    => $editing ? (string) $doc['level_id'] : '',
    'semester'    => $editing ? (string) $doc['semester'] : '',
    'category_id' => $editing ? (string) $doc['category_id'] : '',
];

if (is_post()) {
    $values = [
        'title'       => post('title'),
        'description' => post('description'),
        'subject_id'  => (string) post_int('subject_id'),
        'level_id'    => (string) post_int('level_id'),
        'semester'    => (string) post_int('semester'),
        'category_id' => (string) post_int('category_id'),
    ];
}

$page_title  = $editing ? 'Modifier un document' : 'Ajouter un document';
$active      = 'admin';
$adminActive = 'documents';
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="mb-4">
            <h1 class="h3 mb-1">
                <i class="bi bi-<?= $editing ? 'pencil-square' : 'plus-circle' ?> me-2 text-primary"></i>
                <?= $editing ? 'Modifier le document' : 'Ajouter un document' ?>
            </h1>
            <p class="text-muted mb-0 small">
                <?= $editing ? 'Vous pouvez remplacer le fichier PDF en en choisissant un nouveau.' : 'Le document sera publié immédiatement.' ?>
            </p>
        </div>

        <?php require __DIR__ . '/../includes/admin-nav.php'; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <p class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Enregistrement impossible :</p>
                <ul class="mb-0 small">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-4">
                <form method="post"
                      action="<?= url('admin/document-form.php' . ($editing ? '?id=' . $id : '')) ?>"
                      enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="title">Titre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="180"
                               value="<?= e($values['title']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" maxlength="1000"
                                  data-counter="descCounter"><?= e($values['description']) ?></textarea>
                        <div class="form-text d-flex justify-content-between">
                            <span>Facultatif, 1000 caractères maximum.</span>
                            <span id="descCounter">0 / 1000 caractères</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="subject_id">Matière <span class="text-danger">*</span></label>
                            <select class="form-select" id="subject_id" name="subject_id" required>
                                <option value="">— Choisir —</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= (int) $subject['id'] ?>" <?= $values['subject_id'] === (string) $subject['id'] ? 'selected' : '' ?>>
                                        <?= e($subject['name']) ?><?= $subject['specialty_code'] ? ' (' . e($subject['specialty_code']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="level_id">Niveau <span class="text-danger">*</span></label>
                            <select class="form-select" id="level_id" name="level_id" required>
                                <option value="">—</option>
                                <?php foreach ($levels as $level): ?>
                                    <option value="<?= (int) $level['id'] ?>" <?= $values['level_id'] === (string) $level['id'] ? 'selected' : '' ?>>
                                        <?= e($level['code']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="semester">Semestre <span class="text-danger">*</span></label>
                            <select class="form-select" id="semester" name="semester" required>
                                <option value="">—</option>
                                <option value="1" <?= $values['semester'] === '1' ? 'selected' : '' ?>>Semestre 1</option>
                                <option value="2" <?= $values['semester'] === '2' ? 'selected' : '' ?>>Semestre 2</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Type de document <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">— Choisir —</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= $values['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="file">
                                Fichier PDF <?= $editing ? '' : '<span class="text-danger">*</span>' ?>
                            </label>
                            <input type="file" class="form-control" id="file" name="file" accept="application/pdf,.pdf"
                                   data-max-size="1" data-file-info="fileInfo" <?= $editing ? '' : 'required' ?>>
                            <div class="form-text" id="fileInfo">
                                <?php if ($editing): ?>
                                    Fichier actuel : <?= e($doc['original_name']) ?> (<?= e(format_size($doc['file_size'])) ?>).
                                    Laissez vide pour le conserver.
                                <?php else: ?>
                                    Format PDF uniquement, 10 Mo maximum.
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2 me-1"></i><?= $editing ? 'Enregistrer les modifications' : 'Ajouter le document' ?>
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= url('admin/documents.php') ?>">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
