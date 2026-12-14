<?php
/**
 * En-tête commun : <head>, barre de navigation, messages flash.
 * Variables attendues (optionnelles) : $page_title, $active
 * Le fichier ferme <main> et le conteneur dans includes/footer.php.
 */

if (!defined('APP_ROOT')) {
    exit('Accès direct interdit.');
}

$page_title = $page_title ?? APP_NAME;
$active     = $active ?? '';
$me         = current_user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> · <?= e(APP_NAME) ?></title>
    <meta name="description" content="ISITShare — plateforme de partage de cours, TD, TP, résumés et examens pour les étudiants d'ISITCom.">
    <link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg isit-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand isit-brand d-flex align-items-center" href="<?= url('index.php') ?>">
            <img src="<?= url('assets/img/logo.svg') ?>" alt="Logo ISITShare" width="36" height="36" class="me-2">
            <span>ISIT<span class="brand-accent">Share</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="<?= url('index.php') ?>">
                        <i class="bi bi-house-door me-1"></i>Accueil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $active === 'library' ? 'active' : '' ?>" href="<?= url('library.php') ?>">
                        <i class="bi bi-collection me-1"></i>Bibliothèque
                    </a>
                </li>
                <?php if ($me): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $active === 'upload' ? 'active' : '' ?>" href="<?= url('upload.php') ?>">
                            <i class="bi bi-cloud-arrow-up me-1"></i>Ajouter
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $active === 'my-docs' ? 'active' : '' ?>" href="<?= url('my-documents.php') ?>">
                            <i class="bi bi-folder2-open me-1"></i>Mes documents
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (is_admin()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= $active === 'admin' ? 'active' : '' ?>" href="#" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-shield-lock me-1"></i>Administration
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= url('admin/index.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= url('admin/documents.php') ?>"><i class="bi bi-file-earmark-text me-2"></i>Documents</a></li>
                            <li><a class="dropdown-item" href="<?= url('admin/users.php') ?>"><i class="bi bi-people me-2"></i>Utilisateurs</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= url('admin/subjects.php') ?>"><i class="bi bi-book me-2"></i>Matières</a></li>
                            <li><a class="dropdown-item" href="<?= url('admin/categories.php') ?>"><i class="bi bi-tags me-2"></i>Catégories</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                <?php if (!$me): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Connexion</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-accent btn-sm px-3 py-2" href="<?= url('register.php') ?>">Créer un compte</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar-circle"><?= e(mb_strtoupper(mb_substr($me['first_name'], 0, 1))) ?></span>
                            <span class="d-none d-lg-inline"><?= e($me['first_name']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2">
                                <div class="fw-semibold"><?= e($me['first_name'] . ' ' . $me['last_name']) ?></div>
                                <div class="small text-muted"><?= e($me['email']) ?></div>
                                <span class="badge <?= is_admin() ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?> mt-1">
                                    <?= is_admin() ? 'Administrateur' : 'Étudiant' ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                            <li><a class="dropdown-item" href="<?= url('my-documents.php') ?>"><i class="bi bi-folder2-open me-2"></i>Mes documents</a></li>
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item" href="<?= url('admin/index.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?= url('logout.php') ?>" method="post" class="m-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Déconnexion
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="site-main">
    <div class="container py-4">
        <?php render_flashes(); ?>
