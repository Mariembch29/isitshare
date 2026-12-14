<?php
/**
 * Sous-navigation de l'espace administrateur.
 * Variable attendue : $adminActive ('dashboard' | 'documents' | 'users' | 'subjects' | 'categories')
 */

if (!defined('APP_ROOT')) {
    exit('Accès direct interdit.');
}

$adminActive = $adminActive ?? '';

$adminItems = [
    ['key' => 'dashboard',  'label' => 'Dashboard',    'icon' => 'speedometer2',       'file' => 'admin/index.php'],
    ['key' => 'documents',  'label' => 'Documents',    'icon' => 'file-earmark-text',  'file' => 'admin/documents.php'],
    ['key' => 'users',      'label' => 'Utilisateurs', 'icon' => 'people',             'file' => 'admin/users.php'],
    ['key' => 'subjects',   'label' => 'Matières',     'icon' => 'book',               'file' => 'admin/subjects.php'],
    ['key' => 'categories', 'label' => 'Catégories',   'icon' => 'tags',               'file' => 'admin/categories.php'],
];
?>
<ul class="nav admin-nav flex-wrap gap-2 mb-4">
    <?php foreach ($adminItems as $item): ?>
        <li class="nav-item">
            <a class="nav-link <?= $adminActive === $item['key'] ? 'active' : '' ?>" href="<?= url($item['file']) ?>">
                <i class="bi bi-<?= $item['icon'] ?> me-1"></i><?= e($item['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
