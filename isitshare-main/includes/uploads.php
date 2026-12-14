<?php
/**
 * ISITShare — validation et stockage des fichiers PDF envoyés
 */

/**
 * Vérifie un fichier envoyé puis l'enregistre dans uploads/documents/
 * sous un nom aléatoire (le nom d'origine n'est jamais utilisé sur le disque).
 *
 * @return array{file_name:string, original_name:string, file_size:int}
 * @throws RuntimeException si le fichier est absent, invalide ou trop volumineux
 */
function store_pdf_upload(array $file): array
{
    if (empty($file) || !isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Aucun fichier reçu.');
    }

    if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Veuillez choisir un fichier PDF.');
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la taille maximale autorisée par le serveur (php.ini).',
            UPLOAD_ERR_FORM_SIZE  => 'Le fichier est trop volumineux.',
            UPLOAD_ERR_PARTIAL    => "L'envoi du fichier a été interrompu, veuillez réessayer.",
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire du serveur introuvable.',
            UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire le fichier sur le serveur.",
            UPLOAD_ERR_EXTENSION  => "L'envoi a été bloqué par une extension du serveur.",
        ];
        throw new RuntimeException($messages[(int) $file['error']] ?? "Erreur lors de l'envoi du fichier.");
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException("Envoi de fichier invalide.");
    }

    $size = (int) $file['size'];
    if ($size <= 0) {
        throw new RuntimeException('Le fichier envoyé est vide.');
    }
    if ($size > MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Le fichier dépasse la limite de 10 Mo.');
    }

    $originalName = basename((string) $file['name']);
    $extension    = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($extension !== 'pdf') {
        throw new RuntimeException('Seuls les fichiers PDF sont acceptés (.pdf).');
    }

    // Vérification du contenu réel : un PDF commence toujours par "%PDF-"
    $handle = fopen($file['tmp_name'], 'rb');
    $signature = $handle ? fread($handle, 5) : '';
    if ($handle) {
        fclose($handle);
    }
    if ($signature !== '%PDF-') {
        throw new RuntimeException("Ce fichier n'est pas un PDF valide.");
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException("Le dossier de stockage des documents est introuvable.");
    }

    $newName     = bin2hex(random_bytes(16)) . '.pdf';
    $destination = UPLOAD_DIR . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException("Impossible d'enregistrer le fichier sur le serveur.");
    }

    return [
        'file_name'     => $newName,
        'original_name' => mb_substr($originalName, 0, 255),
        'file_size'     => $size,
    ];
}

/** Supprime un fichier stocké (sans erreur s'il n'existe déjà plus). */
function delete_stored_file(?string $fileName): void
{
    if (!$fileName) {
        return;
    }
    $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($fileName);
    if (is_file($path)) {
        @unlink($path);
    }
}
