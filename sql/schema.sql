-- ============================================================
-- Réseau Jeunesse Engagée (RJE) — Schéma MVP v1.1
-- ============================================================

CREATE DATABASE IF NOT EXISTS rje_site
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rje_site;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Tables du CMS : recréées automatiquement à la première connexion admin (includes/cms.php).
DROP TABLE IF EXISTS donations;
DROP TABLE IF EXISTS member_posts;
DROP TABLE IF EXISTS member_sessions;
DROP TABLE IF EXISTS member_codes;
DROP TABLE IF EXISTS event_registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS newsletter_sends;
DROP TABLE IF EXISTS newsletter_campaigns;
DROP TABLE IF EXISTS newsletter_subscribers;
DROP TABLE IF EXISTS cms_revisions;
DROP TABLE IF EXISTS cms_media;
DROP TABLE IF EXISTS cms_blocks;
DROP TABLE IF EXISTS cms_pages;
DROP TABLE IF EXISTS cms_texts;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS partnership_requests;
DROP TABLE IF EXISTS formation_requests;
DROP TABLE IF EXISTS membership_requests;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS formations;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','communication','memberships','projects') NOT NULL DEFAULT 'communication',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE formations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(160) NOT NULL,
  title_fr VARCHAR(255) NOT NULL,
  title_ht VARCHAR(255) NULL,
  title_en VARCHAR(255) NULL,
  summary_fr TEXT NULL,
  summary_ht TEXT NULL,
  summary_en TEXT NULL,
  content_fr MEDIUMTEXT NULL,
  content_ht MEDIUMTEXT NULL,
  content_en MEDIUMTEXT NULL,
  location VARCHAR(190) NULL,
  cover_image VARCHAR(255) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  translation_status ENUM('complete','partial','missing') NOT NULL DEFAULT 'partial',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_formations_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(160) NOT NULL,
  title_fr VARCHAR(255) NOT NULL,
  title_ht VARCHAR(255) NULL,
  title_en VARCHAR(255) NULL,
  summary_fr TEXT NULL,
  summary_ht TEXT NULL,
  summary_en TEXT NULL,
  content_fr MEDIUMTEXT NULL,
  content_ht MEDIUMTEXT NULL,
  content_en MEDIUMTEXT NULL,
  status_label ENUM('now','next','done') NOT NULL DEFAULT 'now',
  period VARCHAR(80) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  translation_status ENUM('complete','partial','missing') NOT NULL DEFAULT 'partial',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_projects_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(160) NOT NULL,
  title_fr VARCHAR(255) NOT NULL,
  title_ht VARCHAR(255) NULL,
  title_en VARCHAR(255) NULL,
  excerpt_fr TEXT NULL,
  excerpt_ht TEXT NULL,
  excerpt_en TEXT NULL,
  content_fr MEDIUMTEXT NULL,
  content_ht MEDIUMTEXT NULL,
  content_en MEDIUMTEXT NULL,
  published_at DATE NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  translation_status ENUM('complete','partial','missing') NOT NULL DEFAULT 'partial',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_news_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE membership_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NULL,
  commune VARCHAR(120) NULL,
  interest_domain VARCHAR(120) NOT NULL,
  skills TEXT NULL,
  motivation TEXT NOT NULL,
  charter_accepted TINYINT(1) NOT NULL DEFAULT 0,
  privacy_accepted TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('received','reviewing','info_requested','accepted','rejected','archived') NOT NULL DEFAULT 'received',
  admin_notes TEXT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_membership_status (status),
  KEY idx_membership_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE formation_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  formation_id INT UNSIGNED NULL,
  formation_title VARCHAR(255) NULL,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NULL,
  request_type ENUM('info','interest') NOT NULL DEFAULT 'interest',
  message TEXT NOT NULL,
  status ENUM('received','reviewing','answered','archived') NOT NULL DEFAULT 'received',
  admin_notes TEXT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_formation_req_formation (formation_id),
  KEY idx_formation_req_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE partnership_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  organization VARCHAR(190) NOT NULL,
  contact_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NULL,
  partnership_type VARCHAR(120) NOT NULL,
  proposal TEXT NOT NULL,
  status ENUM('received','reviewing','answered','archived') NOT NULL DEFAULT 'received',
  admin_notes TEXT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_partnership_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  privacy_accepted TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('received','reviewing','answered','archived') NOT NULL DEFAULT 'received',
  admin_notes TEXT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'fr',
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contact_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type VARCHAR(60) NOT NULL,
  title VARCHAR(255) NOT NULL,
  body TEXT NULL,
  related_table VARCHAR(60) NULL,
  related_id INT UNSIGNED NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  email_sent TINYINT(1) NOT NULL DEFAULT 0,
  email_error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_read (is_read),
  KEY idx_notif_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  details TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mot de passe inutilisable : install.php ou « Mot de passe oublié » le définit.
