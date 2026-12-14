<?php
/**
 * ISITShare — configuration globale + connexion PDO
 * Ce fichier est inclus au début de CHAQUE page de l'application.
 *
 * ⚠ À MODIFIER si votre MySQL XAMPP a un mot de passe root.
 */

/* ---------------------------------------------------------------
   1. Base de données (valeurs par défaut de XAMPP)
   --------------------------------------------------------------- */
define('DB_HOST', '127.0.0.1');
/* Port MySQL : 3306 par défaut sous XAMPP.
   La variable d'environnement ISITSHARE_DB_PORT permet d'utiliser un autre port
   (utile si un second serveur MySQL occupe déjà le 3306). */
define('DB_PORT', (string) (getenv('ISITSHARE_DB_PORT') ?: '3306'));
define('DB_NAME', 'isitshare');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP : mot de passe root vide par défaut
define('DB_CHARSET', 'utf8mb4');

/* ---------------------------------------------------------------
   2. Paramètres de l'application
   --------------------------------------------------------------- */
define('APP_NAME', 'ISITShare');
define('APP_SUBTITLE', 'La bibliothèque des étudiants d\'ISITCom');
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024);   // 10 Mo
define('DOCS_PER_PAGE', 12);

/* Chemins physiques */
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'documents');

/* ---------------------------------------------------------------
   3. Erreurs (à commenter lors d'une mise en production)
   --------------------------------------------------------------- */
ini_set('display_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Africa/Tunis');

/* ---------------------------------------------------------------
   4. URL de base, détectée automatiquement
      - XAMPP :        http://localhost/isitshare  ->  APP_BASE = /isitshare
      - serveur PHP :  http://127.0.0.1:8000        ->  APP_BASE = ''
   --------------------------------------------------------------- */
$__root    = str_replace('\\', '/', (string) realpath(APP_ROOT));
$__docroot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

if ($__docroot !== '' && strpos($__root, $__docroot) === 0) {
    $__base = substr($__root, strlen($__docroot));      // "/isitshare" ou ""
} else {
    $__base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (substr($__base, -6) === '/admin') {
        $__base = substr($__base, 0, -6);
    }
}
define('APP_BASE', rtrim($__base, '/'));
unset($__root, $__docroot, $__base);

/* ---------------------------------------------------------------
   5. Session sécurisée
   --------------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------------------------------------------------------------
   6. Connexion PDO (une seule fois par requête)
   --------------------------------------------------------------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8">'
            . '<title>Erreur de connexion</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-light"><div class="container py-5" style="max-width:640px">'
            . '<div class="alert alert-danger"><h1 class="h4">Connexion à la base de données impossible</h1>'
            . '<p class="mb-2">Vérifiez que :</p><ul>'
            . '<li>MySQL est démarré dans le panneau XAMPP ;</li>'
            . '<li>la base <b>isitshare</b> a bien été importée depuis <code>database/isitshare.sql</code> ;</li>'
            . '<li>les identifiants dans <code>includes/config.php</code> sont corrects (root / mot de passe vide par défaut).</li>'
            . '</ul><p class="mb-0 small text-muted">Détail technique : '
            . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p></div></div></body></html>';
        exit;
    }

    return $pdo;
}

/* Fonctions utilitaires et gestion de l'authentification */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/uploads.php';
