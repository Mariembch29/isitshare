<?php
/**
 * ISITShare — Suppression d'un document
 * Autorisée à l'auteur du document et à l'administrateur (POST + CSRF).
 */
require_once __DIR__ . '/includes/config.php';

require_login();

if (!is_post()) {
    redirect(url('library.php'));
}

verify_csrf();

$id  = post_int('id');
$doc = $id > 0 ? find_document($id) : null;
$me  = current_user();

if (!$doc) {
    flash('danger', 'Document introuvable.');
    redirect(url('my-documents.php'));
}

$isOwner = (int) $me['id'] === (int) $doc['user_id'];
if (!$isOwner && $me['role'] !== 'admin') {
    flash('danger', "Vous n'êtes pas autorisé à supprimer ce document.");
    redirect(url('document.php?id=' . $id));
}

delete_stored_file($doc['file_name']);
db()->prepare('DELETE FROM documents WHERE id = ?')->execute([$id]);

flash('success', 'Le document « ' . $doc['title'] . ' » a été supprimé.');

redirect(url($me['role'] === 'admin' ? 'admin/documents.php' : 'my-documents.php'));
