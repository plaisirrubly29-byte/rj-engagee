<?php
/**
 * Article « Noël 2026 », ajouté une seule fois à la première connexion à l'admin
 * (voir cms_migrate). Il se modifie ensuite dans Admin → Actualités.
 */

declare(strict_types=1);

function cms_seed_noel(): void
{
    $alts = [
        'equipe' => ['Cinq membres du RJE en t-shirt violet', 'Senk manm RJE ak mayo vyolèt', 'Five RJE members in purple T-shirts'],
        'jeu-de-mains' => ['Jeu de mains entre participantes', 'Patisipan yo ap jwe yon jwèt men', 'Participants playing a hand-clapping game'],
        'jeu' => ['Deux enfants pendant un jeu, sous le regard du public', 'De timoun nan yon jwèt devan piblik la', 'Two children playing a game in front of the audience'],
        'sourire' => ['Une membre du RJE souriante', 'Yon manm RJE k ap souri', 'A smiling RJE member'],
        'enfants' => ['Des enfants assis suivent les activités', 'Timoun chita ap suiv aktivite yo', 'Seated children following the activities'],
        'regard' => ['Une enfant avec des nœuds rouges dans les cheveux', 'Yon timoun ak ne wouj nan cheve l', 'A child with red bows in her hair'],
        'public' => ['Des jeunes et des enfants attentifs', 'Jèn ak timoun k ap swiv ak atansyon', 'Attentive young people and children'],
        'animation' => ['Animation avec les enfants pendant la fête', 'Animasyon ak timoun yo pandan fèt la', 'Activities with the children during the party'],
    ];
    $photos = static function (int $lang) use ($alts): string {
        $html = '';
        foreach (array_slice($alts, 1) as $name => $alt) {
            $html .= '<img src="uploads/noel-2026-' . $name . '.jpg" alt="' . e($alt[$lang]) . '">';
        }
        return "<p>$html</p>";
    };

    $media = db()->prepare('INSERT IGNORE INTO cms_media (path, name, mime, size, width, height) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($alts as $name => $alt) {
        $path = "uploads/noel-2026-$name.jpg";
        $file = dirname(__DIR__) . '/' . $path;
        if (is_file($file)) {
            [$width, $height] = getimagesize($file) ?: [null, null];
            $media->execute([$path, 'Noël 2026 — ' . $alt[0], 'image/jpeg', filesize($file), $width, $height]);
        }
    }

    db()->prepare("INSERT IGNORE INTO news (slug, title_fr, title_ht, title_en, excerpt_fr, excerpt_ht, excerpt_en,
        content_fr, content_ht, content_en, cover_image, published_at, status, translation_status)
        VALUES ('noel-2026', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'uploads/noel-2026-equipe.jpg', '2026-12-23', 'published', 'complete')")->execute([
        'Noël avec le RJE : une fête pleine de sourires',
        'Nwèl ak RJE: yon fèt plen souri',
        'Christmas with RJE: a celebration full of smiles',
        'Jeux, animations et partage : retour en images sur notre activité de Noël à Delmas 89 avec plus de 100 enfants, un grand succès pour toute l’équipe.',
        'Jwèt, animasyon ak pataj: gade foto aktivite Nwèl nou te fè nan Dèlma 89 ak plis pase 100 timoun, yon gwo siksè pou tout ekip la.',
        'Games, activities and sharing: a look back in pictures at our Christmas event in Delmas 89 with more than 100 children, a great success for the whole team.',
        '<p>Le Réseau Jeunesse Engagée vient de réaliser son activité de Noël à Delmas 89, et ce fut un grand succès. Plus de 100 enfants, des jeunes et les membres de l’équipe se sont retrouvés pour célébrer ensemble, dans la joie et la bonne humeur.</p>'
        . '<h2>Jouer, partager, être ensemble</h2><p>Jeux, animations et moments de complicité ont rythmé la fête. Autour des enfants, nos membres étaient mobilisés pour faire vivre ce que nous défendons : la solidarité, l’esprit d’équipe et l’engagement au service de la communauté.</p>'
        . '<h2>La fête en images</h2>' . $photos(0)
        . '<h2>Merci !</h2><p>Merci aux enfants, aux familles, aux membres du RJE et à toutes les personnes qui ont rendu ce moment possible. Joyeuses fêtes à toutes et à tous !</p><p>Vous voulez vivre la prochaine aventure avec nous ? <a href="page:join">Devenez membre du RJE</a>.</p>'
        . '<p><em>Crédits photo : Christina Juliana Vilmé et jeeV Promo Haïti.</em></p>',
        '<p>Rezo Jènès Angaje fèk reyalize aktivite Nwèl li nan Dèlma 89, e se te yon gwo siksè. Plis pase 100 timoun, jèn ak manm ekip la te rasanble pou fete ansanm, nan lajwa ak bòn imè.</p>'
        . '<h2>Jwe, pataje, viv ansanm</h2><p>Jwèt, animasyon ak bèl moman te mete anbyans nan fèt la. Manm nou yo te mobilize bò kote timoun yo pou bay valè nou yo lavi: solidarite, lespri ekip ak angajman nan sèvis kominote a.</p>'
        . '<h2>Fèt la an foto</h2>' . $photos(1)
        . '<h2>Mèsi !</h2><p>Mèsi ak timoun yo, fanmi yo, manm RJE yo ak tout moun ki te fè moman sa a posib. Bòn fèt pou nou tout !</p><p>Ou vle viv pwochen avanti a avèk nou? <a href="page:join">Vin manm RJE</a>.</p>'
        . '<p><em>Kredi foto: Christina Juliana Vilmé ak jeeV Promo Haïti.</em></p>',
        '<p>Réseau Jeunesse Engagée has just held its Christmas event in Delmas 89, and it was a great success. More than 100 children, young people and team members came together to celebrate in joy and good spirits.</p>'
        . '<h2>Playing, sharing, being together</h2><p>Games, activities and moments of connection filled the celebration. Our members were there alongside the children, bringing to life what we stand for: solidarity, teamwork and service to the community.</p>'
        . '<h2>The celebration in pictures</h2>' . $photos(2)
        . '<h2>Thank you!</h2><p>Thank you to the children, the families, the RJE members and everyone who made this moment possible. Happy holidays to all!</p><p>Want to join us for the next adventure? <a href="page:join">Become an RJE member</a>.</p>'
        . '<p><em>Photo credits: Christina Juliana Vilmé and jeeV Promo Haïti.</em></p>',
    ]);
}

