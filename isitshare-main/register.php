<?php
/**
 * ISITShare — Inscription d'un étudiant
 */
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect(url('library.php'));
}

$levels      = all_levels();
$specialties = all_specialties();
$errors      = [];

if (is_post()) {
    verify_csrf();

    $firstName    = post('first_name');
    $lastName     = post('last_name');
    $email        = mb_strtolower(post('email'));
    $password     = (string) ($_POST['password'] ?? '');
    $passwordConf = (string) ($_POST['password_confirm'] ?? '');
    $levelId      = post_int('level_id');
    $specialtyId  = post_int('specialty_id');

    if ($firstName === '' || $lastName === '') {
        $errors['name'] = 'Le prénom et le nom sont obligatoires.';
    } elseif (mb_strlen($firstName) > 60 || mb_strlen($lastName) > 60) {
        $errors['name'] = 'Le prénom et le nom ne doivent pas dépasser 60 caractères.';
    }

    if ($email === '') {
        $errors['email'] = "L'adresse e-mail est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors['email'] = "L'adresse e-mail n'est pas valide.";
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
        }
    }

    if (strlen($password) < 8) {
        $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $passwordConf) {
        $errors['password'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    $levelIds     = array_map(static fn($l) => (int) $l['id'], $levels);
    $specialtyIds = array_map(static fn($s) => (int) $s['id'], $specialties);

    if (!in_array($levelId, $levelIds, true)) {
        $errors['level_id'] = 'Veuillez choisir votre niveau d\'étude.';
    }
    if (!in_array($specialtyId, $specialtyIds, true)) {
        $errors['specialty_id'] = 'Veuillez choisir votre spécialité.';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (first_name, last_name, email, password_hash, role, level_id, specialty_id)
             VALUES (?, ?, ?, ?, "student", ?, ?)'
        );
        $stmt->execute([
            $firstName,
            $lastName,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $levelId,
            $specialtyId,
        ]);

        $userId = (int) db()->lastInsertId();

        login_user(['id' => $userId, 'role' => 'student']);
        flash('success', 'Bienvenue ' . $firstName . ' ! Votre compte est créé, vous pouvez maintenant partager vos cours.');
        redirect(url('library.php'));
    }
}

$page_title = 'Inscription';
$active     = '';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-head">
        <span class="badge rounded-pill px-3 py-2 mb-2">Nouveau compte étudiant</span>
        <h1 class="h4 mb-1">Créer mon compte ISITShare</h1>
        <p class="text-muted small mb-0">Rejoignez la bibliothèque partagée des étudiants d'ISITCom.</p>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <p class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Merci de corriger les erreurs suivantes :</p>
            <ul class="mb-0 small">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('register.php') ?>" novalidate>
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="first_name">Prénom</label>
                <input type="text" class="form-control" id="first_name" name="first_name"
                       value="<?= old('first_name') ?>" maxlength="60" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="last_name">Nom</label>
                <input type="text" class="form-control" id="last_name" name="last_name"
                       value="<?= old('last_name') ?>" maxlength="60" required>
            </div>

            <div class="col-12">
                <label class="form-label" for="email">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= old('email') ?>" maxlength="150" placeholder="prenom.nom@isitcom.tn" required>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                <div class="form-text">8 caractères minimum.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirm">Confirmer le mot de passe</label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="level_id">Niveau d'étude</label>
                <select class="form-select" id="level_id" name="level_id" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?= (int) $level['id'] ?>" <?= (string) post_int('level_id') === (string) $level['id'] ? 'selected' : '' ?>>
                            <?= e($level['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="specialty_id">Spécialité</label>
                <select class="form-select" id="specialty_id" name="specialty_id" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($specialties as $specialty): ?>
                        <option value="<?= (int) $specialty['id'] ?>" <?= (string) post_int('specialty_id') === (string) $specialty['id'] ? 'selected' : '' ?>>
                            <?= e($specialty['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 mt-4 py-2">
            <i class="bi bi-person-plus me-1"></i>Créer mon compte
        </button>

        <p class="text-center small text-muted mt-3 mb-0">
            Vous avez déjà un compte ?
            <a href="<?= url('login.php') ?>">Se connecter</a>
        </p>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
