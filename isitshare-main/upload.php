<?php
/**
 * ISITShare — Ajouter un document (étudiant connecté)
 */
require_once __DIR__ . '/includes/config.php';

require_login();

$me          = current_user();
$subjects    = all_subjects();
$levels      = all_levels();
$categories  = all_categories();
$errors      = [];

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

    $levelIds = array_map(static fn($l) => (int) $l['id'], $levels);
    if (!in_array($levelId, $levelIds, true)) {
        $errors['level_id'] = 'Veuillez choisir un niveau valide.';
    }

    if (!in_array($semester, [1, 2], true)) {
        $errors['semester'] = 'Veuillez choisir un semestre valide.';
    }

    $categoryIds = array_map(static fn($c) => (int) $c['id'], $categories);
    if (!in_array($categoryId, $categoryIds, true)) {
        $errors['category_id'] = 'Veuillez choisir un type de document valide.';
    }

    $fileData = null;
    if (!isset($_FILES['file'])) {
        $errors['file'] = 'Veuillez joindre un fichier PDF.';
    } else {
        try {
            $fileData = store_pdf_upload($_FILES['file']);
        } catch (RuntimeException $exception) {
            $errors['file'] = $exception->getMessage();
        }
    }

    // Si d'autres champs sont invalides, on ne conserve pas le fichier déjà copié
    // (évite les fichiers orphelins sur le serveur).
    if ($errors && $fileData) {
        delete_stored_file($fileData['file_name']);
        $fileData = null;
    }

    if (!$errors && $fileData) {
        $stmt = db()->prepare(
            'INSERT INTO documents
                (user_id, subject_id, level_id, specialty_id, category_id, title, description, semester,
                 file_name, original_name, file_size, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "published")'
        );
        $stmt->execute([
            (int) $me['id'],
            $subjectId,
            $levelId,
            $subject['specialty_id'] !== null ? (int) $subject['specialty_id'] : null,
            $categoryId,
            $title,
            $description !== '' ? $description : null,
            $semester,
            $fileData['file_name'],
            $fileData['original_name'],
            $fileData['file_size'],
        ]);

        $newId = (int) db()->lastInsertId();
        flash('success', 'Votre document a été publié avec succès. Merci pour le partage !');
        redirect(url('document.php?id=' . $newId));
    }
}

$page_title = 'Ajouter un document';
$active     = 'upload';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1"><i class="bi bi-cloud-arrow-up me-2 text-primary"></i>Ajouter un document</h1>
                <p class="text-muted mb-0 small">Partagez un cours, un TD, un TP, un résumé, un examen ou une correction.</p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= url('my-documents.php') ?>">
                <i class="bi bi-folder2-open me-1"></i>Mes documents
            </a>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <p class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Le document n'a pas été publié :</p>
                <ul class="mb-0 small">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-4">
                <form method="post" action="<?= url('upload.php') ?>" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="title">Titre du document <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="180"
                               value="<?= old('title') ?>" placeholder="Ex : Cours complet HTML5 & CSS3" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" maxlength="1000"
                                  data-counter="descCounter"
                                  placeholder="Contenu du document, chapitres couverts, conseils d'utilisation…"><?= old('description') ?></textarea>
                        <div class="form-text d-flex justify-content-between">
                            <span>Facultatif, 1000 caractères maximum.</span>
                            <span id="descCounter">0 / 1000 caractères</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="subject_id">Matière <span class="text-danger">*</span></label>
                            <select class="form-select" id="subject_id" name="subject_id" required>
                                <option value="">— Choisir une matière —</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= (int) $subject['id'] ?>" <?= (string) post_int('subject_id') === (string) $subject['id'] ? 'selected' : '' ?>>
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
                                    <option value="<?= (int) $level['id'] ?>" <?= (string) post_int('level_id') === (string) $level['id'] ? 'selected' : '' ?>>
                                        <?= e($level['code']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="semester">Semestre <span class="text-danger">*</span></label>
                            <select class="form-select" id="semester" name="semester" required>
                                <option value="">—</option>
                                <option value="1" <?= post_int('semester') === 1 ? 'selected' : '' ?>>Semestre 1</option>
                                <option value="2" <?= post_int('semester') === 2 ? 'selected' : '' ?>>Semestre 2</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Type de document <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">— Choisir —</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= (string) post_int('category_id') === (string) $category['id'] ? 'selected' : '' ?>>
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="file">Fichier PDF <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="file" name="file" accept="application/pdf,.pdf"
                                   data-max-size="1" data-file-info="fileInfo" required>
                            <div class="form-text" id="fileInfo">Format PDF uniquement, 10 Mo maximum.</div>
                        </div>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0 small">
                        <i class="bi bi-shield-check me-1 text-primary"></i>
                        Le fichier est enregistré sous un nom aléatoire et n'est accessible qu'à travers
                        la page de téléchargement. En publiant, vous confirmez que vous avez le droit de partager ce document.
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i>Publier le document
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= url('library.php') ?>">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