INSERT INTO admins (name, email, password_hash, role) VALUES
('Super Administrateur', 'admin@rje.local', '!', 'super_admin');

INSERT INTO settings (setting_key, setting_value) VALUES
('notify_email', 'admin@rje.local'),
('site_installed', '1');

INSERT INTO formations (slug, title_fr, title_ht, title_en, summary_fr, summary_ht, summary_en, content_fr, content_ht, content_en, location, cover_image, start_date, status, translation_status) VALUES
('programme-mentorat-developpement',
 'Programme de Mentorat et de Développement des Jeunes',
 'Pwogram Mentorat ak Devlopman Jèn yo',
 'Youth Mentorship and Development Programme',
 'Accompagner les jeunes dans le développement de leurs compétences, la réalisation de leurs idées et la création d’un impact concret dans leur communauté.',
 'Akòpanye jèn yo nan devlopman konpetans yo, reyalizasyon lide yo epi kreye yon enpak konkrè nan kominote yo.',
 'Supporting young people in developing their skills, turning ideas into reality and creating concrete impact in their community.',
 'Objectif\nAccompagner les jeunes dans le développement de leurs compétences, la réalisation de leurs idées et la création d’un impact concret dans leur communauté.\n\nAu programme\n• Mentorat individuel et collectif\n• Leadership et développement personnel\n• Prise de parole en public\n• Communication et personal branding\n• Entrepreneuriat et innovation\n• Gestion de projet\n• Engagement citoyen\n• Networking et rencontres professionnelles\n• Accompagnement de projets de jeunes\n\nFormat\nHybride — en ligne / présentiel\n\nPlaces limitées.\n\nDéveloppe ton leadership – Renforce tes compétences – Passe à l’action.\n\nContact\n+509 3752 5080\nrjecollab@gmail.com',
 'Objektif\nAkòpanye jèn yo nan devlopman konpetans yo, reyalizasyon lide yo epi kreye yon enpak konkrè nan kominote yo.\n\nNan pwogram nan\n• Mentorat endividyèl ak kolektif\n• Lidèchip ak devlopman pèsonèl\n• Pale an piblik\n• Kominikasyon ak personal branding\n• Antreprenarya ak inovasyon\n• Jesyon pwojè\n• Angajman sitwayen\n• Networking ak rankont pwofesyonèl\n• Akòpayman pwojè jèn yo\n\nFòma\nIbrid — sou entènèt / an pèsòn\n\nPlas limite.\n\nDevlope lidèchip ou – Ranfòse konpetans ou – Pase nan aksyon.\n\nKontak\n+509 3752 5080\nrjecollab@gmail.com',
 'Objective\nSupporting young people in developing their skills, turning ideas into reality and creating concrete impact in their community.\n\nProgramme\n• Individual and collective mentoring\n• Leadership and personal development\n• Public speaking\n• Communication and personal branding\n• Entrepreneurship and innovation\n• Project management\n• Civic engagement\n• Networking and professional meetings\n• Support for youth projects\n\nFormat\nHybrid — online / in person\n\nLimited seats.\n\nBuild your leadership – Strengthen your skills – Take action.\n\nContact\n+509 3752 5080\nrjecollab@gmail.com',
 'Hybride (en ligne / présentiel)',
 'formation-mentorat.png',
 '2026-09-23',
 'published', 'complete'),
('leadership-citoyen',
 'Leadership citoyen et engagement communautaire',
 'Lidèchip sitwayen ak angajman kominotè',
 'Civic leadership and community engagement',
 'Atelier pour renforcer les compétences de leadership et d’action collective.',
 'Atelye pou ranfòse konpetans lidèchip ak aksyon kolektif.',
 'Workshop to strengthen leadership and collective action skills.',
 'Cette formation introduit les bases du leadership citoyen, de la facilitation de groupe et de la planification d’actions communautaires. Ouverte aux jeunes de 16 à 35 ans.',
 'Fòmasyon sa a prezante baz lidèchip sitwayen, fasilite gwoup, ak planifikasyon aksyon kominotè. Li ouvè pou jèn 16 a 35 an.',
 'This training introduces civic leadership basics, group facilitation and community action planning. Open to youth aged 16–35.',
 'Port-au-Prince / en ligne',
 NULL,
 DATE_ADD(CURDATE(), INTERVAL 30 DAY),
 'published', 'complete'),
