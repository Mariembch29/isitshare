<?php
/**
 * ISITShare — Connexion
 */
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect(url(is_admin() ? 'admin/index.php' : 'library.php'));
}

$errors = [];
$email  = '';

if (is_post()) {
    verify_csrf();

    $email    = mb_strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Veuillez renseigner votre e-mail et votre mot de passe.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'E-mail ou mot de passe incorrect.';
        } else {
            login_user($user);
            flash('success', 'Bonjour ' . $user['first_name'] . ', ravi de vous revoir !');
            redirect(url($user['role'] === 'admin' ? 'admin/index.php' : 'library.php'));
        }
    }
}

$page_title = 'Connexion';
$active     = '';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-head">
        <span class="badge rounded-pill px-3 py-2 mb-2">Espace membre</span>
        <h1 class="h4 mb-1">Connexion à ISITShare</h1>
        <p class="text-muted small mb-0">Retrouvez vos documents et partagez vos cours.</p>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <div><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('login.php') ?>">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input type="email" class="form-control" id="email" name="email"
                   value="<?= old('email', $email) ?>" maxlength="150" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">Mot de passe</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
        </button>

        <p class="text-center small text-muted mt-3 mb-0">
            Pas encore de compte ?
            <a href="<?= url('register.php') ?>">Créer un compte</a>
        </p>
    </form>

    <div class="alert alert-light border mt-4 mb-0 small">
        <p class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Comptes de démonstration</p>
        <p class="mb-0">
            Administrateur : <code>admin@isitshare.tn</code> / <code>admin123</code><br>
            Étudiant : <code>aziz.arfaoui@isitcom.tn</code> / <code>etudiant123</code>
        </p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
