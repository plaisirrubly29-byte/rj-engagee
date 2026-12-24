<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('audit');

$perPage = 50;
$page = max(1, (int) ($_GET['p'] ?? 1));
$total = (int) db()->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
$rows = db()->query("SELECT l.*, a.name FROM audit_log l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage)->fetchAll();
$labels = [
    'login' => 'Connexion', 'logout' => 'Déconnexion', 'login_failed' => 'Connexion refusée', '2fa_failed' => 'Code de connexion refusé', 'export' => 'Export CSV', 'undo' => 'Annulation', 'restore' => 'Restauration',
    'membership_status' => 'Adhésion traitée', 'membership_mail' => 'Courriel d’adhésion', 'formation_request_status' => 'Participation traitée', 'partnership_status' => 'Partenariat traité', 'contact_status' => 'Message traité',
    'text_save' => 'Texte modifié', 'list_save' => 'Liste modifiée', 'layout_order' => 'Sections réordonnées', 'block_toggle' => 'Section affichée ou masquée', 'block_add' => 'Bloc ajouté', 'block_save' => 'Bloc modifié', 'block_delete' => 'Bloc supprimé',
    'page_create' => 'Page créée', 'page_save' => 'Page modifiée', 'page_delete' => 'Page supprimée', 'image_save' => 'Image remplacée', 'media_upload' => 'Fichier envoyé', 'media_delete' => 'Fichier supprimé',
    'menu_save' => 'Menu modifié', 'theme_save' => 'Apparence modifiée', 'settings_save' => 'Réglages modifiés', 'user_create' => 'Compte créé', 'user_update' => 'Compte modifié', 'password_change' => 'Mot de passe changé', 'mail_test' => 'Test courriel', 'donation_confirm' => 'Don confirmé', 'donation_reject' => 'Don non retrouvé', 'donation_cancel' => 'Don annulé', 'donation_delete' => 'Déclaration de don supprimée', 'donation_methods' => 'Moyens de paiement modifiés', 'member_code' => 'Code membre demandé', 'member_post_save' => 'Annonce enregistrée', 'member_post_delete' => 'Annonce supprimée', 'campaign_send' => 'Infolettre envoyée', 'campaign_delete' => 'Infolettre supprimée', 'reset_request' => 'Mot de passe oublié', 'password_reset' => 'Mot de passe réinitialisé', '2fa_on' => 'Double authentification activée', '2fa_off' => 'Double authentification désactivée', 'member_save' => 'Fiche membre enregistrée', 'member_delete' => 'Membre supprimé', 'backup' => 'Sauvegarde téléchargée', 'purge' => 'Anciennes demandes supprimées', 'request_delete' => 'Demande supprimée', 'newsletter_delete' => 'Abonné supprimé',
    'news_save' => 'Actualité enregistrée', 'projects_save' => 'Projet enregistré', 'formations_save' => 'Formation enregistrée', 'news_delete' => 'Actualité supprimée', 'projects_delete' => 'Projet supprimé', 'formations_delete' => 'Formation supprimée',
    'events_save' => 'Événement enregistré', 'events_delete' => 'Événement supprimé', 'events_duplicate' => 'Événement dupliqué', 'event_registration' => 'Inscription traitée', 'news_duplicate' => 'Actualité dupliquée', 'projects_duplicate' => 'Projet dupliqué', 'formations_duplicate' => 'Formation dupliquée',
];
$adminTitle = 'Journal';
$adminActive = 'audit';
require __DIR__ . '/_layout_top.php';
?>
<section class="adm-card"><ul class="adm-list">
  <?php foreach ($rows as $r): ?>
  <li><div><span><strong><?= e($labels[$r['action']] ?? $r['action']) ?></strong><small><?= e(implode(', ', array_filter([$r['name'] ?? null, (string) $r['details'], (string) $r['ip_address']]))) ?></small></span><time title="<?= e($r['created_at']) ?>"><?= e(time_ago($r['created_at'])) ?></time></div></li>
  <?php endforeach; ?>
</ul></section>
<?= admin_pagination($total, $perPage, $page) ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