/** Donne à l'article le nom et la date de l'activité. Une phrase déjà modifiée par l'équipe reste telle quelle. */
function cms_noel_espoir_article(): void
{
    $n = db()->query("SELECT * FROM news WHERE slug = 'noel-2026'")->fetch();
    if (!$n) {
        return;
    }
    $changes = [
        'title_fr' => ['Noël avec le RJE : une fête pleine de sourires', 'Noël Espoir : une fête pleine de sourires'],
        'title_ht' => ['Nwèl ak RJE: yon fèt plen souri', 'Noël Espoir: yon fèt plen souri'],
        'title_en' => ['Christmas with RJE: a celebration full of smiles', 'Noël Espoir: a celebration full of smiles'],
        'content_fr' => ['vient de réaliser son activité de Noël à Delmas 89, et ce fut', 'a réalisé « Noël Espoir », son activité de Noël, le 20 décembre 2026 à Delmas 89, et ce fut'],
        'content_ht' => ['fèk reyalize aktivite Nwèl li nan Dèlma 89, e', 'te reyalize « Noël Espoir », aktivite Nwèl li, jou 20 desanm 2026 nan Dèlma 89, e'],
        'content_en' => ['has just held its Christmas event in Delmas 89, and', 'held “Noël Espoir”, its Christmas event, on December 20, 2026 in Delmas 89, and'],
    ];
    $set = [];
    foreach ($changes as $column => [$old, $new]) {
        $value = str_replace($old, $new, (string) $n[$column]);
        if ($value !== (string) $n[$column]) {
            $set[$column] = $value;
        }
    }
    if ($set) {
        cms_revision('content', 'news:' . $n['id'], 'Avant ajout du nom Noël Espoir : ' . $n['title_fr']);
        db()->prepare('UPDATE news SET ' . implode(' = ?, ', array_keys($set)) . ' = ? WHERE id = ?')->execute([...array_values($set), $n['id']]);
    }
}