('medias-numeriques',
 'Médias numériques responsables',
 'Medya nimerik responsab',
 'Responsible digital media',
 'Initiation à la création de contenus utiles et éthiques.',
 'Inisyasyon nan kreyasyon kontni itil ak etik.',
 'Introduction to useful and ethical content creation.',
 'Les participants apprennent à produire des messages clairs, à vérifier l’information et à utiliser les outils numériques de façon constructive.',
 'Patisipan yo aprann pwodui mesaj klè, verifye enfòmasyon, epi sèvi ak zouti nimerik yon fason konstriktif.',
 'Participants learn to produce clear messages, verify information and use digital tools constructively.',
 'À confirmer',
 NULL,
 DATE_ADD(CURDATE(), INTERVAL 60 DAY),
 'published', 'complete');

INSERT INTO projects (slug, title_fr, title_ht, title_en, summary_fr, summary_ht, summary_en, status_label, period, status, translation_status) VALUES
('socle-numerique',
 'Socle numérique institutionnel',
 'Fondasyon nimerik enstitisyonèl',
 'Institutional digital foundation',
 'Domaine, site vitrine, comptes protégés et documentation de base.',
 'Domèn, sit vitrin, kont pwoteje ak dokimantasyon debaz.',
 'Domain, public website, protected accounts and base documentation.',
 'now', 'Mois 1–3', 'published', 'complete'),
('registre-membres',
 'Adhésion et registre des membres',
 'Adhesion ak rejis manm yo',
 'Membership and member registry',
 'Processus d’adhésion, données minimales, rôles d’accès et export.',
 'Pwosesis adhesion, done minimòm, wòl aksè ak ekspòtasyon.',
 'Membership process, minimal data, access roles and export.',
 'next', 'Mois 4–6', 'published', 'complete'),
('activites-formations',
 'Activités, formations et événements',
 'Aktivite, fòmasyon ak evènman',
 'Activities, trainings and events',
 'Fiches d’activités, inscriptions, suivi des participants et rapports simples.',
 'Fich aktivite, enskripsyon, swivi patisipan ak rapò senp.',
 'Activity sheets, registrations, participant tracking and simple reports.',
 'next', 'Mois 4–6', 'published', 'complete');

INSERT INTO news (slug, title_fr, title_ht, title_en, excerpt_fr, excerpt_ht, excerpt_en, content_fr, content_ht, content_en, published_at, status, translation_status) VALUES
('lancement-site',
 'Lancement du site institutionnel du RJE',
 'Lansman sit enstitisyonèl RJE',
 'Launch of the RJE institutional website',
 'Première version publique : mission, formations, projets, adhésion et contact.',
 'Premye vèsyon piblik: misyon, fòmasyon, pwojè, adhesion ak kontak.',
 'First public version: mission, trainings, projects, membership and contact.',
 'Le Réseau Jeunesse Engagée met en ligne sa première vitrine institutionnelle trilingue. Les contenus restent soumis à validation de la Direction.',
 'Rezo Jèn Angaje mete anliy premye vitrin enstitisyonèl triling. Kontni yo rete pou Direksyon an valide.',
 'Réseau Jeunesse Engagée launches its first trilingual institutional showcase. Contents remain subject to Direction validation.',
 CURDATE(), 'published', 'complete'),
('feuille-de-route',
 'Feuille de route numérique sur 12 mois',
 'Fèy wout nimerik sou 12 mwa',
 '12-month digital roadmap',
 'Un socle fiable avant toute application complexe.',
 'Yon fondasyon serye anvan nenpòt aplikasyon konplèks.',
 'A reliable foundation before any complex application.',
 'Le plan technologique propose un diagnostic, des fondations, une gestion interne progressive, puis des services adaptés aux besoins du réseau.',
 'Plan teknolojik la pwopoze yon dyagnostik, fondasyon, jesyon entèn pwogresif, epi sèvis ki adapte ak bezwen rezo a.',
 'The technology plan proposes diagnosis, foundations, progressive internal management, then services adapted to the network needs.',
 DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'published', 'complete');
