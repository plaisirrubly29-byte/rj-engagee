# Réseau Jeunesse Engagée (RJE) — Site institutionnel MVP

Site web PHP / HTML / Bootstrap / JavaScript conforme au **Cahier des charges fonctionnel v1.1**.

## Stack

- PHP 8+ (XAMPP)
- MySQL / MariaDB
- Bootstrap 5.3
- JavaScript (validation formulaires)
- Trilingue : français, kreyòl ayisyen, anglais

## Installation (XAMPP)

1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. Copier `.env.example` en `.env` et renseigner l’hôte, le nom, l’utilisateur et le mot de passe MySQL (XAMPP ou Hostinger).
3. Ouvrir : [http://localhost/dashboard/REJ/install.php](http://localhost/dashboard/REJ/install.php)
4. Cliquer sur **Installer** (mot de passe admin proposé : `RJE-Admin-2026!`).
5. Site public : [http://localhost/dashboard/REJ/](http://localhost/dashboard/REJ/)
6. Admin : [http://localhost/dashboard/REJ/admin/login.php](http://localhost/dashboard/REJ/admin/login.php)  
   - Courriel : `admin@rje.local`  
   - Mot de passe : celui choisi à l’installation
7. **Supprimer `install.php`** après installation. S’il reste en place, il refuse de réinstaller un site existant, sauf avec `ALLOW_REINSTALL=1` dans `.env` (**efface tout**).

## Mise en ligne Hostinger (unityscgroup.com)

Le site est servi depuis `https://unityscgroup.com/REJ/`. La base doit être créée dans le **hPanel de unityscgroup**, pas dans un autre compte. `DB_HOST` reste `localhost`.

1. La base `u348411838_rej` et l’utilisateur `u348411838_rejuser` sont dans `.env` (`DB_HOST=localhost`).
2. Envoyer le dossier sur `public_html/REJ/`, **y compris `.env`** (Git ne l’envoie pas).
3. Ouvrir `https://unityscgroup.com/REJ/install.php` et lancer l’installation.
4. Supprimer `install.php` ensuite.

## Pages publiques (cahier des charges §5)

| Page | URL |
|------|-----|
| Accueil | `index.php?page=home` |
| À propos | `index.php?page=about` |
| Charte | `index.php?page=charter` |
| Formations | `index.php?page=formations` |
| Projets | `index.php?page=projects` |
| Actualités | `index.php?page=news` |
| Devenir membre | `index.php?page=join` |
| Partenariats | `index.php?page=partnerships` |
| Contact | `index.php?page=contact` |
| Confidentialité | `index.php?page=privacy` |

Sélecteur de langue FR / HT / EN dans la navigation.

## Formulaires (§6)

- Adhésion (examen manuel, acceptation Charte)
- Demande liée à une formation
- Proposition de partenariat
- Contact

Protection : CSRF, honeypot anti-spam, rate limiting session, validation serveur.

## Administration (§8–10)

`admin/login.php`. Utilisable sur téléphone, tablette et ordinateur, en thème clair ou sombre.

| Rubrique | Ce qu’on y fait |
|---|---|
| Éditeur visuel | Cliquer sur un texte ou une image du site pour le changer ; déplacer, masquer ou ajouter des sections ; annuler |
| Pages | Créer une page depuis un modèle, la publier ou la passer en brouillon, régler titre et description Google |
| Textes / Équipe et listes | Tous les textes FR / HT / EN, membres de l’équipe, valeurs, articles de la Charte… |
| Menus | Liens du menu principal (avec sous-menus) et du pied de page |
| Médias | Photos et PDF ; les grandes photos sont réduites automatiquement |
| Apparence | Couleurs, police, logo, avec aperçu |
| Actualités, Formations, Projets | Rédaction, brouillons, duplication, suivi des traductions |
| Demandes | Recherche, filtres, statuts, notes internes, export CSV |
| Infolettre | Rédaction en trois langues, essai, envoi par lots, reprise après coupure, abonnés |
| Rapport d’activité | Indicateurs par période pour la Direction, impression et CSV |
| Guide | Mode d’emploi selon le rôle |
| Événements | Agenda, inscriptions avec nombre de places, liste d’attente, annulation par lien, présences, export |
| Membres | Registre : numéro, pôle, fonction, statut. Une adhésion acceptée y entre automatiquement |
| Dons | Moyens de paiement, dons déclarés à vérifier, reçus numérotés, export (super administrateur) |
| Annonces aux membres | Messages et documents réservés à l’espace membre, pour tous ou par pôle |
| Mon compte | Mot de passe et double authentification (application + codes de secours) |
| Sauvegarde et données | Téléchargement de la base et des médias, suppression des anciennes demandes (super administrateur) |
| Réglages, Comptes, Historique, Journal | Coordonnées, rôles, retour à une version précédente, traçabilité |

Les rôles (`includes/auth.php`, `admin_can`) sont vérifiés sur chaque page et chaque action.

### Back-office sur `bo.rj-engagee.com`

1. hPanel → Sous-domaines : créer `bo` pour `rj-engagee.com`, sur le dossier **`bo`** du site (ou sur le dossier du site lui-même : les deux fonctionnent).
2. hPanel → SSL : vérifier que le certificat couvre `bo.rj-engagee.com`.
3. Ouvrir `https://bo.rj-engagee.com` : la page de connexion doit s’afficher.
4. Seulement ensuite, dans `.env` : `ADMIN_URL=https://bo.rj-engagee.com` (et `SITE_URL=https://rj-engagee.com`). `/admin/` redirige alors vers le sous-domaine, comme les liens des courriels.

En cas de problème (DNS, certificat), vider `ADMIN_URL` : `/admin/` redevient accessible. La connexion n’est pas partagée entre les deux domaines ; le bouton « Modifier cette page » n’apparaît donc plus sur le site public. Le point d’entrée est `bo/index.php`.

### Fonctionnement du CMS

- `lang/*.php` et `pages/*.php` restent les valeurs d’origine. La base ne garde que les modifications (tables `cms_*`, `settings`).
- Les tables `cms_*` et la colonne `cover_image` (actualités, projets) sont créées à la première connexion à l’admin : **aucune réinstallation n’est nécessaire** pour un site existant.
- Une modification enregistrée est visible aussitôt sur le site. L’ancienne version reste dans **Historique**.
- Ajouter un type de bloc : `includes/cms_blocks.php`.
- Les médias envoyés sont dans `uploads/` (hors Git, accès en écriture nécessaire). **À sauvegarder avec la base.**
- Courriels : `.env`, puis Admin → Test courriel.

## État par rapport au cahier des charges (§13)

| Critère | État |
|---|---|
| VAL-01, 03, 04, 05, 06, 07, 09, 10, 11 | Testé en local |
| VAL-02 Contenus institutionnels | À valider par la Direction |
| VAL-08 Notifications et courriels | Tableau de bord testé ; envoi réel à vérifier en ligne (Admin → Test courriel) |
| VAL-12 Confidentialité et conservation | Outils prêts ; durée et texte à approuver par la Direction |
| VAL-13 Déploiement et remise des accès | À confirmer en ligne |

## Structure

```
REJ/
  admin/          Tableau de bord
  assets/         CSS & JS
  bo/             Entrée du sous-domaine bo.rj-engagee.com
  uploads/        Médias envoyés depuis l’admin
  config/         Config app + DB
  handlers/       Traitement formulaires
  includes/       Bootstrap, auth, layout
  lang/           fr.php, ht.php, en.php
  pages/          Pages publiques
  sql/schema.sql  Schéma + seed
  install.php     Assistant d’installation
  index.php       Front controller
```

## Hors périmètre MVP (§4.2)

Espace membre, LMS, réseau social, app mobile, paiement en ligne — non inclus.

## Notes

- Le dossier `website/` (Vite) est un prototype antérieur ; le MVP actif est ce site PHP.
- Coordonnées et identité visuelle définitives restent à valider par la Direction (cahier §16).
