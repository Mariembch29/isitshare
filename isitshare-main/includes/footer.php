<?php
/**
 * Pied de page commun : ferme le conteneur et <main>, affiche le footer + les scripts.
 */

if (!defined('APP_ROOT')) {
    exit('Accès direct interdit.');
}
?>
    </div><!-- /.container -->
</main>

<footer class="isit-footer mt-auto">
    <div class="container py-4">
        <div class="row gy-4">
            <div class="col-lg-5">
                <div class="isit-brand mb-2">
                    <span>ISIT<span class="brand-accent">Share</span></span>
                </div>
                <p class="text-white-50 mb-2">
                    La bibliothèque en ligne des étudiants d'ISITCom : cours, résumés, TD, TP,
                    examens et corrections, organisés par niveau, spécialité, semestre et matière.
                </p>
                <p class="small text-white-50 mb-0">
                    <i class="bi bi-mortarboard me-1"></i>Institut Supérieur d'Informatique et des Technologies de Communication — Tunisie
                </p>
            </div>

            <div class="col-6 col-lg-3">
                <h6 class="text-uppercase small fw-bold text-white-50">Navigation</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= url('index.php') ?>">Accueil</a></li>
                    <li><a href="<?= url('library.php') ?>">Bibliothèque</a></li>
                    <li><a href="<?= url('upload.php') ?>">Ajouter un document</a></li>
                    <li><a href="<?= url('profile.php') ?>">Mon profil</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-4">
                <h6 class="text-uppercase small fw-bold text-white-50">Projet académique</h6>
                <ul class="list-unstyled footer-links">
                    <li><i class="bi bi-person-badge me-1"></i>Mariem Baccouche</li>
                    <li><i class="bi bi-person-badge me-1"></i>Aziz Arfaoui</li>
                    <li class="mt-2 text-white-50 small">HTML5 · CSS3 · Bootstrap 5 · JavaScript · PHP · MySQL</li>
                </ul>
            </div>
        </div>

        <hr class="border-light opacity-25 my-4">

        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small text-white-50">
            <span>&copy; <?= date('Y') ?> ISITShare — Tous droits réservés.</span>
            <span>Plateforme de partage de documents pédagogiques</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
