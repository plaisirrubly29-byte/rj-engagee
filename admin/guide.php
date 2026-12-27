<?php
/** Guide d'utilisation : chaque rôle ne voit que ce qui le concerne. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$guide = [
    ['dashboard', 'Premiers pas', [
        'Ouvrez « Mon compte et sécurité » (votre initiale, en haut à droite) et activez la double authentification. Notez les codes de secours ailleurs que sur votre téléphone.',
        'Ne partagez jamais votre compte. Chaque responsable a le sien, avec son propre rôle.',
        'La cloche, en haut, montre les nouvelles demandes. Le tableau de bord liste celles qui attendent une réponse.',
    ], 'profile.php', 'Mon compte'],
    ['pages', 'Modifier un texte ou une image du site', [
        'Ouvrez l’éditeur visuel et choisissez la page en haut.',
        'Cliquez sur le texte à changer et écrivez. Cliquez sur une image pour la remplacer.',
        'Changez de langue avec FR, HT et EN : chaque langue se modifie séparément.',
        'Une erreur ? Le bouton Annuler, ou la page Historique, remet la version précédente.',
    ], 'editor.php', 'Éditeur visuel'],
    ['pages', 'Créer une page', [
        'Dans Pages, choisissez « Nouvelle page » et un modèle.',
        'Ajoutez vos blocs dans l’éditeur, puis passez la page de Brouillon à Publiée.',
        'Ajoutez-la ensuite au menu depuis Menus, sinon personne ne la trouvera.',
    ], 'pages.php', 'Pages'],
    ['pages', 'Mettre à jour l’équipe', [
        'Dans « Équipe et listes », choisissez « Membres de l’équipe ».',
        'Ouvrez une personne pour changer son nom, sa fonction ou sa photo. Faites glisser pour changer l’ordre.',
        'La fonction se traduit dans les trois langues.',
        'Ajoutez les liens Facebook, LinkedIn ou Instagram : l’icône s’allume et ouvre le profil. Sans lien, elle reste éteinte et ne fait rien.',
        'La « Présentation » remplit sa page « En savoir plus ». Vide, la page indique qu’elle est en cours de développement.',
    ], 'lists.php', 'Équipe et listes'],
    ['pages', 'Changer les photos en haut de l’accueil', [
        'Dans « Équipe et listes », choisissez « Photos en haut de l’accueil ».',
        'Ajoutez, remplacez ou supprimez une photo, puis enregistrez. Elles défilent au hasard.',
        '« Partie à garder sur téléphone » indique où se trouve la personne : l’écran étroit coupe les côtés.',
        'Un parent demande le retrait de la photo de son enfant ? Supprimez-la de cette liste tout de suite.',
    ], 'lists.php?key=home.slides', 'Photos de l’accueil'],
    ['pages', 'Ajouter un article de presse sur le RJE', [
        'Dans « Équipe et listes », choisissez « RJE dans les médias », puis ajoutez un reportage.',
        'Écrivez le titre et le texte, puis le nom de chaque média et le lien de son article.',
        'Sans lien, seul le nom du média s’affiche. Avec le lien, il devient un bouton « Lire sur… ».',
        'Placez le reportage le plus récent en premier.',
    ], 'lists.php?key=home.press', 'RJE dans les médias'],
    ['news', 'Publier une actualité', [
        'Écrivez le titre, l’extrait et le contenu en français, puis en kreyòl et en anglais.',
        'Ajoutez une image de couverture : elle apparaît aussi dans les partages WhatsApp et Facebook.',
        'Avant de publier la photo d’un enfant, obtenez l’accord écrit de ses parents.',
        'Passez la visibilité à Publié et enregistrez.',
    ], 'news.php', 'Actualités'],
    ['events', 'Organiser un événement', [
        'Créez l’événement avec sa date, son lieu et le nombre de places. Laissez vide si les places sont illimitées.',
        'Quand c’est complet, les personnes passent en liste d’attente. Si une place se libère, la première est confirmée et prévenue.',
        'Vous avez augmenté le nombre de places ? Dans les inscriptions, cliquez sur « Donner les places libres à la liste d’attente ».',
        'Le jour même, ouvrez les inscriptions sur votre téléphone et touchez « Présent » pour chaque arrivée.',
    ], 'events.php', 'Événements'],
    ['formations', 'Gérer les formations', [
        'Dans le programme, une ligne qui commence par « • » devient un module.',
        'Les demandes arrivent dans Participation. Une demande n’est pas une inscription : répondez à chaque personne.',
    ], 'formations.php', 'Formations'],
    ['memberships', 'Traiter une demande d’adhésion', [
        'Lisez la demande, notez vos remarques dans les notes internes et changez le statut.',
        'Acceptée : la personne reçoit un courriel et entre au registre avec un numéro. Non retenue : elle reçoit un courriel poli.',
        'Décochez la case si vous préférez la prévenir vous-même.',
    ], 'memberships.php', 'Adhésions'],
    ['memberships', 'Tenir le registre des membres', [
        'Ajoutez les membres d’avant le site avec leur vraie date d’entrée : le numéro suit l’année.',
        'Pour un départ, choisissez le statut « A quitté ». Ne supprimez la fiche que si la personne demande l’effacement de ses données.',
    ], 'members.php', 'Membres'],
    ['donations', 'Recevoir et confirmer un don', [
        'Dans Dons, ouvrez « Moyens de paiement » et ajoutez vos comptes. Le lien « Faire un don » apparaît alors sur le site.',
        'Le donateur envoie l’argent, puis remplit le formulaire. Vous recevez une notification.',
        'Regardez sur votre compte que l’argent est bien arrivé. Une capture d’écran ne suffit pas.',
        'Confirmez : le donateur reçoit un remerciement et un reçu numéroté.',
        'Pour un don en espèces, utilisez « Ajouter un don ».',
    ], 'donations.php', 'Dons'],
    ['member_posts', 'Informer les membres', [
        'Dans « Annonces aux membres », écrivez votre message et choisissez : tous les membres, ou un seul pôle.',
        'Enregistrez, puis joignez un document si besoin. Seuls les membres concernés peuvent l’ouvrir.',
        'Les membres se connectent avec leur courriel et un code reçu à chaque fois. Ils n’ont pas de mot de passe.',
    ], 'member_posts.php', 'Annonces aux membres'],
    ['newsletter', 'Envoyer une infolettre', [
        'Écrivez le message, enregistrez, puis envoyez-vous un essai.',
        'Lancez l’envoi et gardez la page ouverte jusqu’à la fin. En cas de coupure, « Reprendre l’envoi » continue sans écrire deux fois à la même personne.',
        'Votre hébergeur limite le nombre de courriels par jour. Si l’envoi s’arrête, reprenez le lendemain.',
    ], 'campaigns.php', 'Infolettre'],
    ['report', 'Préparer le rapport de la Direction', [
        'Choisissez la période, puis « Imprimer ou PDF ». Le rapport ne contient aucun nom.',
        'Les présences ne comptent que si elles ont été cochées dans les inscriptions.',
    ], 'report.php', 'Rapport'],
    ['users', 'Ajouter ou retirer un responsable', [
        'Donnez le rôle le plus limité qui suffit à son travail.',
        'Quand quelqu’un part, désactivez son compte le jour même.',
        'Gardez au moins deux super administrateurs, pour ne jamais perdre l’accès.',
    ], 'users.php', 'Comptes'],
    ['data', 'Sauvegarder', [
        'Téléchargez une sauvegarde chaque semaine et gardez-la hors du serveur, dans un endroit protégé.',
        'La marche à suivre pour restaurer est sur la même page. Essayez-la une fois avant d’en avoir besoin.',
    ], 'data.php', 'Sauvegarde'],
    ['settings', 'En cas de problème', [
        'Les courriels n’arrivent pas : lancez « Test courriel », le message indique la cause.',
        'Un compte semble piraté : désactivez-le dans Comptes, changez les mots de passe, puis lisez le Journal.',
        'Quelqu’un demande l’effacement de ses données : supprimez sa demande, sa fiche de membre, ses inscriptions et son abonnement à l’infolettre.',
    ], 'mail_test.php', 'Test courriel'],
];
$guide = array_filter($guide, static fn (array $g): bool => admin_can($g[0]));
$adminTitle = 'Guide';
$adminActive = 'guide';
require __DIR__ . '/_layout_top.php';
?>
<div class="adm-narrow">
  <p class="adm-noprint">Les gestes utiles pour votre rôle. <button class="btn btn-link p-0 align-baseline" type="button" data-print=".adm-guide">Imprimer le guide</button></p>
  <?php foreach ($guide as $i => [, $title, $steps, $href, $label]): ?>
  <details class="adm-card adm-guide"<?= $i === 0 ? ' open' : '' ?>>
    <summary><h2><?= e($title) ?></h2></summary>
    <ol><?php foreach ($steps as $step): ?><li><?= e($step) ?></li><?php endforeach; ?></ol>
    <a class="adm-noprint" href="<?= e(base_url("admin/$href")) ?>">Ouvrir « <?= e($label) ?> »</a>
  </details>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
