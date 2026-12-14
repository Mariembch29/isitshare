<?php
/**
 * ISITShare — Téléchargement contrôlé d'un document PDF
 * Le fichier n'est jamais accessible directement : on vérifie son existence,
 * la visibilité du document, puis on incrémente le compteur.
 */
require_once __DIR__ . '/includes/config.php';

$id  = get_int('id');
$doc = $id > 0 ? find_document($id) : null;
$me  = current_user();

$notFound = static function (string $message): void {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Fichier introuvable</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '</head><body class="bg-light"><div class="container py-5" style="max-width:560px">'
        . '<div class="alert alert-warning"><h1 class="h5">Fichier introuvable</h1><p>' . e($message) . '</p>'
        . '<a class="btn btn-primary btn-sm" href="' . e(url('library.php')) . '">Retour à la bibliothèque</a>'
        . '</div></div></body></html>';
    exit;
};

if (!$doc) {
    $notFound('Ce document n\'existe pas.');
}

$isOwner = $me && (int) $me['id'] === (int) $doc['user_id'];
$isAdmin = $me && $me['role'] === 'admin';

if ($doc['status'] !== 'published' && !$isOwner && !$isAdmin) {
    $notFound('Ce document a été retiré de la bibliothèque.');
}

$path = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename((string) $doc['file_name']);
if (!is_file($path)) {
    $notFound('Le fichier de ce document est absent du serveur. Contactez l\'administrateur.');
}

/* Compteur de téléchargements */
db()->prepare('UPDATE documents SET downloads = downloads + 1 WHERE id = ?')->execute([(int) $doc['id']]);

/* Nom de fichier proposé : titre nettoyé + .pdf */
$baseName = pathinfo((string) $doc['original_name'], PATHINFO_FILENAME);
$baseName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $baseName) ?: 'isitshare-document';
$downloadName = $baseName . '.pdf';

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $downloadName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('Content-Length: ' . filesize($path));
header('Content-Transfer-Encoding: binary');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

readfile($path);
exit;
