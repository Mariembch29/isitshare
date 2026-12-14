<?php
/**
 * ISITShare — authentification, session et contrôle d'accès
 */

/**
 * Utilisateur connecté (ligne complète + niveau + spécialité), ou null.
 */
function current_user(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id <= 0) {
        $user = null;
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.*, l.code AS level_code, l.name AS level_name,
                s.code AS specialty_code, s.name AS specialty_name
         FROM users u
         LEFT JOIN levels l      ON l.id = u.level_id
         LEFT JOIN specialties s ON s.id = u.specialty_id
         WHERE u.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    $user = $row ?: null;

    if ($user === null) {
        // Compte supprimé entre-temps : on nettoie la session
        unset($_SESSION['user_id'], $_SESSION['role']);
    }

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/** Ouvre la session applicative après une authentification réussie. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role']    = $user['role'];
    unset($_SESSION['csrf_token']);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/** Page réservée aux utilisateurs connectés. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Vous devez être connecté pour accéder à cette page.');
        redirect(url('login.php'));
    }
}

/** Page réservée à l'administrateur : un étudiant est toujours refusé. */
function require_admin(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Vous devez être connecté pour accéder à cette page.');
        redirect(url('login.php'));
    }

    if (!is_admin()) {
        flash('danger', "Accès refusé : cette page est réservée à l'administrateur.");
        redirect(url('index.php'));
    }
}
