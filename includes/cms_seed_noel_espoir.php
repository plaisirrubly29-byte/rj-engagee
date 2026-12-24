<?php
/**
 * Activité « Noël Espoir » du 20 décembre 2026 et présence des membres de l'époque.
 * Une seule fois (voir cms_migrate), sans courriel. La présence se corrige dans Admin → Événements → inscrits.
 */

declare(strict_types=1);

function cms_seed_noel_espoir(): void
{
    $find = "SELECT id FROM events WHERE event_date = '2026-12-20' AND title_fr LIKE '%Noël%' ORDER BY id LIMIT 1";
    $id = (int) db()->query($find)->fetchColumn(); // déjà saisi par l'équipe : on le garde tel quel
    if (!$id) {
        db()->prepare("INSERT IGNORE INTO events (slug, title_fr, title_ht, title_en, summary_fr, summary_ht, summary_en, content_fr, content_ht, content_en,
            event_date, location, registration, cover_image, status, translation_status)
            VALUES ('noel-espoir-2026', 'Noël Espoir', 'Noël Espoir', 'Noël Espoir', ?, ?, ?, ?, ?, ?, '2026-12-20', 'Delmas 89', 'closed', 'uploads/noel-2026-equipe.jpg', 'published', 'complete')")->execute([
            'Une fête de Noël avec plus de 100 enfants à Delmas 89, portée par les membres du RJE.',
            'Yon fèt Nwèl ak plis pase 100 timoun nan Dèlma 89, manm RJE yo te mete sou pye.',
            'A Christmas celebration with more than 100 children in Delmas 89, led by RJE members.',
            '<p>Le 20 décembre 2026, les membres du RJE se sont mobilisés pour offrir une fête de Noël à plus de 100 enfants à Delmas 89 : jeux, animations et partage.</p><p>Merci à chaque membre pour sa présence. Retrouvez la fête en images dans <a href="page:news">nos actualités</a>.</p>',
            '<p>Jou 20 desanm 2026, manm RJE yo te mobilize pou ofri yon fèt Nwèl bay plis pase 100 timoun nan Dèlma 89: jwèt, animasyon ak pataj.</p><p>Mèsi a chak manm ki te la. Gade foto fèt la nan <a href="page:news">nouvèl nou yo</a>.</p>',
            '<p>On December 20, 2026, RJE members came together to offer a Christmas celebration to more than 100 children in Delmas 89, with games, activities and sharing.</p><p>Thank you to every member who was there. See the celebration in pictures in <a href="page:news">our news</a>.</p>',
        ]);
        $id = (int) db()->query($find)->fetchColumn();
    }
    if (!$id) {
        return;
    }
    // Une inscription par adresse : les membres d'une même famille partagent la ligne.
    $people = db()->query("SELECT email, GROUP_CONCAT(CONCAT(first_name, ' ', last_name) ORDER BY id SEPARATOR ', ') AS name, MIN(phone) AS phone, MIN(lang) AS lang
        FROM members WHERE status <> 'left' AND email <> '' AND joined_at <= '2026-12-24' GROUP BY email")->fetchAll();
    $add = db()->prepare("INSERT INTO event_registrations (event_id, full_name, email, phone, status, attended, token, lang) VALUES (?, ?, ?, ?, 'confirmed', 1, ?, ?)
        ON DUPLICATE KEY UPDATE status = 'confirmed', attended = 1");
    foreach ($people as $p) {
        $add->execute([$id, mb_substr($p['name'], 0, 160), $p['email'], $p['phone'], bin2hex(random_bytes(20)), $p['lang']]);
    }
}
