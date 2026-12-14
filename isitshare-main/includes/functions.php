<?php
/**
 * ISITShare — fonctions utilitaires partagées
 * (échappement, URL, messages flash, CSRF, validation, formatage, données de référence)
 */

/* ------------------------------------------------------------------
   URL et redirections
   ------------------------------------------------------------------ */
function url(string $path = ''): string
{
    return APP_BASE . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Reconstruit la query string courante en écrasant certains paramètres. */
function query_string(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, static function ($v) {
        return $v !== '' && $v !== null;
    });
    return http_build_query($params);
}

/* ------------------------------------------------------------------
   Échappement / lecture des entrées
   ------------------------------------------------------------------ */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function get(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function post_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return ($value === null || $value === false) ? $default : (int) $value;
}

function get_int(string $key, int $default = 0): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return ($value === null || $value === false) ? $default : (int) $value;
}

/** Valeur d'un champ à réafficher après une erreur de formulaire. */
function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

/* ------------------------------------------------------------------
   Messages flash (survivent à une redirection)
   ------------------------------------------------------------------ */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function render_flashes(): void
{
    foreach (get_flashes() as $flash) {
        echo '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show isit-alert" role="alert">'
            . e($flash['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>'
            . '</div>';
    }
}

/* ------------------------------------------------------------------
   Protection CSRF
   ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Session expirée</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-light"><div class="container py-5" style="max-width:560px">'
            . '<div class="alert alert-warning"><h1 class="h5">Session expirée</h1>'
            . '<p>Le formulaire a expiré ou la requête est invalide.</p>'
            . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Retour à l\'accueil</a></div>'
            . '</div></body></html>';
        exit;
    }
}

/* ------------------------------------------------------------------
   Formatage
   ------------------------------------------------------------------ */
function fr_date(?string $date, string $format = 'd/m/Y'): string
{
    if (!$date) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : '—';
}

function format_size($bytes): string
{
    $bytes = (int) $bytes;
    if ($bytes <= 0) {
        return '—';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', ' ') . ' Mo';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0, ',', ' ') . ' Ko';
    }
    return $bytes . ' o';
}

function excerpt(?string $text, int $length = 120): string
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    if ($text === '') {
        return 'Aucune description fournie.';
    }
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length - 1) . '…';
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'õ' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
        "'" => '-', ' ' => '-',
    ]);
    $text = preg_replace('/[^a-z0-9-]+/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim((string) $text, '-');
}

/* ------------------------------------------------------------------
   Données de référence (mises en cache pour la requête)
   ------------------------------------------------------------------ */
function all_levels(): array
{
    static $cache = null;
    return $cache ??= db()->query('SELECT * FROM levels ORDER BY position, id')->fetchAll();
}

function all_specialties(): array
{
    static $cache = null;
    return $cache ??= db()->query('SELECT * FROM specialties ORDER BY name')->fetchAll();
}

function all_categories(): array
{
    static $cache = null;
    return $cache ??= db()->query('SELECT * FROM categories ORDER BY id')->fetchAll();
}

function all_subjects(): array
{
    static $cache = null;
    return $cache ??= db()->query(
        'SELECT s.*, sp.code AS specialty_code, sp.name AS specialty_name
         FROM subjects s
         LEFT JOIN specialties sp ON sp.id = s.specialty_id
         ORDER BY s.name'
    )->fetchAll();
}

function find_subject(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM subjects WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/* ------------------------------------------------------------------
   Documents
   ------------------------------------------------------------------ */

/** Colonnes et jointures communes à toutes les listes de documents. */
const DOCUMENT_SELECT = "SELECT d.*, s.name AS subject_name,
        l.code AS level_code, l.name AS level_name,
        sp.code AS specialty_code, sp.name AS specialty_name,
        c.name AS category_name, c.slug AS category_slug,
        u.first_name, u.last_name, u.email AS author_email
    FROM documents d
    JOIN subjects s     ON s.id  = d.subject_id
    JOIN levels l       ON l.id  = d.level_id
    LEFT JOIN specialties sp ON sp.id = d.specialty_id
    JOIN categories c   ON c.id  = d.category_id
    JOIN users u        ON u.id  = d.user_id";

function find_document(int $id): ?array
{
    $stmt = db()->prepare(DOCUMENT_SELECT . ' WHERE d.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Échappe les caractères spéciaux de LIKE (% et _). */
function like_escape(string $term): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
}
