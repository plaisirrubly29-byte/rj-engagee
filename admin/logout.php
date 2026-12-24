<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
// Seulement par le bouton : un lien posé sur un autre site ne peut pas déconnecter l'équipe.
if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
    redirect('admin/index.php');
}
logout_admin();
flash('success', 'Déconnexion réussie.');
redirect('admin/login.php');
