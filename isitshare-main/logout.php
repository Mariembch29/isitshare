<?php
/**
 * ISITShare — Déconnexion (uniquement en POST + jeton CSRF)
 */
require_once __DIR__ . '/includes/config.php';

if (!is_post()) {
    redirect(url('index.php'));
}

verify_csrf();
logout_user();

/* Nouvelle session uniquement pour afficher le message de confirmation */
session_start();
session_regenerate_id(true);
flash('success', 'Vous êtes déconnecté. À bientôt sur ISITShare !');

redirect(url('index.php'));
