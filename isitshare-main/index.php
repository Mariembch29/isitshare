<?php
/**
 * ISITShare — Page d'accueil
 */
require_once __DIR__ . '/includes/config.php';

$pdo = db();

$stats = [
    'documents'   => (int) $pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'published'")->fetchColumn(),
    'students'    => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'subjects'    => (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'downloads'   => (int) $pdo->query('SELECT COALESCE(SUM(downloads), 0) FROM documents')->fetchColumn(),
];

$latest = $pdo->query(
    DOCUMENT_SELECT . " WHERE d.status = 'published' ORDER BY d.created_at DESC, d.id DESC LIMIT 6"
)->fetchAll();

$categories = $pdo->query(
    "SELECT c.*, COUNT(d.id) AS total
     FROM categories c
     LEFT JOIN documents d ON d.category_id = c.id AND d.status = 'published'
     GROUP BY c.id
     ORDER BY c.id"
)->fetchAll();

$page_title = 'Accueil';
$active     = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <div class="hero-logo">
                <img src="<?= url('assets/img/logo.svg') ?>" alt="Logo ISITShare" width="62" height="62">
            </div>
            <h1>Le partage de cours,<br>enfin organisé.</h1>
            <p class="mt-3 mb-4">
                ISITShare centralise les cours, résumés, TD, TP, examens et corrections des étudiants
                d'ISITCom. Un seul espace, une recherche simple, des documents classés par niveau,
                spécialité, semestre et matière.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-accent btn-lg px-4" href="<?= url('library.php') ?>">
                    <i class="bi bi-collection me-2"></i>Accéder à la bibliothèque
                </a>
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-outline-light btn-lg px-4" href="<?= url('upload.php') ?>">
                        <i class="bi bi-cloud-arrow-up me-2"></i>Partager un document
                    </a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-lg px-4" href="<?= url('register.php') ?>">
                        <i class="bi bi-person-plus me-2"></i>Créer un compte
                    </a>
                <?php endif; ?>
            </div>
            <div class="hero-chips d-flex flex-wrap gap-2 mt-4">
                <span><i class="bi bi-journal-text"></i>Cours</span>
                <span><i class="bi bi-file-earmark-text"></i>TD &amp; TP</span>
                <span><i class="bi bi-clipboard-check"></i>Examens</span>
                <span><i class="bi bi-check2-square"></i>Corrections</span>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="p-4 rounded-4" style="background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.18);">
                <h2 class="h6 text-white text-uppercase mb-3" style="letter-spacing:.6px;">Pourquoi ISITShare ?</h2>
                <ul class="list-unstyled mb-0 text-white-50 small d-grid gap-2">
                    <li><i class="bi bi-check-circle-fill me-2" style="color:#7EC8FF"></i>Fini les fichiers perdus dans les groupes</li>
                    <li><i class="bi bi-check-circle-fill me-2" style="color:#7EC8FF"></i>Des filtres par niveau, semestre, matière et type</li>
                    <li><i class="bi bi-check-circle-fill me-2" style="color:#7EC8FF"></i>Chaque document a un auteur identifié</li>
                    <li><i class="bi bi-check-circle-fill me-2" style="color:#7EC8FF"></i>Contenus modérés par un administrateur</li>
                    <li><i class="bi bi-check-circle-fill me-2" style="color:#7EC8FF"></i>Application utilisable sur téléphone</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                <div class="stat-value"><?= number_format($stats['documents'], 0, ',', ' ') ?></div>
                <div class="stat-label">Documents partagés</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-people"></i></div>
                <div class="stat-value"><?= number_format($stats['students'], 0, ',', ' ') ?></div>
                <div class="stat-label">Étudiants inscrits</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-journal-bookmark"></i></div>
                <div class="stat-value"><?= number_format($stats['subjects'], 0, ',', ' ') ?></div>
                <div class="stat-label">Matières couvertes</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-download"></i></div>
                <div class="stat-value"><?= number_format($stats['downloads'], 0, ',', ' ') ?></div>
                <div class="stat-label">Téléchargements</div>
            </div>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="section-title">
        <h2><i class="bi bi-clock-history me-2 text-primary"></i>Derniers documents ajoutés</h2>
        <a href="<?= url('library.php') ?>" class="btn btn-sm btn-outline-primary">
            Voir toute la bibliothèque <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <?php if (!$latest): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p class="mb-1 fw-semibold">Aucun document pour le moment.</p>
            <p class="mb-0">Soyez le premier à partager un cours avec vos camarades.</p>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($latest as $doc): ?>
                <div class="col">
                    <?php require __DIR__ . '/includes/document-card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="mb-5">
    <div class="section-title">
        <h2><i class="bi bi-tags me-2 text-primary"></i>Parcourir par type de document</h2>
    </div>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
        <?php foreach ($categories as $category): ?>
            <div class="col">
                <a class="cat-tile" href="<?= url('library.php?category=' . (int) $category['id']) ?>">
                    <span><?= e($category['name']) ?></span>
                    <span class="count"><?= (int) $category['total'] ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-4">
    <div class="section-title">
        <h2><i class="bi bi-signpost-2 me-2 text-primary"></i>Comment ça marche ?</h2>
    </div>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="step-item">
                <div class="step-number">1</div>
                <h3 class="h6">Créez votre compte</h3>
                <p class="small text-muted mb-0">
                    Indiquez votre nom, votre e-mail, votre niveau et votre spécialité.
                    L'inscription est immédiate et gratuite.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="step-item">
                <div class="step-number">2</div>
                <h3 class="h6">Partagez vos documents</h3>
                <p class="small text-muted mb-0">
                    Ajoutez un cours, un TD, un TP, un résumé ou un examen au format PDF
                    (10 Mo maximum) en précisant la matière et le semestre.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="step-item">
                <div class="step-number">3</div>
                <h3 class="h6">Trouvez ce qu'il vous faut</h3>
                <p class="small text-muted mb-0">
                    Recherchez par titre ou par matière, filtrez, consultez la fiche
                    puis téléchargez le document en un clic.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
